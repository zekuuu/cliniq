<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use App\Shared\AuditLog\AuditAction;
use App\Shared\Support\Row;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

final readonly class DeveloperDiagnosticsController
{
    private const CONTENTS = ['versions-and-config.json', 'schema.json', 'technical-events.json'];

    // Only tables with neither health records nor credentials support data browsing.
    private const BROWSABLE = ['grade_levels', 'number_sequences'];

    public function __construct(private DeveloperInstallation $installation, private DeveloperAudit $audit) {}

    public function index(): JsonResponse
    {
        $this->audit->record('diagnostics', 'viewed', AuditAction::View);

        return response()->json([
            'contents' => self::CONTENTS,
            'tables' => $this->tables(),
            'browsableTables' => self::BROWSABLE,
            'versionsAndConfig' => self::versionsAndConfig(),
            'flags' => $this->flags(),
            'recentTechnicalEvents' => $this->technicalEvents(),
        ]);
    }

    public function table(string $table): JsonResponse
    {
        abort_unless(in_array($table, $this->tables(), true), 404);
        $this->audit->record('database-schema', 'viewed', AuditAction::View);

        return response()->json([
            'columns' => $this->columnDescriptions($table),
            'indexes' => array_map(static fn (array $index): array => ['name' => $index['name'], 'columns' => $index['columns'], 'unique' => $index['unique']], Schema::getIndexes($table)),
            'rowCount' => DB::table($table)->count(),
            'rows' => in_array($table, self::BROWSABLE, true) ? DB::table($table)->limit(100)->get() : null,
        ]);
    }

    public function flag(Request $request): JsonResponse
    {
        $request->validate(['enabled' => ['required', 'boolean'], 'confirmation' => ['required', 'string']]);
        $enabled = $request->boolean('enabled');
        abort_unless($request->input('confirmation') === ($enabled ? 'ENABLE' : 'DISABLE').' FLAG TEST TOASTS', 422, 'Type the confirmation shown for this flag.');
        $this->audit->record('test-toasts-flag', 'started', AuditAction::Update);
        $path = $this->installation->runtimeDirectory().'/flags.json';
        $pending = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
        try {
            DeveloperInstallation::writeNew($pending, json_encode(['testToasts' => $enabled], JSON_THROW_ON_ERROR));
            if (! @rename($pending, $path)) {
                throw new RuntimeException('Could not update the developer flag.');
            }
        } finally {
            if (is_file($pending)) {
                @unlink($pending);
            }
        }
        $this->audit->record('test-toasts-flag', $enabled ? 'enabled' : 'disabled', AuditAction::Update);

        return response()->json(['flags' => ['testToasts' => $enabled]]);
    }

    public function selfCheck(): JsonResponse
    {
        $this->audit->record('developer-self-check', 'run', AuditAction::View);
        $trusted = DeveloperDeploymentSettings::operatorSid().','.DeveloperDeploymentSettings::apacheSid();
        $results = [];
        foreach ([
            'identity' => dirname($this->installation->identityPath()),
            'machine-secret' => dirname($this->installation->machineKeyPath()),
            'runtime' => $this->installation->runtimeDirectory(),
            'activity' => dirname($this->installation->activityPath()),
        ] as $check => $path) {
            try {
                WindowsBackupPermissions::requireRestrictedDirectory($path, $trusted);
                $results[$check] = 'verified';
            } catch (RuntimeException) {
                $results[$check] = 'check-permissions';
            }
        }
        foreach ([
            'deployment' => [DeveloperDeploymentSettings::identitySettingsPath(), $trusted],
            'oversight' => [DeveloperDeploymentSettings::readersPath(), DeveloperDeploymentSettings::apacheSid()],
        ] as $check => [$path, $accounts]) {
            if (! is_file($path)) {
                continue;
            }
            try {
                WindowsBackupPermissions::requireRestrictedDirectory(dirname($path), $accounts);
                $results[$check] = 'verified';
            } catch (RuntimeException) {
                $results[$check] = 'check-permissions';
            }
        }

        return response()->json(['checks' => $results, 'developerProvisioned' => $this->installation->ready(), 'production' => app()->isProduction()]);
    }

    public function bundle(): BinaryFileResponse
    {
        abort_unless(extension_loaded('zip'), 409, 'Enable the PHP ZIP extension before exporting diagnostics.');
        $this->audit->record('diagnostics-export', 'started', AuditAction::View);
        $schema = [];
        foreach ($this->tables() as $table) {
            $schema[$table] = ['columns' => $this->columnDescriptions($table), 'rowCount' => DB::table($table)->count()];
        }
        $path = $this->installation->runtimeDirectory().'/diagnostics-'.bin2hex(random_bytes(16)).'.zip';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Could not create a diagnostic bundle.');
        }
        try {
            foreach (array_combine(self::CONTENTS, [self::versionsAndConfig(), $schema, $this->technicalEvents()]) as $file => $data) {
                if (! $zip->addFromString($file, json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT))) {
                    throw new RuntimeException('Could not write the diagnostic bundle.');
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Could not seal the diagnostic bundle.');
            }
            $this->audit->record('diagnostics-export', 'completed', AuditAction::View);
        } catch (\Throwable $error) {
            @unlink($path);
            throw $error;
        }

        return response()->download($path, 'cliniq-diagnostics.zip')->deleteFileAfterSend(true);
    }

    /** @return array{testToasts: bool} */
    private function flags(): array
    {
        $source = @file_get_contents($this->installation->runtimeDirectory().'/flags.json', length: 1024);
        $flags = $source === false ? null : json_decode($source, true);

        return ['testToasts' => is_array($flags) && ($flags['testToasts'] ?? false) === true];
    }

    /** @return array<string, bool|string> */
    private static function versionsAndConfig(): array
    {
        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'mariaDb' => DB::connection()->getServerVersion(),
            'appKeyConfigured' => config()->string('app.key', '') !== '',
            'databaseLoginConfigured' => config('database.connections.'.DB::getDefaultConnection().'.username') !== null,
            'debug' => config()->boolean('app.debug'),
            'sessionStore' => config()->string('session.driver'),
            'maintenanceStore' => config()->string('app.maintenance.driver'),
        ];
    }

    /**
     * Without a schema, Laravel lists tables from every database the login can see.
     *
     * @return list<string>
     */
    private function tables(): array
    {
        return Schema::getTableListing(DB::connection()->getDatabaseName(), schemaQualified: false);
    }

    /** @return list<array{name: string, type: string, nullable: bool}> */
    private function columnDescriptions(string $table): array
    {
        return array_map(static fn (array $column): array => ['name' => $column['name'], 'type' => $column['type_name'], 'nullable' => $column['nullable']], Schema::getColumns($table));
    }

    /** @return list<array{time: string, action: string, outcome: string}> */
    private function technicalEvents(): array
    {
        $events = [];
        $safe = [...array_keys(DeveloperOperationsController::PHRASES), 'restore', 'drill', 'replace', 'key-check', 'technical-status', 'diagnostics-export'];
        foreach ($this->installation->activity()->entries() as $entry) {
            if (in_array($entry['action'], $safe, true)) {
                $events[] = ['time' => $entry['time'], 'action' => $entry['action'], 'outcome' => $entry['outcome']];
                if (count($events) > 100) {
                    array_shift($events);
                }
            }
        }
        $events = array_merge($events, $this->systemEvents());
        usort($events, static fn (array $a, array $b): int => (strtotime($b['time']) ?: 0) <=> (strtotime($a['time']) ?: 0));

        return array_slice($events, 0, 100);
    }

    /** @return list<array{time: string, action: string, outcome: string}> */
    private function systemEvents(): array
    {
        $events = [];
        foreach (['backup_logs' => 'scheduled-backup', 'holiday_sync_runs' => 'holiday-sync'] as $table => $action) {
            foreach (DB::table($table)->orderByDesc('ran_at')->limit(25)->get(['ran_at', 'status']) as $row) {
                $status = Row::str($row, 'status');
                if (in_array($status, ['ok', 'failed', 'unchanged', 'skipped'], true)) {
                    $events[] = ['time' => Row::str($row, 'ran_at') ?? '', 'action' => $action, 'outcome' => $status];
                }
            }
        }
        if (Schema::hasTable('failed_jobs')) {
            foreach (DB::table('failed_jobs')->orderByDesc('failed_at')->limit(25)->pluck('failed_at') as $time) {
                $events[] = ['time' => Row::text($time), 'action' => 'queue-job', 'outcome' => 'failed'];
            }
        }

        foreach (self::tail(storage_path('logs/restore.log')) as $line) {
            if (preg_match('/\A(\d{4}-\d{2}-\d{2}T[0-9:+-]+) \| .* \| (drill complete|inspection restore complete in [a-zA-Z0-9_]{1,64}|replacement complete; previous database [a-zA-Z0-9_]{1,64}|failed)\r?\z/', $line, $match) === 1) {
                $events[] = ['time' => $match[1], 'action' => 'restore-cli', 'outcome' => $match[2] === 'failed' ? 'failed' : 'completed'];
            }
        }
        foreach (self::tail(storage_path('logs/laravel.log')) as $line) {
            if (preg_match('/\A\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] [a-zA-Z0-9_.-]+\.(?:ERROR|WARNING): (Unexpected backup restore failure|Developer restore worker could not complete\.|Could not mirror a developer activity event to MariaDB\.)(?: |$)/', $line, $match) === 1) {
                $action = match ($match[2]) {
                    'Unexpected backup restore failure' => 'restore-cli',
                    'Developer restore worker could not complete.' => 'restore-worker',
                    default => 'activity-database-mirror',
                };
                $events[] = ['time' => $match[1], 'action' => $action, 'outcome' => 'failed'];
            }
        }

        return $events;
    }

    /** @return list<string> */
    private static function tail(string $path): array
    {
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            return [];
        }
        try {
            $size = @filesize($path);
            if (is_int($size) && $size > 65536) {
                @fseek($stream, -65536, SEEK_END);
                fgets($stream); // discard the partial first line
            }
            $contents = stream_get_contents($stream, 65536);

            return $contents === false ? [] : explode("\n", $contents);
        } finally {
            fclose($stream);
        }
    }
}

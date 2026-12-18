<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\RestoreDatabase;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\Support\Row;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PDOException;

final readonly class DeveloperRestoreController
{
    public function __construct(private DeveloperRestoreTransport $transport, private DeveloperAudit $audit) {}

    public function index(DeveloperRestoreArchives $archives): JsonResponse
    {
        $this->audit->record('restore-options', 'viewed', AuditAction::View, AuditTarget::Backup);

        try {
            return response()->json(['data' => $archives->list(), 'historyAvailable' => true]);
        } catch (PDOException) {
            return response()->json(['data' => [], 'historyAvailable' => false]);
        }
    }

    public function start(Request $request): JsonResponse
    {
        $input = self::validate($request->only(['backupId', 'archivePath', 'mode', 'keyPath', 'databaseName', 'username', 'password', 'confirmation', 'approvedMigrations']));
        $this->audit->record('restore-request', 'started', target: AuditTarget::Backup, targetId: $input['backupId'] === null ? null : (string) $input['backupId']);
        $archive = $input['archivePath'] !== '' ? basename(str_replace('\\', '/', $input['archivePath'])) : null;
        $label = match ($input['mode']) {
            'drill' => 'Restore drill',
            'key-check' => 'Backup key check',
            'restore' => 'Restore to a new database',
            'replace' => 'Replace the live database',
            default => 'Restore',
        };
        $job = $this->transport->submit($input, $archive === null ? $label : $label.' · '.$archive);

        return response()->json(['job' => $job], 202);
    }

    public function status(string $job): JsonResponse
    {
        $state = $this->transport->read($job);
        abort_if($state === [], 404);

        return response()->json([
            'state' => $state['state'] ?? 'failed', 'exitCode' => $state['exitCode'] ?? null,
            'durationSeconds' => $state['durationSeconds'] ?? null, 'progress' => $state['progress'] ?? [],
        ]);
    }

    public function jobs(): JsonResponse
    {
        $this->audit->record('operation-history', 'viewed', AuditAction::View);

        return response()->json(['jobs' => $this->transport->recent()]);
    }

    public function previous(): JsonResponse
    {
        $this->audit->record('previous-databases', 'viewed', AuditAction::View, AuditTarget::Backup);
        [, , $live] = RestoreDatabase::settings();
        $pattern = '/\A'.preg_quote(substr($live, 0, 31), '/').'_before_restore_\d{8}_\d{4}\z/i';
        try {
            $schemas = DB::table('information_schema.schemata')->orderByDesc('schema_name')->pluck('schema_name');
            $names = $schemas->filter(static fn (mixed $name): bool => is_string($name) && preg_match($pattern, $name) === 1)->take(25)->values()->all();
        } catch (PDOException) {
            return response()->json(['live' => $live, 'previous' => [], 'available' => false]);
        }

        return response()->json(['live' => $live, 'previous' => $names, 'available' => true]);
    }

    public function locations(BackupService $backups): JsonResponse
    {
        $this->audit->record('backup-locations', 'viewed', AuditAction::View, AuditTarget::BackupLocation);

        return response()->json($backups->locations());
    }

    public function addLocation(Request $request, BackupService $backups): JsonResponse
    {
        $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'path' => ['required', 'string', 'max:240'],
            'confirmation' => ['required', 'in:ADD BACKUP LOCATION'],
        ]);
        $path = $request->string('path')->value();
        abort_unless(preg_match('/\A[A-Za-z]:[\\\\\/]/', $path) === 1
            && preg_match('/[:<>"|?*]/', substr($path, 2)) !== 1
            && is_dir($path) && ! is_link($path), 422, 'Choose an existing local drive or folder.');
        $this->audit->record('add-backup-location', 'started', target: AuditTarget::BackupLocation);
        $location = $backups->addLocation($request->string('label')->value(), $path, null, 'developer');
        $this->audit->record('add-backup-location', 'completed', target: AuditTarget::BackupLocation);

        return response()->json(['data' => $location], 201);
    }

    public function setLocation(Request $request, int $id, BackupService $backups): JsonResponse
    {
        $request->validate(['enabled' => ['required', 'boolean'], 'confirmation' => ['required', 'string']]);
        $enabled = $request->boolean('enabled');
        abort_unless($request->input('confirmation') === ($enabled ? 'ENABLE' : 'DISABLE').' BACKUP LOCATION '.$id, 422, 'Type the confirmation shown for this backup location.');
        $this->audit->record('change-backup-location', 'started', target: AuditTarget::BackupLocation, targetId: (string) $id);
        $location = DB::transaction(function () use ($id, $enabled, $backups): array {
            DB::table('backup_locations')->orderBy('id')->lockForUpdate()->get(['id']);

            return $backups->setEnabled($id, $enabled, null, 'developer');
        }, 3);
        $this->audit->record('change-backup-location', 'completed', target: AuditTarget::BackupLocation, targetId: (string) $id);

        return response()->json(['data' => $location]);
    }

    /**
     * @param  array<mixed>  $input
     * @return array{backupId: ?int, archivePath: string, mode: string, keyPath: string, databaseName: string, username: string, password: string, confirmation: string, approvedMigrations: list<string>}
     */
    public static function validate(#[\SensitiveParameter] array $input): array
    {
        $data = Validator::make($input, [
            'backupId' => ['required_without:archivePath', 'prohibits:archivePath', 'nullable', 'integer', 'min:1', 'max:99999999999'],
            'archivePath' => ['required_without:backupId', 'prohibits:backupId', 'nullable', 'string', 'max:240'],
            'mode' => ['required', 'in:key-check,drill,restore,replace'],
            'keyPath' => ['required', 'string', 'max:240'],
            'databaseName' => ['nullable', 'regex:/\A[a-zA-Z0-9_]{1,64}\z/'],
            'username' => ['required_unless:mode,key-check', 'nullable', 'string', 'max:64'],
            'password' => ['required_unless:mode,key-check', 'nullable', 'string', 'max:255'],
            'confirmation' => ['required', 'string', 'max:160'],
            'approvedMigrations' => ['nullable', 'array', 'list', 'max:150'],
            'approvedMigrations.*' => ['string', 'max:150', 'regex:/\A\d{4}_\d{2}_\d{2}_[a-z0-9_]+\z/'],
        ])->validate();

        return [
            'backupId' => Row::toInt($data['backupId'] ?? null),
            'archivePath' => Row::text($data['archivePath'] ?? null),
            'mode' => Row::text($data['mode'] ?? null),
            'keyPath' => Row::text($data['keyPath'] ?? null),
            'databaseName' => Row::text($data['databaseName'] ?? null),
            'username' => Row::text($data['username'] ?? null),
            'password' => Row::text($data['password'] ?? null),
            'confirmation' => Row::text($data['confirmation'] ?? null),
            'approvedMigrations' => is_array($data['approvedMigrations'] ?? null) ? array_values(array_filter($data['approvedMigrations'], is_string(...))) : [],
        ];
    }
}

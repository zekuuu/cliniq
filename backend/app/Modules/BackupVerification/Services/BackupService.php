<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\Http\ApiError;
use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Settings\SettingsService;
use App\Shared\Support\ClinicTime;
use App\Shared\Support\Row;
use Carbon\CarbonImmutable;
use Illuminate\Cache\Lock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Backups (ADR-037, ADR-039, ADR-052, ADR-079): one database dump per run, zipped with a manifest and
 * copied to every enabled location under `<location>\.cliniq\backups\YYYY\MM\`, keeping a GFS
 * rotation (`BackupRetention`, ADR-099). `mysqldump` runs from an argument list (never a shell string), with the password in
 * a temporary options file (never on the command line). Locations are added and disabled, never edited
 * or deleted. Both roles have the same abilities.
 */
final class BackupService
{
    /** One backup at a time: the nightly run, Back up now and the sign-out backup (ADR-102 follow-up). */
    public const RUN_LOCK = 'cliniq:backup-run';

    public const RUNNING_MESSAGE = 'A backup is already running. Try again in a few minutes.';

    public const KEY_MISSING = 'Add the backup key first.';

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingsService $settings,
        private readonly BackupSchedule $schedule,
        private readonly BackupKeys $keys,
    ) {}

    /** @return array<string, mixed> `BackupStatusView`: latest, needsVerification, recentFailure, history, verifiedByName */
    public function status(bool $summary = false): array
    {
        // The summary (the sidebar's and the Dashboard's indicator) reads the latest run only: the full
        // answer carries every daily run, about 106 KB after five years (ADR-082).
        $logs = DB::table('backup_logs')->orderByDesc('ran_at')->orderByDesc('id')->when($summary, fn ($q) => $q->limit(1))->get();
        $names = DB::table('backup_location_results as r')->join('backup_locations as l', 'l.id', '=', 'r.backup_location_id')->orderBy('r.id')
            ->when($summary, fn ($q) => $q->whereIn('r.backup_log_id', $logs->map(fn (object $b): int => (int) Row::int($b, 'id'))->all() ?: [0]))
            ->get(['r.backup_log_id', 'l.label'])->groupBy(fn (object $r): int => (int) Row::int($r, 'backup_log_id'));
        $history = array_values($logs->map(fn (object $b): array => [
            'id' => (string) Row::int($b, 'id'), 'lastRun' => ClinicTime::iso(CarbonImmutable::parse((string) Row::str($b, 'ran_at'))),
            'fileSizeBytes' => (int) Row::int($b, 'file_size_bytes'), 'status' => (string) Row::str($b, 'status'),
            'verifiedByUserId' => Row::str($b, 'verified_by_user_id'),
            'encrypted' => Row::int($b, 'encrypted') === 1,
            'keyFingerprint' => Row::str($b, 'key_fingerprint'),
            'locationNames' => array_values(array_map(fn (mixed $n): string => is_object($n) ? (string) Row::str($n, 'label') : '', ($names->get((int) Row::int($b, 'id')) ?? collect())->all())),
        ])->all());
        $latest = $history[0] ?? null;
        if ($summary) {
            return ['latest' => $latest, 'needsVerification' => $latest !== null && $latest['status'] === 'ok' && $latest['verifiedByUserId'] === null, 'schedule' => $this->schedule->summary()];
        }
        $verifier = $latest === null || $latest['verifiedByUserId'] === null ? null : DB::table('users')->where('id', $latest['verifiedByUserId'])->value('name');

        return [
            'latest' => $latest,
            'needsVerification' => $latest !== null && $latest['status'] === 'ok' && $latest['verifiedByUserId'] === null,
            'recentFailure' => array_values(array_filter($history, fn (array $b): bool => $b['status'] === 'failed'))[0] ?? null,
            'history' => $history,
            'verifiedByName' => is_string($verifier) ? $verifier : null,
            'schedule' => $this->schedule->summary(),
            'backupKeyInstalled' => $this->keys->isInstalled(),
        ];
    }

    /** @return array<string, mixed> */
    public function verifyLatest(int $userId, string $role): array
    {
        $latest = DB::table('backup_logs')->orderByDesc('ran_at')->orderByDesc('id')->first();
        abort_if($latest === null, 404);
        if (Row::str($latest, 'status') === 'failed') {
            throw new BusinessRuleViolation('backup_failed', 'The latest backup failed, so it cannot be verified.');
        }
        DB::transaction(function () use ($latest, $userId, $role): void {
            $now = CarbonImmutable::now();
            DB::table('backup_logs')->where('id', Row::int($latest, 'id'))->update(['verified_by_user_id' => $userId, 'verified_at' => $now]);
            $this->log($userId, $role, AuditAction::Update, AuditTarget::Backup, (string) Row::int($latest, 'id'), 'Verified backup', $now);
        });

        return $this->status();
    }

    /**
     * One run to every enabled location; ok when any location succeeded. `$userId` null is the nightly job.
     *
     * @return array<string, mixed>
     */
    public function run(?int $userId, string $role, bool $allowUnencrypted = false, ?string $reason = null): array
    {
        if ($allowUnencrypted && ! app()->environment('local', 'testing')) {
            throw new BusinessRuleViolation('backup_override_forbidden', 'The unencrypted backup override is only available in local development and tests.');
        }
        $locations = $this->enabledDestinations();
        // 60 minutes: longer than any backup (the dump alone may take 600 s), and a power-off frees it within the hour.
        $lock = Cache::lock(self::RUN_LOCK, 3600);
        if (! $lock->get()) {
            throw new BusinessRuleViolation('backup_running', self::RUNNING_MESSAGE);
        }
        try {
            return $this->runLocked($locations, $userId, $role, $allowUnencrypted, $reason);
        } finally {
            $lock->release();
        }
    }

    public function safetyBackup(Lock $lock): string
    {
        if (! $lock->isOwnedByCurrentProcess()) {
            throw new BackupFormatException(self::RUNNING_MESSAGE);
        }
        if ($this->keys->installed() === null) {
            throw new BackupFormatException('Install the public backup key before replacing the live database.');
        }
        $latest = DB::table('backup_logs')->latest('id')->first(['id']);
        $previous = $latest === null ? 0 : Row::int($latest, 'id');
        $this->runLocked($this->enabledDestinations(), null, 'system', false, 'Safety backup before database restore');
        $backup = DB::table('backup_logs')->where('id', '>', $previous)->latest('id')->first();
        if ($backup === null || Row::str($backup, 'status') !== 'ok' || Row::int($backup, 'encrypted') !== 1) {
            throw new BackupFormatException('The encrypted safety backup failed. The live database was not replaced.');
        }

        return (string) Row::str($backup, 'file_name');
    }

    /** @return Collection<int, \stdClass> */
    private function enabledDestinations(): Collection
    {
        $locations = DB::table('backup_locations')->where('enabled', 1)->orderBy('id')->get();
        if ($locations->isEmpty()) {
            throw new BusinessRuleViolation('no_backup_location', 'Enable at least one backup location first.');
        }
        if (! class_exists(\ZipArchive::class)) {
            throw new ApiError(503, 'server_error', "Backups need PHP's zip extension. Turn on extension=zip in php.ini and restart the server.");
        }

        return $locations;
    }

    /**
     * @param  Collection<int, \stdClass>  $locations
     * @return array<string, mixed>
     */
    private function runLocked(Collection $locations, ?int $userId, string $role, bool $allowUnencrypted, ?string $reason): array
    {
        $now = CarbonImmutable::now();
        $stamp = $now->format('Y-m-d_Hi');
        $work = null;
        $results = [];
        $error = null;
        $storedFile = null;
        try {
            $publicKey = $this->keys->installed();
            if ($publicKey === null && ! $allowUnencrypted) {
                throw new BackupFormatException(self::KEY_MISSING);
            }
            if ($publicKey !== null) {
                BackupArchive::requireSodium();
            }
            $root = storage_path('app/backup-work');
            WindowsBackupPermissions::requirePrivateDirectory($root);
            $folder = $root.'/'.Str::random(16);
            if (! @mkdir($folder, 0700, true)) {
                throw new BackupFormatException('The backup work folder could not be created.');
            }
            $work = $folder;
            WindowsBackupPermissions::requirePrivateDirectory($work);
            $dump = $this->dump($work);
            $archive = $this->zip($work, $dump, $now);
            if (! @unlink($dump)) {
                throw new BackupFormatException('The temporary database dump could not be removed.');
            }
            if ($publicKey !== null) {
                $encrypted = $archive.'.enc';
                BackupArchive::encrypt($archive, $encrypted, $publicKey);
                if (! @unlink($archive)) {
                    throw new BackupFormatException('The temporary backup archive could not be removed.');
                }
                $archive = $encrypted;
            }
            $file = $this->backupFilename($locations, $now, $publicKey !== null);
            $storedFile = [
                'name' => $file, 'size' => (int) filesize($archive), 'sha256' => hash_file('sha256', $archive),
                'fingerprint' => $publicKey === null ? null : BackupArchive::fingerprint($publicKey),
            ];
            foreach ($locations as $location) {
                $results[(int) Row::int($location, 'id')] = $this->copyTo((string) Row::str($location, 'path'), $archive, $file, $now);
            }
        } catch (\Throwable $e) {
            $error = $e instanceof BackupFormatException ? $e->getMessage() : 'The backup could not be completed.';
            foreach ($locations as $location) {
                $results[(int) Row::int($location, 'id')] ??= ['ok' => false, 'error' => $error];
            }
        } finally {
            if ($work !== null) {
                self::removeTree($work);
            }
        }
        $ok = array_filter($results, fn (array $r): bool => $r['ok']) !== [];
        if (! $ok) {
            $storedFile = null;
        }

        DB::transaction(function () use ($results, $ok, $error, $storedFile, $stamp, $now, $userId, $role, $reason): void {
            $log = DB::table('backup_logs')->insertGetId([
                'run_key' => $stamp.'-'.Str::lower(Str::random(6)), 'ran_at' => $now, 'file_name' => $storedFile['name'] ?? null,
                'file_size_bytes' => $storedFile['size'] ?? null, 'sha256' => $storedFile['sha256'] ?? null,
                'encrypted' => ($storedFile['fingerprint'] ?? null) !== null, 'key_fingerprint' => $storedFile['fingerprint'] ?? null,
                'status' => $ok ? 'ok' : 'failed', 'error_message' => $ok ? null : ($error ?? 'No location could be written.'),
            ]);
            foreach ($results as $locationId => $r) {
                DB::table('backup_location_results')->insert(['backup_log_id' => $log, 'backup_location_id' => $locationId, 'status' => $r['ok'] ? 'ok' : 'failed', 'error_message' => $r['ok'] ? null : mb_substr((string) $r['error'], 0, 500)]);
                DB::table('backup_locations')->where('id', $locationId)->update(['last_backup_at' => $now, 'last_result' => $r['ok'] ? 'ok' : 'failed']);
            }
            $count = count($results);
            $reason ??= $userId === null ? 'Nightly backup' : 'Backup started from the Backup page';
            $summary = $reason.' ('.$count.' '.($count === 1 ? 'location' : 'locations').')';
            $this->log($userId, $role, AuditAction::Create, AuditTarget::Backup, (string) $log, $summary, $now);
        });

        if ($error === self::KEY_MISSING) {
            throw new BusinessRuleViolation('backup_key_missing', self::KEY_MISSING);
        }
        if ($error !== null && str_starts_with($error, WindowsBackupPermissions::ERROR_PREFIX)) {
            throw new BusinessRuleViolation('backup_permissions_unverified', $error);
        }

        return $this->status();
    }

    /** @param Collection<int, \stdClass> $locations */
    private function backupFilename(Collection $locations, CarbonImmutable $now, bool $encrypted): string
    {
        $stem = 'cliniq-'.$now->format('Y-m-d_\a\t_H-i');
        $extension = $encrypted ? '.zip.enc' : '.zip';
        $used = DB::table('backup_logs')->where('file_name', 'like', $stem.'%')->pluck('file_name')->all();
        foreach ($locations as $location) {
            $folder = self::backupFolder((string) Row::str($location, 'path'), $now);
            foreach (glob($folder.DIRECTORY_SEPARATOR.$stem.'*') ?: [] as $path) {
                $used[] = basename($path);
            }
        }
        for ($number = 1; ; $number++) {
            $name = $stem.($number === 1 ? '' : '-'.$number).$extension;
            if (! in_array($name, $used, true)) {
                return $name;
            }
        }
    }

    public function checkNewestKey(string $keyPath): string
    {
        $public = $this->keys->installed();
        if ($public === null) {
            throw new BackupFormatException(self::KEY_MISSING);
        }
        $latest = DB::table('backup_logs')->where('status', 'ok')->orderByDesc('ran_at')->orderByDesc('id')->first();
        if ($latest === null) {
            throw new BackupFormatException('Run an encrypted backup before checking the private key.');
        }
        if (Row::int($latest, 'encrypted') !== 1) {
            throw new BackupFormatException('This backup is not encrypted.');
        }
        $fingerprint = BackupArchive::fingerprint($public);
        if (Row::str($latest, 'key_fingerprint') !== $fingerprint) {
            throw new BackupFormatException('Run a backup with the currently installed key first.');
        }
        $name = (string) Row::str($latest, 'file_name');
        if (preg_match('/^cliniq-\d{4}-\d{2}-\d{2}_at_\d{2}-\d{2}(?:-\d+)?\.zip\.enc$/D', $name) !== 1) {
            throw new BackupFormatException('The newest backup has an invalid filename.');
        }
        $at = CarbonImmutable::parse((string) Row::str($latest, 'ran_at'));
        $locations = DB::table('backup_location_results as r')->join('backup_locations as l', 'l.id', '=', 'r.backup_location_id')
            ->where('r.backup_log_id', Row::int($latest, 'id'))->where('r.status', 'ok')->pluck('l.path');
        foreach ($locations as $location) {
            $archive = self::backupFolder(Row::text($location), $at).DIRECTORY_SEPARATOR.$name;
            if (is_file($archive)) {
                if (BackupArchive::requiredFingerprint($archive) !== $fingerprint) {
                    throw new BackupFormatException('The newest backup file does not match the installed key.');
                }
                $secret = BackupKeys::readPrivate($keyPath);
                try {
                    BackupArchive::checkFirstBlock($archive, $secret);
                } finally {
                    sodium_memzero($secret);
                }

                return $fingerprint;
            }
        }
        throw new BackupFormatException('The newest backup could not be found. Connect one of its backup drives and try again.');
    }

    /** @return array{locations: list<array<string, mixed>>} the status of each path is checked now */
    public function locations(): array
    {
        $out = [];
        $lastSuccess = $this->lastSuccessByLocation();
        $staleBefore = CarbonImmutable::now()->subHours($this->settings->int('stale_backup_hours'));
        foreach (DB::table('backup_locations')->orderBy('id')->get() as $l) {
            $status = self::pathStatus((string) Row::str($l, 'path'));
            if ($status !== Row::str($l, 'status')) {
                DB::table('backup_locations')->where('id', Row::int($l, 'id'))->update(['status' => $status]);
            }
            $at = Row::str($l, 'last_backup_at');
            $out[] = [
                'id' => (string) Row::int($l, 'id'), 'label' => (string) Row::str($l, 'label'), 'path' => (string) Row::str($l, 'path'),
                'enabled' => Row::str($l, 'enabled') === '1', 'status' => $status,
                'lastBackupAt' => $at === null ? null : ClinicTime::iso(CarbonImmutable::parse($at)), 'lastResult' => Row::str($l, 'last_result'),
                ...$this->lag($lastSuccess[(int) Row::int($l, 'id')] ?? null, Row::str($l, 'enabled') === '1', $staleBefore),
            ];
        }

        return ['locations' => $out];
    }

    /**
     * When each location last received a successful backup (ADR-098): the external drive is often
     * unplugged, and a run still counts as `ok` while another location worked.
     *
     * @return array<int, string> location id to `ran_at`
     */
    public function lastSuccessByLocation(): array
    {
        $out = [];
        foreach (DB::table('backup_location_results as r')->join('backup_logs as b', 'b.id', '=', 'r.backup_log_id')
            ->where('r.status', 'ok')->groupBy('r.backup_location_id')
            ->selectRaw('r.backup_location_id as id, max(b.ran_at) as at')->get() as $row) {
            $out[(int) Row::int($row, 'id')] = (string) Row::str($row, 'at');
        }

        return $out;
    }

    /** @return array{lastSuccessAt: string|null, lagging: bool} lagging: enabled, and no success within the stale limit */
    public function lag(?string $lastSuccess, bool $enabled, CarbonImmutable $staleBefore): array
    {
        $at = $lastSuccess === null ? null : CarbonImmutable::parse($lastSuccess);

        return ['lastSuccessAt' => $at === null ? null : ClinicTime::iso($at), 'lagging' => $enabled && ($at === null || $at->lessThan($staleBefore))];
    }

    /** @return array<string, mixed> `BackupLocation`; a location is never edited (add a new one, disable the old) */
    public function addLocation(string $label, string $path, ?int $userId, string $role): array
    {
        $label = trim($label);
        $path = trim($path);
        $errors = [];
        if ($label === '' || mb_strlen($label) > 80) {
            $errors['label'] = $label === '' ? 'Enter a label for the location.' : 'Keep the label to 80 characters or fewer.';
        }
        if ($path === '' || mb_strlen($path) > 255) {
            $errors['path'] = $path === '' ? 'Enter the folder or drive path.' : 'Keep the path to 255 characters or fewer.';
        }
        if (! isset($errors['path'])) {
            // Refused rather than added with a red status: a backup can never be written there (Zean, November 20, 2026).
            $status = self::pathStatus($path);
            $same = self::samePath($path);
            if (DB::table('backup_locations')->pluck('path')->contains(fn (mixed $p): bool => self::samePath(Row::text($p)) === $same)) {
                $errors['path'] = 'This folder is already a backup location. Enable it in the list instead.';
            } elseif ($status === 'not_found') {
                $errors['path'] = 'This folder was not found. Plug in the drive or choose another folder.';
            } elseif ($status === 'not_writable') {
                $errors['path'] = 'CLINIQ cannot write to this folder. Choose another folder.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $id = DB::transaction(function () use ($label, $path, $userId, $role): int {
            $id = DB::table('backup_locations')->insertGetId(['label' => $label, 'path' => $path, 'enabled' => 1, 'status' => self::pathStatus($path)]);
            $this->log($userId, $role, AuditAction::Create, AuditTarget::BackupLocation, (string) $id, null, CarbonImmutable::now());

            return $id;
        });

        return $this->location($id);
    }

    /** @return array<string, mixed> never deleted; the last enabled location cannot be disabled (R32) */
    public function setEnabled(int $id, bool $enabled, ?int $userId, string $role): array
    {
        $location = $this->location($id);
        if ($location['enabled'] === $enabled) {
            return $location;
        }
        if (! $enabled && DB::table('backup_locations')->where('enabled', 1)->count() === 1) {
            throw ValidationException::withMessages(['enabled' => 'Enable another backup location before disabling the last one.']);
        }
        DB::transaction(function () use ($id, $enabled, $userId, $role): void {
            DB::table('backup_locations')->where('id', $id)->update(['enabled' => $enabled ? 1 : 0]);
            $this->log($userId, $role, AuditAction::Update, AuditTarget::BackupLocation, (string) $id, $enabled ? 'Enabled' : 'Disabled', CarbonImmutable::now());
        });

        return $this->location($id);
    }

    /**
     * The clinic PC's drives, and the folders directly inside `$path`, to choose a location (ADR-052).
     *
     * @return array{drives: list<array{root: string, name: string, kind: string, freeSpace: string}>, folders: list<string>}
     */
    public function folders(string $path): array
    {
        $drives = [];
        foreach (range('A', 'Z') as $letter) {
            $root = $letter.':\\';
            if (@is_dir($root)) {
                $free = @disk_free_space($root);
                $drives[] = ['root' => $root, 'name' => $letter.':', 'kind' => $letter === 'C' ? 'internal' : 'other',
                    'freeSpace' => $free === false ? '' : round($free / 1_073_741_824).' GB free'];
            }
        }
        $folders = [];
        $path = trim($path);
        if ($path !== '' && @is_dir($path)) {
            foreach (@scandir($path) ?: [] as $entry) {
                if ($entry[0] !== '.' && $entry[0] !== '$' && $entry !== 'System Volume Information' && @is_dir($path.DIRECTORY_SEPARATOR.$entry)) {
                    $folders[] = $entry;
                }
            }
        }

        return ['drives' => $drives, 'folders' => $folders];
    }

    // ---- the run -------------------------------------------------------------------------

    /** The dump, through an options file so the password never reaches the command line or a log. */
    private function dump(string $work): string
    {
        $connection = config()->string('database.default');
        $c = fn (string $key): string => Row::text(config("database.connections.{$connection}.{$key}"));
        $options = $work.DIRECTORY_SEPARATOR.'client.cnf';
        $dump = $work.DIRECTORY_SEPARATOR.'cliniq.sql';
        try {
            file_put_contents($options, "[client]\nuser=\"".addcslashes($c('username'), '"\\')."\"\npassword=\"".addcslashes($c('password'), '"\\')."\"\nhost=\"".addcslashes($c('host'), '"\\')."\"\nport=".((int) $c('port'))."\n");
            @chmod($options, 0600);
            // Without SystemRoot, Windows cannot open a socket ("Can't create TCP/IP socket (10106)"),
            // and `php artisan serve` starts PHP with almost no environment.
            $env = PHP_OS_FAMILY === 'Windows' ? ['SystemRoot' => getenv('SystemRoot') ?: (getenv('windir') ?: 'C:\\Windows')] : [];
            $result = Process::timeout(600)->env($env)->run([
                config()->string('cliniq.mysqldump_path'), '--defaults-extra-file='.$options, '--single-transaction', '--routines', '--triggers',
                '--default-character-set=utf8mb4', '--result-file='.$dump, $c('database'),
            ]);
        } catch (\Throwable) {
            throw new BackupFormatException('The database dump could not finish.');
        } finally {
            @unlink($options);
        }
        if (! $result->successful() || ! is_file($dump)) {
            // The process may include database values or local account and path details in stderr.
            throw new BackupFormatException('The database dump failed (exit '.$result->exitCode().').');
        }

        return $dump;
    }

    private function zip(string $work, string $dump, CarbonImmutable $now): string
    {
        $path = $work.DIRECTORY_SEPARATOR.'backup.zip';
        $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new BackupFormatException('The backup file could not be created.');
        }
        $added = $zip->addFile($dump, 'cliniq.sql') && $zip->addFromString('manifest.json', (string) json_encode([
            'app' => 'CLINIQ', 'version' => config()->string('app.version', '1'), 'createdAt' => ClinicTime::iso($now),
            'database' => ['file' => 'cliniq.sql', 'sha256' => hash_file('sha256', $dump)],
        ], JSON_PRETTY_PRINT));
        if (! $zip->close() || ! $added) {
            throw new BackupFormatException('The backup archive could not be completed.');
        }

        return $path;
    }

    public static function backupFolder(string $location, CarbonImmutable $now): string
    {
        return rtrim($location, '\\/').DIRECTORY_SEPARATOR.'.cliniq'.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.$now->format('Y').DIRECTORY_SEPARATOR.$now->format('m');
    }

    /** @return array{ok: bool, error: string|null} */
    private function copyTo(string $location, string $archive, string $name, CarbonImmutable $now): array
    {
        try {
            $root = rtrim($location, '\\/').DIRECTORY_SEPARATOR.'.cliniq';
            $folder = self::backupFolder($location, $now);
            if (! @is_dir($location)) {
                return ['ok' => false, 'error' => 'The location was not found.'];
            }
            foreach ([$folder, $root.DIRECTORY_SEPARATOR.'logs'] as $dir) {
                if (! @is_dir($dir) && ! @mkdir($dir, 0700, true)) {
                    return ['ok' => false, 'error' => 'The location is not writable.'];
                }
            }
            $marker = $root.DIRECTORY_SEPARATOR.'cliniq.json';
            if (! is_file($marker)) {
                file_put_contents($marker, (string) json_encode(['app' => 'CLINIQ', 'school' => config()->string('app.name'), 'structureVersion' => 1, 'createdOn' => $now->format('Y-m-d')], JSON_PRETTY_PRINT));
            }
            $target = $folder.DIRECTORY_SEPARATOR.$name;
            $partial = $target.'.'.Str::random(12).'.part';
            try {
                if (! @copy($archive, $partial) || file_exists($target) || is_link($target) || ! @rename($partial, $target)) {
                    return ['ok' => false, 'error' => 'The backup file could not be written.'];
                }
            } finally {
                if (is_file($partial)) {
                    @unlink($partial);
                }
            }
            @file_put_contents($root.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'backup-'.$now->format('Y-m').'.log', ClinicTime::iso($now)." ok {$name}\n", FILE_APPEND);
            $this->prune($root.DIRECTORY_SEPARATOR.'backups');

            return ['ok' => true, 'error' => null];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'The backup location could not be written.'];
        }
    }

    /** Backups outside the GFS rotation (ADR-099; it replaced ADR-052's "latest 60"). */
    private function prune(string $backups): void
    {
        $files = glob($backups.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'cliniq-*.zip*') ?: [];
        foreach (BackupRetention::expired($files, CarbonImmutable::now()) as $old) {
            @unlink($old);
        }
    }

    private static function pathStatus(string $path): string
    {
        if (! @is_dir($path)) {
            return 'not_found';
        }

        return @is_writable($path) ? 'found' : 'not_writable';
    }

    /** One spelling per folder: `D:\Backups\`, `d:/backups` and `D:\Backups` are the same place on Windows. */
    private static function samePath(string $path): string
    {
        $path = rtrim(str_replace('/', '\\', trim($path)), '\\');

        return PHP_OS_FAMILY === 'Windows' ? mb_strtolower($path) : $path;
    }

    private static function removeTree(string $dir): void
    {
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }

    /** @return array<string, mixed> */
    private function location(int $id): array
    {
        $found = array_values(array_filter($this->locations()['locations'], fn (array $l): bool => $l['id'] === (string) $id));
        abort_if($found === [], 404);

        return $found[0];
    }

    private function log(?int $userId, string $role, AuditAction $action, AuditTarget $target, string $id, ?string $summary, CarbonImmutable $now): void
    {
        $this->audit->record(new AuditEvent(
            actorId: $userId === null ? null : (string) $userId, actorRole: $userId === null ? null : $role, action: $action,
            targetType: $target, targetId: $id, targetLabel: null, at: $now, summary: $summary,
            developerActor: $userId === null && $role === 'developer',
        ));
    }
}

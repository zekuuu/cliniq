<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Commands;

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\DeveloperRestoreInput;
use App\Modules\BackupVerification\Services\RestoreDatabase;
use App\Modules\BackupVerification\Services\RestoreFiles;
use App\Modules\BackupVerification\Services\RestoreImport;
use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use App\Modules\BackupVerification\Services\WindowsOperator;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Support\ClinicTime;
use Illuminate\Cache\Lock;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Foundation\Console\OptimizeClearCommand;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PDOException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Throwable;

final class RestoreBackupCommand extends Command
{
    protected $signature = 'cliniq:backup-restore
        {file : Encrypted CLINIQ backup}
        {--private-key= : File from offline custody}
        {--into= : Name of a new database}
        {--replace-live : Replace the clinic database after verification and a safety backup}
        {--drill : Verify the restore and remove the temporary database}';

    protected $description = 'Restore an encrypted CLINIQ backup on the clinic PC';

    /** @var array{staging: string, before: string, sql: string}|null */
    private ?array $rollback = null;

    private ?DeveloperRestoreInput $developer = null;

    /** @param array<string, string|bool> $arguments */
    public function runFromDeveloper(array $arguments, DeveloperRestoreInput $operator, OutputInterface $output): int
    {
        $input = new ArrayInput($arguments);
        $input->setInteractive(false);
        $this->developer = $operator;
        try {
            return $this->run($input, $output);
        } finally {
            $operator->clearPassword();
            $this->developer = null;
        }
    }

    public function handle(BackupService $backups, BackupKeys $keys, RestoreImport $import, Migrator $migrator, AuditLogger $audit): int
    {
        $this->rollback = null;
        $source = (string) $this->argument('file');
        $filename = basename($source);
        $replace = (bool) $this->option('replace-live');
        $fingerprint = null;
        $result = self::FAILURE;
        try {
            $fingerprint = RestoreFiles::fingerprint($source);
            $this->info('Required backup key fingerprint: '.$fingerprint);
            BackupArchive::requireSodium();
            if (! extension_loaded('zip')) {
                throw new BackupFormatException('Restore needs PHP zip. Ask IT to enable extension=zip in php.ini.');
            }
            if ($this->option('private-key') === null) {
                throw new BackupFormatException('Supply the offline key file using --private-key.');
            }
            if ($replace && $this->option('drill')) {
                throw new BackupFormatException('Choose either a drill or live replacement.');
            }
            if (! $this->input->isInteractive() && $this->developer === null) {
                throw new BackupFormatException('Run restore interactively on the clinic PC to enter the privileged database login.');
            }
            $client = config()->string('cliniq.mysql_path');
            if (! is_file($client) || ! is_readable($client)) {
                throw new BackupFormatException('The MariaDB client could not be found. Check CLINIQ_MYSQL_PATH.');
            }
            $root = storage_path('app/restore-work');
            $size = @filesize($source);
            $available = @disk_free_space(is_dir($root) ? $root : storage_path());
            $limit = RestoreFiles::expansionLimit($size === false ? 0 : $size, $available);
            [$host, $port, $live] = RestoreDatabase::settings();
            $stamp = ClinicTime::now()->format('Ymd_Hi');
            $target = (string) ($this->option('into') ?? 'cliniq_restore_'.$stamp);
            RestoreDatabase::identifier($target);
            if (strcasecmp($target, $live) === 0 || strcasecmp($target, 'cliniq_dev') === 0) {
                throw new BackupFormatException('Choose a new database. The live and demo databases are reserved.');
            }
            WindowsBackupPermissions::requirePrivateDirectory($root);
            if ($replace) {
                $this->confirmReplacement($live, $filename, $keys);
            }
            $lock = Cache::lock(BackupService::RUN_LOCK, 7200);
            if (! $lock instanceof Lock || ! $lock->get()) {
                throw new BackupFormatException(BackupService::RUNNING_MESSAGE);
            }
            try {
                $database = $this->login($host, $port, $live);
                $database->checkNew($target);
                $this->restore($source, $filename, $target, $stamp, $limit, $root, $client, $database, $lock, $import, $migrator, $backups, $audit);
                if ($replace) {
                    $this->record($filename, $fingerprint, 'replacement complete; previous database '.($this->rollback['before'] ?? 'unknown'));
                    if ($this->callSilent('up') !== self::SUCCESS || app()->isDownForMaintenance()) {
                        throw new BackupFormatException('The clinic app could not be brought online.');
                    }
                    $this->info('Live database replaced. Everyone must sign in again.');
                } else {
                    try {
                        $this->record($filename, $fingerprint, $this->option('drill') ? 'drill complete' : 'inspection restore complete in '.$target);
                    } catch (BackupFormatException $error) {
                        $this->warn($error->getMessage());
                    }
                }
                $result = self::SUCCESS;
            } finally {
                $lock->release();
            }
        } catch (BackupFormatException|BusinessRuleViolation $error) {
            $this->error($error->getMessage());
        } catch (Throwable $error) {
            Log::error('Unexpected backup restore failure', ['type' => $error::class]);
            $this->error('The restore could not finish. Ask IT to check the Laravel logs in storage/logs.');
        }
        if ($result !== self::SUCCESS && $this->rollback !== null) {
            $this->showRollback($this->rollback);
        } elseif ($result !== self::SUCCESS && $replace && app()->isDownForMaintenance()) {
            $this->warn('CLINIQ is in maintenance mode. Verify the live database before reopening the app.');
        }
        if ($replace && $fingerprint !== null && $result !== self::SUCCESS) {
            try {
                $this->record($filename, $fingerprint, 'failed');
            } catch (BackupFormatException $error) {
                $this->error($error->getMessage());

                return self::FAILURE;
            }
        }

        return $result;
    }

    private function login(string $host, int $port, string $live): RestoreDatabase
    {
        if ($this->developer !== null) {
            return $this->developer->connect($host, $port, $live);
        }
        $username = $this->ask('Privileged MariaDB username');
        $password = $this->output->askQuestion((new Question('Privileged MariaDB password'))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false));
        if (! is_string($username) || $username === '' || ! is_string($password)) {
            throw new BackupFormatException('A privileged username and a securely entered password are required.');
        }
        $password = rtrim($password, "\r\n");
        try {
            return RestoreDatabase::connect($host, $port, $live, $username, $password);
        } finally {
            sodium_memzero($password);
        }
    }

    private function restore(
        string $source, string $filename, string $target, string $stamp,
        int $limit, string $root, string $client, RestoreDatabase $database, Lock $lock,
        RestoreImport $import, Migrator $migrator, BackupService $backups, AuditLogger $audit,
    ): void {
        $started = microtime(true);
        $work = RestoreFiles::workspace($root);
        $created = false;
        $retain = false;
        try {
            WindowsBackupPermissions::requirePrivateDirectory($work);
            $archive = $work.DIRECTORY_SEPARATOR.'backup.zip';
            $dump = $work.DIRECTORY_SEPARATOR.'cliniq.sql';
            $secret = BackupKeys::readPrivate((string) $this->option('private-key'));
            try {
                BackupArchive::decrypt($source, $archive, $secret);
            } finally {
                sodium_memzero($secret);
            }
            $backupDate = RestoreFiles::extract($archive, $dump, $limit);
            $tableList = RestoreFiles::tables($dump);
            $database->create($target);
            $created = true;
            $this->load($work, $client, $target, $tableList, $database, $import, $migrator);
            $this->warnIfKeyMismatch($database, $target);
            $drill = (bool) $this->option('drill');
            $this->summary($database, $target, $backupDate, $started, $drill);
            if ($this->option('replace-live')) {
                $this->replace($database, $lock, $target, $stamp, $filename, $backups, $audit);
            } elseif (! $drill) {
                $retain = true;
                $this->info('Database kept for inspection: '.$target);
            }
        } finally {
            try {
                // A failed swap keeps the staging schema available for manual recovery.
                if ($created && ! $retain && $this->rollback === null) {
                    $database->drop($target);
                    if ($this->option('drill')) {
                        $this->info('Temporary drill database removed: '.$target);
                    }
                }
            } catch (PDOException) {
                throw new BackupFormatException('The temporary database could not be removed. Ask IT to inspect and remove '.$target.'.');
            } finally {
                RestoreFiles::cleanup($work);
            }
        }
    }

    /** @param array<string, bool> $tables */
    private function load(string $work, string $client, string $target, array $tables, RestoreDatabase $database, RestoreImport $import, Migrator $migrator): void
    {
        $username = 'clr_'.bin2hex(random_bytes(12));
        $password = bin2hex(random_bytes(32));
        try {
            $database->createImporter($target, $username, $password);
            try {
                $import->load($client, $work, $target, $database->host, $database->port, $username, $password);
                $database->verify($target, $tables);
                $this->checkMigrations($migrator, $database, $target, $username, $password);
            } finally {
                try {
                    $database->dropImporter($username);
                } catch (PDOException) {
                    throw new BackupFormatException('MariaDB could not remove the temporary importer. Ask IT to remove account '.$username.' at '.$database->host.'.');
                }
            }
        } finally {
            sodium_memzero($password);
        }
    }

    private function checkMigrations(Migrator $migrator, RestoreDatabase $database, string $target, string $username, #[\SensitiveParameter] string $password): void
    {
        $known = array_keys($migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]));
        $loaded = $database->migrations($target);
        if (array_diff($loaded, $known) !== []) {
            throw new BackupFormatException('This backup contains migrations that this CLINIQ installation does not know. Install the matching or newer CLINIQ version.');
        }
        $pending = array_values(array_diff($known, $loaded));
        if ($pending === []) {
            return;
        }
        $this->warn('The backup needs these migrations:');
        foreach ($pending as $migration) {
            $this->line($migration);
        }
        $approved = $this->developer === null ? $this->confirm('Apply these migrations to the new database?') : $this->developer->approvedMigrations === $pending;
        if (! $approved) {
            throw new BackupFormatException('Restore stopped because the migrations were declined.');
        }
        $connection = 'cliniq_restore_import';
        config(['database.connections.'.$connection => [
            'driver' => 'mariadb', 'host' => $database->host, 'port' => $database->port, 'database' => $target,
            'username' => $username, 'password' => $password, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true,
        ]]);
        try {
            if ($this->callSilent('migrate', ['--database' => $connection, '--force' => true]) !== self::SUCCESS
                || array_diff($known, $database->migrations($target)) !== []) {
                throw new BackupFormatException('The pending migrations could not be applied to the new database.');
            }
        } finally {
            DB::purge($connection);
            config(['database.connections.'.$connection => null]);
        }
    }

    private function warnIfKeyMismatch(RestoreDatabase $database, string $target): void
    {
        $secret = $database->authenticator($target);
        if ($secret === null) {
            return;
        }
        try {
            $plaintext = Crypt::decryptString($secret);
            sodium_memzero($plaintext);
        } catch (DecryptException|MissingAppKeyException|\RuntimeException) {
            $this->warn('The configured APP_KEY could not read a restored authenticator secret. Return the original APP_KEY before testing sign-in.');
        }
    }

    private function summary(RestoreDatabase $database, string $target, string $backupDate, float $started, bool $drill): void
    {
        $counts = [];
        foreach (['users', 'students', 'audit_logs', 'visits'] as $name) {
            $counts[] = $name.' '.$database->count($target, $name);
        }
        $this->info(sprintf('Verified backup from %s in %.1f seconds. %d tables.', $backupDate, microtime(true) - $started, count($database->tables($target))));
        $this->line(implode(', ', $counts));
        if ($drill) {
            $this->line('Newest visit date: '.$database->newestVisit($target));
        }
    }

    private function confirmReplacement(string $live, string $filename, BackupKeys $keys): void
    {
        if (strcasecmp($live, 'cliniq_dev') === 0) {
            throw new BackupFormatException('The demo database cannot be replaced.');
        }
        if (! in_array(Cache::getDefaultDriver(), app()->environment('testing') ? ['file', 'array'] : ['file'], true)
            || config('app.maintenance.driver') !== 'file') {
            throw new BackupFormatException('Live replacement needs the clinic installation’s separate file cache lock and file maintenance mode.');
        }
        if (! $keys->isInstalled()) {
            throw new BackupFormatException('Install the public backup key before replacing the live database.');
        }
        $phrase = 'REPLACE '.$live.' WITH '.substr($filename, 0, -8);
        $confirmation = $this->developer === null ? $this->ask('Type '.$phrase.' to confirm') : $this->developer->confirmation;
        if ($confirmation !== $phrase) {
            throw new BackupFormatException('The confirmation did not match. The live database was not replaced.');
        }
    }

    private function replace(
        RestoreDatabase $database, Lock $lock, string $staging, string $stamp, string $filename,
        BackupService $backups, AuditLogger $audit,
    ): void {
        $live = $database->live;
        $before = substr($live, 0, 31).'_before_restore_'.$stamp;
        $database->checkNew($before);
        $database->ensureAtomicSwapSupported();
        $database->ensureMovable($live);
        $database->ensureMovable($staging);
        $sessionDriver = config()->string('session.driver');
        if (! in_array($sessionDriver, ['file', 'database', ...(app()->environment('testing') ? ['array'] : [])], true)
            || ($sessionDriver === 'database' && ((config('session.connection') ?? DB::getDefaultConnection()) !== DB::getDefaultConnection()
                || config('session.table') !== 'sessions'))) {
            throw new BackupFormatException('The configured session store cannot be cleared by live replacement.');
        }
        $event = new AuditEvent(null, null, AuditAction::Update, AuditTarget::Backup, null, 'Database restore', ClinicTime::now(), summary: 'Database restored from '.$filename, developerActor: $this->developer !== null);
        if (! app()->isDownForMaintenance() && (($this->developer === null && ! $this->confirm('Put CLINIQ into maintenance mode now?')) || $this->callSilent('down') !== self::SUCCESS)) {
            throw new BackupFormatException('Live replacement requires maintenance mode. The live database was not replaced.');
        }
        $this->requireCutoverProtection($lock);
        DB::disconnect();
        $database->ensureIdle();
        $log = @fopen(storage_path('logs/restore.log'), 'ab');
        if ($log === false) {
            throw new BackupFormatException('The restore log could not be opened at storage/logs/restore.log.');
        }
        fclose($log);
        $safety = $backups->safetyBackup($lock);
        $this->info('Encrypted safety backup: '.$safety);
        DB::disconnect();
        $database->ensureIdle();
        $this->requireCutoverProtection($lock);
        $database->ensureMovable($live);
        $database->ensureMovable($staging);
        $rollback = ['staging' => $staging, 'before' => $before, 'sql' => $database->rollbackSql($staging, $before)];
        $database->create($before);
        $this->rollback = $rollback;
        try {
            $database->swap($staging, $before);
        } catch (PDOException) {
            if ($database->tables($before) === []) {
                $database->drop($before);
                $this->rollback = null;
                throw new BackupFormatException('MariaDB refused the table swap. The live database was not replaced. CLINIQ remains in maintenance mode.');
            }
            throw new BackupFormatException('MariaDB could not confirm the table swap.');
        }
        $this->info('Previous database kept as '.$before.'.');
        $this->signOutAndAudit($sessionDriver, $event, $audit);
        // Run the optimize:clear tasks individually so a failed subcommand keeps maintenance enabled.
        foreach (app(OptimizeClearCommand::class)->getOptimizeClearTasks() as $command) {
            if (! is_string($command) || $this->callSilent($command) !== self::SUCCESS) {
                throw new BackupFormatException('Laravel could not clear all caches. CLINIQ remains in maintenance mode.');
            }
        }
        $database->drop($staging);
    }

    private function requireCutoverProtection(Lock $lock): void
    {
        clearstatcache();
        if (! app()->isDownForMaintenance() || (app()->maintenanceMode()->data()['secret'] ?? null) !== null || ! $lock->isOwnedByCurrentProcess()) {
            throw new BackupFormatException('Live replacement needs maintenance mode without a browser bypass and an active backup lock.');
        }
    }

    private function signOutAndAudit(string $driver, AuditEvent $event, AuditLogger $audit): void
    {
        DB::transaction(function () use ($audit, $event): void {
            foreach (['sessions', 'personal_access_tokens'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
            $audit->record(new AuditEvent(
                $event->actorId, $event->actorRole, $event->action, $event->targetType, $event->targetId,
                $event->targetLabel, ClinicTime::now(), summary: $event->summary, developerActor: $event->developerActor,
            ));
        });
        if ($driver === 'file') {
            $path = config()->string('session.files');
            foreach (glob($path.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                if (preg_match('/\A[a-zA-Z0-9]{40}\z/', basename($file)) === 1 && (is_file($file) || is_link($file)) && ! @unlink($file)) {
                    throw new BackupFormatException('A saved browser session could not be removed. CLINIQ remains in maintenance mode.');
                }
            }
        }
    }

    private function record(string $filename, string $fingerprint, string $result): void
    {
        $log = storage_path('logs/restore.log');
        $operator = WindowsOperator::identity();
        $line = ClinicTime::now()->toIso8601String().' | '.$filename.' | '.$fingerprint.' | '.$operator.' | '.$result.PHP_EOL;
        if (@file_put_contents($log, $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
            throw new BackupFormatException('The restore log could not be written at storage/logs/restore.log.');
        }
    }

    /** @param array{staging: string, before: string, sql: string} $rollback */
    private function showRollback(array $rollback): void
    {
        $staging = RestoreDatabase::identifier($rollback['staging']);
        $before = RestoreDatabase::identifier($rollback['before']);
        $this->error('Keep CLINIQ in maintenance mode. Ask IT to check that '.$before.' contains the previous tables before rolling back.');
        $this->line('In the privileged MariaDB client, confirm '.$staging.' is empty, then run:');
        $this->line('CREATE DATABASE IF NOT EXISTS '.$staging.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
        $this->line($rollback['sql']);
        $this->line('Verify the previous data and run php artisan optimize:clear and php artisan up when it is safe to reopen CLINIQ.');
    }
}

<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\RestoreDatabase;
use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use App\Shared\Support\Row;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;

final readonly class DeveloperMaintenanceOperations
{
    public function __construct(private Migrator $migrator, private BackupKeys $keys) {}

    /** @param array<string, mixed> $request */
    public function run(string $command, #[\SensitiveParameter] array $request, DeveloperRestoreOutput $output): int
    {
        if (! isset(DeveloperOperationsController::PHRASES[$command])
            || ($request['confirmation'] ?? null) !== DeveloperOperationsController::PHRASES[$command]
            || app()->isDownForMaintenance()) {
            throw new RuntimeException('The maintenance command is not available.');
        }
        if ($command === 'backup-now') {
            return Artisan::call('cliniq:backup', [], $output);
        }

        $lock = Cache::lock(BackupService::RUN_LOCK, 7200);
        if (! $lock->get()) {
            throw new RuntimeException('A backup, restore, or maintenance command is already running.');
        }
        try {
            return match ($command) {
                'sync-holidays' => Artisan::call('cliniq:sync-holidays', ['--force' => true], $output),
                'close-missed-follow-ups' => Artisan::call('cliniq:close-missed-follow-ups', [], $output),
                'clear-compiled-caches' => $this->clearCaches($output),
                'apply-migrations' => $this->migrate($request, $output),
                'setup-backup-key', 'rotate-backup-key' => $this->keys($command, Row::text($request['keyPath'] ?? null), $output),
                'check-backup-readiness' => Artisan::call('cliniq:security-check', [], $output),
                'install-scheduler' => $this->installScheduler(Row::text($request['account'] ?? null), $output),
            };
        } finally {
            $lock->release();
        }
    }

    /**
     * ADR-109: the same installer IT runs (scripts/scheduler.ps1, ADR-103), started by the worker. It works
     * only when Apache runs with administrator rights (as a Windows service it runs as SYSTEM); otherwise the
     * script refuses, and the job says to use an administrator terminal instead.
     */
    private function installScheduler(string $account, DeveloperRestoreOutput $output): int
    {
        $script = realpath(base_path('../scripts/scheduler.ps1'));
        if (PHP_OS_FAMILY !== 'Windows' || $script === false) {
            throw new RuntimeException('The scheduler installer runs only on the Windows clinic PC.');
        }
        $arguments = [
            'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe', '-NoProfile', '-NonInteractive',
            '-ExecutionPolicy', 'Bypass', '-File', $script, 'install', '-PhpPath', config()->string('cliniq.php_path'),
        ];
        if ($account !== '') {
            array_push($arguments, '-User', $account);
        }
        $result = Process::timeout(120)->run($arguments);
        foreach (preg_split('/\R/', trim($result->output()."\n".$result->errorOutput())) ?: [] as $line) {
            $line = trim(str_replace('CLINIQ scheduler: ', '', $line));
            if ($line !== '') {
                $output->writeln(mb_substr($line, 0, 300));
            }
        }

        return $result->exitCode() ?? 1;
    }

    private function clearCaches(DeveloperRestoreOutput $output): int
    {
        foreach (['config:clear', 'route:clear', 'view:clear'] as $command) {
            if (Artisan::call($command, [], $output) !== 0) {
                return 1;
            }
        }

        return 0;
    }

    /** @param array<string, mixed> $request */
    private function migrate(#[\SensitiveParameter] array $request, DeveloperRestoreOutput $output): int
    {
        [$host, $port, $live] = RestoreDatabase::settings();
        if (strcasecmp($live, 'cliniq_dev') === 0) {
            throw new RuntimeException('The demo database cannot be migrated from the Developer Console.');
        }
        $username = $request['username'] ?? null;
        $password = $request['password'] ?? null;
        if (! is_string($username) || $username === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Enter the migration account username and password.');
        }
        $approved = $request['approvedMigrations'] ?? null;

        $connection = 'cliniq_developer_migration';
        config(['database.connections.'.$connection => [
            'driver' => 'mariadb', 'host' => $host, 'port' => $port, 'database' => $live,
            'username' => $username, 'password' => $password, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true,
        ]]);
        try {
            return $this->migrator->usingConnection($connection, function () use ($approved, $connection, $output): int {
                $pending = DeveloperOperationsController::pending($this->migrator);
                foreach ($pending as $file) {
                    $output->writeln($file);
                }
                if ($approved !== $pending) {
                    $output->writeln('The pending migration list changed. Review it and confirm again.');

                    return 1;
                }
                if ($pending === []) {
                    $output->writeln('No pending migrations.');

                    return 0;
                }

                $code = Artisan::call('migrate', ['--database' => $connection, '--force' => true], $output);
                if ($code === 0 && DeveloperOperationsController::pending($this->migrator) === []) {
                    $output->writeln('Pending migrations applied.');

                    return 0;
                }

                return 1;
            });
        } finally {
            DB::purge($connection);
            config(['database.connections.'.$connection => null]);
            sodium_memzero($password);
        }
    }

    private function keys(string $command, string $private, DeveloperRestoreOutput $output): int
    {
        if (preg_match('/\A[A-Za-z]:[\\\\\/]/', $private) !== 1 || preg_match('/[:<>"|?*]/', substr($private, 2)) === 1) {
            throw new RuntimeException('Choose a new key path on the offline removable drive.');
        }
        $trusted = DeveloperDeploymentSettings::operatorSid().','.DeveloperDeploymentSettings::apacheSid();
        WindowsBackupPermissions::requireRestrictedDirectory(dirname($private), $trusted, removable: true);
        $locations = array_values(DB::table('backup_locations')->pluck('path')->map(Row::text(...))->all());
        if ($command === 'setup-backup-key') {
            $fingerprint = $this->keys->setup($private, $locations);
        } else {
            $public = $private.'.public';
            $this->keys->generate($private, $public, $locations);
            $fingerprint = $this->keys->install(BackupKeys::readPublic($public), replace: true);
        }
        $output->writeln('Backup key fingerprint: '.$fingerprint);

        return 0;
    }
}

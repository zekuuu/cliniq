<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperInstallation;
use App\DeveloperConsole\DeveloperMaintenanceOperations;
use App\DeveloperConsole\DeveloperRestoreArchives;
use App\DeveloperConsole\DeveloperRestoreOutput;
use App\DeveloperConsole\DeveloperRestoreTransport;
use App\Modules\BackupVerification\Commands\RestoreBackupCommand;
use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\DeveloperRestoreInput;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\Support\ClinicTime;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;

beforeEach(function (): void {
    $port = filter_var(getenv('CLINIQ_RESTORE_TEST_PORT'), FILTER_VALIDATE_INT);
    if ($port === false || $port < 1024 || $port === 3306 || ! extension_loaded('sodium') || ! extension_loaded('zip')) {
        $this->markTestSkipped('Start a disposable cliniq-restore-test MariaDB instance and set CLINIQ_RESTORE_TEST_PORT to run the CLI integration tests.');
    }
    $this->restoreAdmin = new PDO("mysql:host=127.0.0.1;port={$port}", 'root', '');
    if (! str_contains((string) $this->restoreAdmin->query('SELECT @@datadir')->fetchColumn(), 'cliniq-restore-test-')) {
        throw new RuntimeException('Restore tests require the disposable MariaDB instance.');
    }
    $this->travelTo(ClinicTime::now()->startOfMinute());
    $id = bin2hex(random_bytes(5));
    $this->restoreLogin = 'cliniq_restore_test_'.$id;
    $this->restorePassword = ' '.bin2hex(random_bytes(16)).' ';
    $this->restoreSource = 'cliniq_check_restore_'.$id;
    $this->restoreTarget = 'cliniq_restore_'.$id;
    $this->restoreBefore = $this->restoreSource.'_before_restore_'.ClinicTime::now()->format('Ymd_Hi');
    $this->restoreFolder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-restore-fixture-'.$id;
    $this->restoreAdmin->exec('CREATE DATABASE `'.$this->restoreSource.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $account = $this->restoreAdmin->quote($this->restoreLogin)."@'127.0.0.1'";
    $this->restoreAdmin->exec('CREATE USER '.$account.' IDENTIFIED BY '.$this->restoreAdmin->quote($this->restorePassword));
    $this->restoreAdmin->exec('GRANT ALL PRIVILEGES ON *.* TO '.$account.' WITH GRANT OPTION');
    foreach (['storage/app', 'storage/logs', 'storage/framework/views', 'bootstrap/cache', 'backups', 'offline'] as $folder) {
        File::ensureDirectoryExists($this->restoreFolder.'/'.$folder);
    }
    app()->useStoragePath($this->restoreFolder.'/storage');
    app()->useBootstrapPath($this->restoreFolder.'/bootstrap');
    config([
        'database.connections.restore_fixture' => [
            'driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => $port, 'database' => $this->restoreSource,
            'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
        ],
        'view.compiled' => $this->restoreFolder.'/storage/framework/views',
        'cache.default' => 'array',
    ]);
    DB::setDefaultConnection('restore_fixture');
    $this->artisan('migrate', ['--force' => true, '--seed' => true])->assertSuccessful();
    DB::table('backup_locations')->insert(['label' => 'Fixture', 'path' => $this->restoreFolder.'/backups', 'enabled' => true]);
    $this->restoreKey = $this->restoreFolder.'/offline/private.key';
    app(BackupKeys::class)->setup($this->restoreKey, []);
});

afterEach(function (): void {
    if (! isset($this->restoreSource)) {
        return;
    }
    DB::purge('restore_fixture');
    foreach ([$this->restoreTarget, $this->restoreBefore, $this->restoreSource] as $database) {
        $this->restoreAdmin->exec('DROP DATABASE IF EXISTS `'.$database.'`');
    }
    $this->restoreAdmin->exec('DROP USER '.$this->restoreAdmin->quote($this->restoreLogin)."@'127.0.0.1'");
    File::deleteDirectory($this->restoreFolder);
    $this->travelBack();
});

function restoreTestArchive(object $test): string
{
    app(BackupService::class)->run(null, 'system');
    $files = glob($test->restoreFolder.'/backups/.cliniq/backups/*/*/*.zip.enc') ?: [];
    expect($files)->toHaveCount(1);

    return $files[0];
}

/** @param list<string> $inputs */
function runRestoreTest(object $test, string $source, array $inputs = ['root', ''], array $options = []): CommandTester
{
    $tester = new CommandTester(app(Kernel::class)->all()['cliniq:backup-restore']);
    $root = array_search('root', $inputs, true);
    if ($root !== false) {
        array_splice($inputs, $root, 2, [$test->restoreLogin, $test->restorePassword]);
    }
    $tester->setInputs($inputs);
    $tester->execute([
        'file' => $source,
        '--private-key' => $test->restoreKey,
        '--into' => $test->restoreTarget,
        ...$options,
    ], ['capture_stderr_separately' => true]);

    return $tester;
}

function restoreTestDatabaseExists(object $test, string $name): bool
{
    $statement = $test->restoreAdmin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $statement->execute([$name]);

    return (int) $statement->fetchColumn() === 1;
}

it('restores a seeded backup and verifies every table while leaving the source and other databases alone', function (): void {
    $pdo = DB::connection()->getPdo();
    $saved = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $saved[$table] = $pdo->query('CHECKSUM TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
    }
    $archive = restoreTestArchive($this);
    $result = runRestoreTest($this, $archive);
    expect($result->getStatusCode())->toBe(0, $result->getDisplay())
        ->and($result->getDisplay())->toContain('Database kept for inspection')
        ->not->toContain($this->restorePassword);
    foreach ($saved as $table => $checksum) {
        $copy = $this->restoreAdmin->query('CHECKSUM TABLE `'.$this->restoreTarget.'`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
        expect((int) $copy)->toBe((int) $checksum, $table);
    }
    $existing = runRestoreTest($this, $archive);
    expect($existing->getStatusCode())->toBe(1)
        ->and($existing->getDisplay())->toContain('database already exists');
    expect(glob($this->restoreFolder.'/storage/app/restore-work/*') ?: [])->toBe([]);
});

it('drills successfully and removes the temporary schema', function (): void {
    $result = runRestoreTest($this, restoreTestArchive($this), options: ['--drill' => true]);
    expect($result->getStatusCode())->toBe(0, $result->getDisplay())
        ->and($result->getDisplay())->toContain('Newest visit date:', 'Temporary drill database removed')
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
});

it('runs the same drill from an in-memory developer credential', function (): void {
    $command = app(Kernel::class)->all()['cliniq:backup-restore'];
    expect($command)->toBeInstanceOf(RestoreBackupCommand::class);
    $output = new BufferedOutput;
    $identity = new DeveloperRestoreInput($this->restoreLogin, $this->restorePassword, '', []);
    $status = $command->runFromDeveloper([
        'file' => restoreTestArchive($this), '--private-key' => $this->restoreKey,
        '--into' => $this->restoreTarget, '--drill' => true,
    ], $identity, $output);
    $text = $output->fetch();
    expect($status)->toBe(0, $text)->and($text)->toContain('Temporary drill database removed:')
        ->not->toContain($this->restorePassword, 'Privileged MariaDB password');
    expect(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
});

it('validates an encrypted local archive independently of the backup history and drills it', function (): void {
    $archive = restoreTestArchive($this);
    $archives = app(DeveloperRestoreArchives::class);
    $expected = realpath($archive);
    DB::setDefaultConnection('unavailable_history_fixture');
    try {
        expect($archives->localPath($archive))->toBe($expected);
        foreach (['\\\\server\\backups\\'.basename($archive), dirname($archive).'/../'.basename($archive), $archive.':alternate'] as $unsafe) {
            expect(fn () => $archives->localPath($unsafe))->toThrow(BackupFormatException::class);
        }
        $plain = dirname($archive).'/cliniq-2026-12-18_at_16-00-99.zip.enc';
        File::put($plain, 'Not an encrypted backup');
        expect(fn () => $archives->localPath($plain))->toThrow(BackupFormatException::class);
    } finally {
        DB::setDefaultConnection('restore_fixture');
    }
    $command = app(Kernel::class)->all()['cliniq:backup-restore'];
    $output = new BufferedOutput;
    expect($command->runFromDeveloper([
        'file' => $archives->localPath($archive), '--private-key' => $this->restoreKey,
        '--into' => $this->restoreTarget, '--drill' => true,
    ], new DeveloperRestoreInput($this->restoreLogin, $this->restorePassword, '', []), $output))->toBe(0);
    expect(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
});

it('applies only reviewed migrations using a separate schema login and restores the ordinary connection', function (): void {
    $migration = '2026_12_16_220001_add_session_revocation_to_users';
    DB::statement('ALTER TABLE users DROP COLUMN session_revocation_version, DROP COLUMN requires_authenticator_setup');
    DB::table('migrations')->where('migration', $migration)->delete();
    $ordinary = 'fixture_reader_'.bin2hex(random_bytes(5));
    $ordinaryPassword = bin2hex(random_bytes(16));
    $account = $this->restoreAdmin->quote($ordinary)."@'127.0.0.1'";
    $this->restoreAdmin->exec('CREATE USER '.$account.' IDENTIFIED BY '.$this->restoreAdmin->quote($ordinaryPassword));
    $this->restoreAdmin->exec('GRANT SELECT ON `'.$this->restoreSource.'`.* TO '.$account);
    $original = config('database.connections.restore_fixture');
    config(['database.connections.restore_fixture.username' => $ordinary, 'database.connections.restore_fixture.password' => $ordinaryPassword]);
    DB::purge('restore_fixture');
    $installation = app(DeveloperInstallation::class);
    File::ensureDirectoryExists($installation->runtimeDirectory());
    $transport = app(DeveloperRestoreTransport::class);
    $job = bin2hex(random_bytes(16));
    $output = new DeveloperRestoreOutput($transport, $job);
    $operations = app(DeveloperMaintenanceOperations::class);
    $input = ['confirmation' => 'MIGRATE DATABASE', 'username' => $this->restoreLogin, 'password' => $this->restorePassword];
    try {
        expect($operations->run('apply-migrations', $input + ['approvedMigrations' => []], $output))->toBe(1);
        expect(DB::getDefaultConnection())->toBe('restore_fixture');
        expect(DB::table('migrations')->where('migration', $migration)->exists())->toBeFalse();
        expect($operations->run('apply-migrations', $input + ['approvedMigrations' => [$migration]], $output))->toBe(0);
        expect(DB::table('migrations')->where('migration', $migration)->exists())->toBeTrue();
        expect(DB::getDefaultConnection())->toBe('restore_fixture');
        expect(DB::connection()->getConfig('username'))->toBe($ordinary);
        expect(config('database.connections.cliniq_developer_migration'))->toBeNull();
        expect(json_encode($transport->read($job)))->not->toContain($this->restorePassword, $ordinaryPassword);
    } finally {
        DB::purge('restore_fixture');
        config(['database.connections.restore_fixture' => $original]);
        $this->restoreAdmin->exec('DROP USER '.$account);
    }
});

it('refuses unsafe destinations, failed logins and concurrent backups without creating files or schemas', function (): void {
    $file = restoreTestArchive($this);
    $cases = [
        [[], ['--into' => 'cliniq_dev'], 'reserved'],
        [[], ['--into' => $this->restoreSource], 'reserved'],
        [[], ['--into' => 'bad-name'], 'letters, digits or underscores'],
        [['nobody', 'fixture-password-do-not-print'], [], 'did not accept the privileged login'],
    ];
    foreach ($cases as [$inputs, $options, $error]) {
        $result = runRestoreTest($this, $file, $inputs, $options);
        expect($result->getStatusCode())->toBe(1)
            ->and($result->getDisplay())->toContain($error)
            ->not->toContain('fixture-password-do-not-print');
    }
    $lock = Cache::lock(BackupService::RUN_LOCK, 60);
    expect($lock->get())->toBeTrue();
    try {
        expect(runRestoreTest($this, $file, [])->getDisplay())->toContain(BackupService::RUNNING_MESSAGE);
    } finally {
        $lock->release();
    }
    expect(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse()
        ->and(glob($this->restoreFolder.'/storage/app/restore-work/*') ?: [])->toBe([]);
});

it('handles older and unknown migrations and removes failed drill schemas', function (): void {
    $migration = '2026_12_03_063838_drop_pe_referrals_table';
    DB::table('migrations')->where('migration', $migration)->delete();
    $older = restoreTestArchive($this);
    $result = runRestoreTest($this, $older, ['root', '', 'no'], ['--drill' => true]);
    expect($result->getStatusCode())->toBe(1)
        ->and($result->getDisplay())->toContain($migration, 'migrations were declined')
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();

    $approved = runRestoreTest($this, $older, ['root', '', 'yes'], ['--drill' => true]);
    expect($approved->getStatusCode())->toBe(0, $approved->getDisplay())
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();

    DB::table('migrations')->insert(['migration' => '2027_01_01_000000_unknown', 'batch' => 2]);
    app(BackupService::class)->run(null, 'system');
    $files = glob($this->restoreFolder.'/backups/.cliniq/backups/*/*/*.zip.enc');
    $newer = array_values(array_diff($files, [$older]))[0];
    $result = runRestoreTest($this, $newer, options: ['--drill' => true]);
    expect($result->getStatusCode())->toBe(1)
        ->and($result->getDisplay())->toContain('migrations that this CLINIQ installation does not know')
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse()
        ->and(glob($this->restoreFolder.'/storage/app/restore-work/*') ?: [])->toBe([]);
});

it('refuses a wrong key and damaged, truncated, unsupported, plain or renamed archives without leaving work behind', function (): void {
    $source = restoreTestArchive($this);
    $contents = file_get_contents($source);
    $cases = [
        ['cliniq-2026-12-16_at_08-00-2.zip.enc', substr_replace($contents, chr(ord($contents[140]) ^ 1), 140, 1), 'damaged or truncated'],
        ['cliniq-2026-12-16_at_08-00-3.zip.enc', substr($contents, 0, 110), 'header is truncated'],
        ['cliniq-2026-12-16_at_08-00-4.zip.enc', substr_replace($contents, "\x02", 4, 1), 'version is not supported'],
        ['cliniq-2026-12-16_at_08-00.zip', "PK\x03\x04", 'This backup is not encrypted'],
        ['renamed.zip.enc', $contents, 'backup filename'],
    ];
    foreach ($cases as [$filename, $bytes, $error]) {
        $path = $this->restoreFolder.'/'.$filename;
        file_put_contents($path, $bytes);
        $result = runRestoreTest($this, $path);
        expect($result->getStatusCode())->toBe(1)
            ->and($result->getDisplay())->toContain($error)
            ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
    }

    $wrong = $this->restoreFolder.'/offline/wrong.key';
    $keys = app(BackupKeys::class);
    $keys->generate($wrong, $this->restoreFolder.'/offline/wrong-public.key', []);
    $result = runRestoreTest($this, $source, options: ['--private-key' => $wrong]);
    expect($result->getStatusCode())->toBe(1)
        ->and($result->getDisplay())->toContain('does not match')
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
    $keys->install(BackupKeys::readPublic($this->restoreFolder.'/offline/wrong-public.key'), true);
    $result = runRestoreTest($this, $source, options: ['--drill' => true]);
    expect($result->getStatusCode())->toBe(0, $result->getDisplay())
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse()
        ->and(glob($this->restoreFolder.'/storage/app/restore-work/*') ?: [])->toBe([]);
});

it('warns about a mismatched app key while keeping the database', function (): void {
    $otherKey = new Encrypter(random_bytes(32), 'AES-256-CBC');
    DB::table('users')->limit(1)->update(['totp_secret' => $otherKey->encryptString('synthetic TOTP fixture'), 'totp_confirmed_at' => now()]);
    $result = runRestoreTest($this, restoreTestArchive($this));
    expect($result->getStatusCode())->toBe(0, $result->getDisplay())
        ->and($result->getDisplay())->toContain('original APP_KEY')
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeTrue();
});

it('guards live replacement and then keeps the previous tables, signs everyone out and records the event', function (): void {
    $sessions = $this->restoreFolder.'/storage/framework/sessions';
    File::ensureDirectoryExists($sessions);
    $browserSession = $sessions.'/'.str_repeat('a', 40);
    file_put_contents($browserSession, 'browser-session-fixture');
    config(['session.driver' => 'file', 'session.files' => $sessions]);
    DB::statement('CREATE TABLE sessions (id VARCHAR(50) PRIMARY KEY, payload TEXT, last_activity INT) ENGINE=InnoDB');
    DB::statement('CREATE TABLE personal_access_tokens (id BIGINT PRIMARY KEY) ENGINE=InnoDB');
    DB::table('personal_access_tokens')->insert(['id' => 1]);
    DB::table('sessions')->insert(['id' => 'test-session', 'payload' => 'test', 'last_activity' => 1]);
    $file = restoreTestArchive($this);
    $phrase = 'REPLACE '.$this->restoreSource.' WITH '.substr(basename($file), 0, -8);
    $mode = ['--replace-live' => true];
    $installed = app(BackupKeys::class)->installedPath();
    rename($installed, $installed.'.fixture');
    expect(runRestoreTest($this, $file, [], $mode)->getDisplay())->toContain('Install the public backup key');
    rename($installed.'.fixture', $installed);
    $lock = Cache::lock(BackupService::RUN_LOCK, 60);
    expect($lock->get())->toBeTrue();
    try {
        expect(runRestoreTest($this, $file, [$phrase], $mode)->getDisplay())->toContain(BackupService::RUNNING_MESSAGE);
    } finally {
        $lock->release();
    }
    expect(runRestoreTest($this, $file, ['wrong'], $mode)->getDisplay())->toContain('confirmation did not match')
        ->and(runRestoreTest($this, $file, [$phrase, 'root', '', 'no'], $mode)->getDisplay())->toContain('requires maintenance mode');
    DB::table('sessions')->insert(['id' => 'previous-only', 'payload' => 'test', 'last_activity' => 1]);
    $result = runRestoreTest($this, $file, [$phrase, 'root', '', 'yes'], $mode);
    expect($result->getStatusCode())->toBe(0, $result->getDisplay())
        ->and($result->getDisplay())->toContain('Everyone must sign in again')
        ->and(app()->isDownForMaintenance())->toBeFalse()
        ->and(DB::table('sessions')->count())->toBe(0)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0)
        ->and(file_exists($browserSession))->toBeFalse()
        ->and((int) $this->restoreAdmin->query('SELECT COUNT(*) FROM `'.$this->restoreBefore.'`.sessions')->fetchColumn())->toBe(2)
        ->and(DB::table('audit_logs')->where('action_type', 'update')->where('target_type', 'backup')->where('summary', 'Database restored from '.basename($file))->count())->toBe(1)
        ->and(file_get_contents($this->restoreFolder.'/storage/logs/restore.log'))->toContain('replacement complete', basename($file), BackupArchive::requiredFingerprint($file))
        ->and(restoreTestDatabaseExists($this, $this->restoreTarget))->toBeFalse();
});

it('keeps maintenance mode on and provides rollback SQL if a post-swap audit fails', function (): void {
    $file = restoreTestArchive($this);
    $original = app(AuditLogger::class);
    app()->instance(AuditLogger::class, new class($original) implements AuditLogger
    {
        public function __construct(private readonly AuditLogger $original) {}

        public function record(AuditEvent $event): void
        {
            if ($event->summary !== null && str_starts_with($event->summary, 'Database restored from ')) {
                throw new RuntimeException('Audit fixture failure');
            }
            $this->original->record($event);
        }
    });
    $phrase = 'REPLACE '.$this->restoreSource.' WITH '.substr(basename($file), 0, -8);
    $result = runRestoreTest($this, $file, [$phrase, 'root', '', 'yes'], ['--replace-live' => true]);
    expect($result->getStatusCode())->toBe(1)
        ->and($result->getDisplay())->toContain('RENAME TABLE', 'Keep CLINIQ in maintenance mode')
        ->not->toContain('Audit fixture failure')
        ->and(app()->isDownForMaintenance())->toBeTrue()
        ->and(restoreTestDatabaseExists($this, $this->restoreBefore))->toBeTrue();
});

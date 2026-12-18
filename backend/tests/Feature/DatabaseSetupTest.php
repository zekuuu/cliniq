<?php

declare(strict_types=1);

use App\Shared\Database\DatabaseSetupCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

it('rewrites only the database lines of .env', function (): void {
    $env = "APP_KEY=base64:abc\nDB_DATABASE=laravel\n# DB_USERNAME=root\nDB_PASSWORD=\nMAIL_MAILER=log";
    expect(DatabaseSetupCommand::withEnv($env, ['DB_DATABASE' => 'cliniq', 'DB_USERNAME' => 'cliniq_app', 'DB_PASSWORD' => 'abc123', 'DB_PORT' => '3306']))
        ->toBe("APP_KEY=base64:abc\nDB_DATABASE=cliniq\nDB_USERNAME=cliniq_app\nDB_PASSWORD=abc123\nMAIL_MAILER=log\nDB_PORT=3306\n");
});

it('sets up a first installation end to end and refuses to run twice', function (): void {
    $port = filter_var(getenv('CLINIQ_RESTORE_TEST_PORT'), FILTER_VALIDATE_INT);
    if ($port === false || $port < 1024 || $port === 3306) {
        $this->markTestSkipped('Start a disposable cliniq-restore-test MariaDB instance and set CLINIQ_RESTORE_TEST_PORT.');
    }
    $admin = new PDO("mysql:host=127.0.0.1;port={$port}", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if (! str_contains((string) $admin->query('SELECT @@datadir')->fetchColumn(), 'cliniq-restore-test-')) {
        throw new RuntimeException('Database setup tests require the disposable MariaDB instance.');
    }
    $database = 'cliniq_check_setup_'.bin2hex(random_bytes(4));
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-setup-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($folder);
    $envFile = $folder.'/'.app()->environmentFile();
    File::put($envFile, "APP_KEY=base64:fixture\nDB_DATABASE={$database}\nDB_USERNAME=root\nDB_PASSWORD=\n");
    app()->useEnvironmentPath($folder);
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'database.connections.setup_fixture' => [
        'driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => $port, 'database' => $database,
        'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
    ]]);
    $previous = DB::getDefaultConnection();
    DB::setDefaultConnection('setup_fixture');
    $rootPassword = 'root-'.bin2hex(random_bytes(8));
    $migratePassword = 'migrate-'.bin2hex(random_bytes(8));

    try {
        $this->artisan('cliniq:db-setup')
            ->expectsQuestion('Database name', $database)
            ->expectsQuestion('MariaDB administrator username', 'root')
            ->expectsQuestion('Password for root (press Enter if XAMPP still has none)', '')
            ->expectsQuestion('Choose a new password for root (at least 12 characters)', $rootPassword)
            ->expectsQuestion('Type it again', $rootPassword)
            ->expectsQuestion('Choose a password for cliniq_migrate (typed in the Developer Console to apply updates) (at least 12 characters)', $migratePassword)
            ->expectsQuestion('Type it again', $migratePassword)
            ->assertSuccessful();

        $env = File::get($envFile);
        expect($env)->toContain("DB_DATABASE={$database}\n")->toContain("DB_USERNAME=cliniq_app\n");
        preg_match('/^DB_PASSWORD=([0-9a-f]{48})$/m', $env, $match);
        expect($match)->toHaveCount(2);

        $app = new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database}", 'cliniq_app', $match[1], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        expect((int) $app->query('SELECT COUNT(*) FROM users')->fetchColumn())->toBe(0);
        $app->exec('DELETE FROM users WHERE id = 0');
        expect(fn () => $app->exec('DELETE FROM audit_logs'))->toThrow(PDOException::class)
            ->and(fn () => $app->exec('CREATE TABLE intruder (id INT)'))->toThrow(PDOException::class);
        new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database}", 'cliniq_migrate', $migratePassword);

        $this->artisan('cliniq:db-setup')
            ->expectsQuestion('Database name', $database)
            ->expectsQuestion('MariaDB administrator username', 'root')
            ->expectsQuestion('Password for root (press Enter if XAMPP still has none)', $rootPassword)
            ->expectsOutputToContain('already has tables')
            ->assertFailed();
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('setup_fixture');
        try {
            $admin = new PDO("mysql:host=127.0.0.1;port={$port}", 'root', $rootPassword, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException) {
            // The command stopped before changing the root password.
        }
        $admin->exec("DROP DATABASE IF EXISTS `{$database}`");
        $admin->exec("DROP USER IF EXISTS 'cliniq_app'@'localhost', 'cliniq_migrate'@'localhost'");
        foreach (['localhost', '127.0.0.1', '::1'] as $host) {
            $admin->exec("ALTER USER IF EXISTS 'root'@'{$host}' IDENTIFIED BY ''");
        }
        File::deleteDirectory($folder);
    }
});

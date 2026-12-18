<?php

declare(strict_types=1);

namespace App\Shared\Database;

use App\Modules\BackupVerification\Services\RestoreDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use RuntimeException;

/**
 * First installation only: secures root, creates the database and its two accounts,
 * creates the tables with the migration account and gives the app account its grants (ERD section 13).
 */
final class DatabaseSetupCommand extends Command
{
    protected $signature = 'cliniq:db-setup';

    protected $description = 'First installation: create the CLINIQ database, its two MariaDB accounts and the tables';

    public function handle(): int
    {
        $connection = 'cliniq_setup_migration';
        try {
            if (! $this->input->isInteractive()) {
                throw new RuntimeException('Run database setup interactively.');
            }
            if (app()->configurationIsCached()) {
                throw new RuntimeException('Run C:\xampp\php\php.exe artisan optimize:clear first, then run setup again.');
            }
            $envPath = app()->environmentFilePath();
            if (! is_file($envPath) || config()->string('app.key') === '') {
                throw new RuntimeException('Copy .env.example to .env and run key:generate first.');
            }
            [$host, $port, $configured] = RestoreDatabase::settings();
            $database = self::text($this->ask('Database name', $configured === '' ? 'cliniq' : $configured));
            if (preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $database) !== 1) {
                throw new RuntimeException('Use a database name of lowercase letters, digits and underscores.');
            }

            $rootUser = self::text($this->ask('MariaDB administrator username', 'root'));
            $rootPassword = self::text($this->secret('Password for '.$rootUser.' (press Enter if XAMPP still has none)'));
            try {
                $root = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $rootUser, $rootPassword, [
                    PDO::ATTR_TIMEOUT => 5,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException) {
                throw new RuntimeException('MariaDB did not accept that login. Start MySQL in XAMPP and check the password.');
            }

            $tables = $root->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
            $tables->execute([$database]);
            if ((int) $tables->fetchColumn() > 0) {
                throw new RuntimeException("The {$database} database already has tables. This command is for a first installation only; later updates are applied from the Developer Console.");
            }
            $existing = $root->query("SELECT COUNT(*) FROM mysql.user WHERE host = 'localhost' AND user IN ('cliniq_app', 'cliniq_migrate')");
            if ($existing !== false && (int) $existing->fetchColumn() > 0
                && ! $this->confirm('cliniq_app or cliniq_migrate already exists. Their passwords will be replaced. Continue?', false)) {
                throw new RuntimeException('Setup cancelled.');
            }

            if ($rootPassword === '') {
                $newRoot = $this->newPassword('Choose a new password for '.$rootUser);
                foreach (['localhost', '127.0.0.1', '::1'] as $rootHost) {
                    $root->exec('ALTER USER IF EXISTS '.$root->quote($rootUser).'@'.$root->quote($rootHost).' IDENTIFIED BY '.$root->quote($newRoot));
                }
                $this->warn('Root password set. Put the same password in C:\xampp\phpMyAdmin\config.inc.php if you use phpMyAdmin.');
            }
            $migratePassword = $this->newPassword('Choose a password for cliniq_migrate (typed in the Developer Console to apply updates)');
            $appPassword = bin2hex(random_bytes(24));

            $quoted = RestoreDatabase::identifier($database);
            $root->exec("CREATE DATABASE IF NOT EXISTS {$quoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            foreach (['cliniq_migrate' => $migratePassword, 'cliniq_app' => $appPassword] as $user => $password) {
                $root->exec("CREATE USER IF NOT EXISTS '{$user}'@'localhost' IDENTIFIED BY ".$root->quote($password));
                $root->exec("ALTER USER '{$user}'@'localhost' IDENTIFIED BY ".$root->quote($password));
            }
            $root->exec("GRANT ALL PRIVILEGES ON {$quoted}.* TO 'cliniq_migrate'@'localhost'");
            $this->info('Database and accounts created. Creating the tables...');

            config(['database.connections.'.$connection => [
                'driver' => 'mariadb', 'host' => $host, 'port' => $port, 'database' => $database,
                'username' => 'cliniq_migrate', 'password' => $migratePassword, 'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true,
            ]]);
            if ($this->call('migrate', ['--database' => $connection, '--force' => true]) !== self::SUCCESS) {
                throw new RuntimeException('Creating the tables failed. The database holds no clinic data yet: ask IT to drop it, then run setup again.');
            }

            // audit_logs stays append-only and migrations belongs to the migration account.
            $names = $root->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_name NOT IN ('audit_logs', 'migrations') ORDER BY 1");
            $names->execute([$database]);
            $root->exec("GRANT SELECT, INSERT ON {$quoted}.* TO 'cliniq_app'@'localhost'");
            foreach ($names->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $root->exec("GRANT UPDATE, DELETE ON {$quoted}.".RestoreDatabase::identifier(self::text($table))." TO 'cliniq_app'@'localhost'");
            }

            $env = file_get_contents($envPath);
            if ($env === false || file_put_contents($envPath, self::withEnv($env, [
                'DB_DATABASE' => $database, 'DB_USERNAME' => 'cliniq_app', 'DB_PASSWORD' => $appPassword,
            ])) === false) {
                throw new RuntimeException('Could not write .env. Set DB_USERNAME=cliniq_app and run setup again after IT resets the accounts.');
            }

            $this->info('Done. CLINIQ now connects as cliniq_app, which cannot change the table structure.');
            $this->line('Keep the cliniq_migrate password with the handover documents. You will need it to apply updates.');

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            DB::purge($connection);
        }
    }

    /** @param array<string, string> $values Values must not need quoting. */
    public static function withEnv(string $env, array $values): string
    {
        foreach ($values as $key => $value) {
            $line = $key.'='.$value;
            $count = 0;
            $env = (string) preg_replace('/^#?\s*'.preg_quote($key, '/').'=.*$/m', $line, $env, 1, $count);
            if ($count === 0) {
                $env = rtrim($env, "\r\n")."\n".$line."\n";
            }
        }

        return $env;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function newPassword(string $question): string
    {
        $password = self::text($this->secret($question.' (at least 12 characters)'));
        if (strlen($password) < 12) {
            throw new RuntimeException('Use a password of at least 12 characters.');
        }
        if ($this->secret('Type it again') !== $password) {
            throw new RuntimeException('The two passwords did not match.');
        }

        return $password;
    }
}

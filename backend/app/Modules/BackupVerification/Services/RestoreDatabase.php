<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

final readonly class RestoreDatabase
{
    private function __construct(
        public PDO $admin,
        public string $host,
        public int $port,
        public string $live,
    ) {}

    /** @return array{string, int, string} */
    public static function settings(): array
    {
        $connection = DB::connection();
        $host = $connection->getConfig('host');
        $port = filter_var($connection->getConfig('port'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        $database = $connection->getDatabaseName();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            || ! in_array($host, ['localhost', '127.0.0.1', '::1'], true) || $port === false
            || $connection->getConfig('unix_socket') || $connection->getConfig('read') || $connection->getConfig('write')) {
            throw new BackupFormatException('Restore requires a local MariaDB TCP connection on the clinic PC.');
        }
        self::identifier($database);

        return [$host === 'localhost' ? '127.0.0.1' : $host, $port, $database];
    }

    public static function connect(string $host, int $port, string $live, string $username, #[\SensitiveParameter] string $password): self
    {
        try {
            return new self(new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_LOCAL_INFILE => false,
            ]), $host, $port, $live);
        } catch (PDOException) {
            throw new BackupFormatException('MariaDB did not accept the privileged login. Check the username, password and local MariaDB service.');
        }
    }

    public static function identifier(string $name): string
    {
        if (preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $name) !== 1) {
            throw new BackupFormatException('Use a database name of up to 64 letters, digits or underscores.');
        }

        return '`'.$name.'`';
    }

    public function checkNew(string $name): void
    {
        self::identifier($name);
        if (strcasecmp($name, $this->live) === 0 || strcasecmp($name, 'cliniq_dev') === 0) {
            throw new BackupFormatException('Choose a new database. The live and demo databases are reserved.');
        }
        if ($this->scalar('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE LOWER(SCHEMA_NAME) = LOWER(?)', [$name]) !== 0) {
            throw new BackupFormatException('That database already exists. Choose a new name.');
        }
    }

    public function create(string $name): void
    {
        $this->checkNew($name);
        try {
            $this->admin->exec('CREATE DATABASE '.self::identifier($name).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (PDOException) {
            throw new BackupFormatException('MariaDB could not create the new database. Check CREATE DATABASE privileges and choose an unused name.');
        }
    }

    public function drop(string $name): void
    {
        $this->admin->exec('DROP DATABASE '.self::identifier($name));
    }

    public function createImporter(string $target, string $username, #[\SensitiveParameter] string $password): void
    {
        $account = $this->account($username);
        try {
            $this->admin->exec('CREATE USER '.$account.' IDENTIFIED BY '.$this->admin->quote($password));
        } catch (PDOException) {
            throw new BackupFormatException('MariaDB could not create the temporary importer. Use an account with CREATE USER and grant privileges.');
        }
        try {
            // Underscores are wildcards in database-level GRANT patterns, even inside backticks.
            $schema = str_replace('_', '\\_', self::identifier($target));
            $this->admin->exec('GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, REFERENCES, INDEX, LOCK TABLES ON '.$schema.'.* TO '.$account);
        } catch (PDOException) {
            $this->dropImporter($username);
            throw new BackupFormatException('MariaDB could not grant the temporary importer access to the new database.');
        }
    }

    public function dropImporter(string $username): void
    {
        $this->admin->exec('DROP USER '.$this->account($username));
    }

    private function account(string $username): string
    {
        return $this->admin->quote($username).'@'.$this->admin->quote($this->host);
    }

    /** @param array<string, bool> $expected */
    public function verify(string $name, array $expected): void
    {
        $actual = $this->tables($name);
        $names = array_keys($expected);
        sort($names, SORT_STRING);
        if ($names !== $actual) {
            throw new BackupFormatException('The restored tables do not match the SQL dump.');
        }
        foreach (['migrations', 'users', 'students', 'audit_logs', 'visits'] as $table) {
            if (! array_key_exists($table, $expected)) {
                throw new BackupFormatException('The backup is missing a required CLINIQ table ('.$table.').');
            }
            if (($table === 'migrations' || $expected[$table]) && $this->count($name, $table) === 0) {
                throw new BackupFormatException('The restored '.$table.' table is empty even though rows are required.');
            }
        }
    }

    public function count(string $database, string $table): int
    {
        return $this->scalar('SELECT COUNT(*) FROM '.self::table($database, $table));
    }

    /** @return list<string> */
    public function migrations(string $database): array
    {
        return $this->column('SELECT migration FROM '.self::table($database, 'migrations'));
    }

    public function newestVisit(string $database): string
    {
        $date = $this->column('SELECT CAST(DATE(MAX(visited_at)) AS CHAR) FROM '.self::table($database, 'visits'))[0] ?? '';

        return preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) === 1 ? $date : 'No visits';
    }

    public function authenticator(string $database): ?string
    {
        return $this->column('SELECT totp_secret FROM '.self::table($database, 'users')." WHERE totp_secret IS NOT NULL AND totp_secret <> '' LIMIT 1")[0] ?? null;
    }

    /** @return list<string> */
    public function tables(string $database): array
    {
        $tables = $this->column("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'", [$database]);
        sort($tables, SORT_STRING);

        return $tables;
    }

    public function ensureMovable(string $database): void
    {
        foreach ([
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND (TABLE_TYPE <> 'BASE TABLE' OR ENGINE <> 'InnoDB')",
            'SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?',
            'SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?',
            'SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ?',
            'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA IS NOT NULL AND REFERENCED_TABLE_SCHEMA <> TABLE_SCHEMA AND (TABLE_SCHEMA = ? OR REFERENCED_TABLE_SCHEMA = ?)',
        ] as $index => $sql) {
            if ($this->scalar($sql, $index === 4 ? [$database, $database] : [$database]) !== 0) {
                throw new BackupFormatException('Live replacement requires InnoDB tables only, with no views, triggers, routines, events or cross-database foreign keys.');
            }
        }
    }

    public function ensureIdle(): void
    {
        if ($this->scalar('SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE ID <> CONNECTION_ID() AND DB = ?', [$this->live]) !== 0) {
            throw new BackupFormatException('MariaDB still has connections to the live database. Close the clinic app and retry once the connections have finished.');
        }
    }

    public function ensureAtomicSwapSupported(): void
    {
        $version = $this->column('SELECT VERSION()')[0] ?? '';
        if (preg_match('/\A(\d+\.\d+\.\d+).*MariaDB/i', $version, $match) !== 1
            || version_compare($match[1], '10.6.1', '<')) {
            throw new BackupFormatException('Live replacement requires MariaDB with atomic table rename support.');
        }
        foreach ($this->column('SHOW GRANTS') as $grant) {
            if (preg_match('/\AGRANT ([^\r\n]+) ON \*\.\* TO /i', $grant, $permissions) === 1
                && preg_match('/(?:\A|,\s*)(?:PROCESS|ALL PRIVILEGES)(?:,|\z)/i', $permissions[1]) === 1) {
                return;
            }
        }
        throw new BackupFormatException('Live replacement needs a privileged account that can see other MariaDB connections (the PROCESS privilege).');
    }

    public function swap(string $staging, string $before): void
    {
        $statement = $this->swapSql($this->live, $before, $staging, $this->live);
        $this->admin->exec('SET SESSION lock_wait_timeout = 15');
        $this->admin->exec($statement);
    }

    public function swapSql(string $old, string $oldDestination, string $new, string $newDestination): string
    {
        $moves = [];
        foreach ([[$old, $oldDestination], [$new, $newDestination]] as [$source, $destination]) {
            $tables = $this->tables($source);
            if ($tables === []) {
                throw new BackupFormatException('A database needed for the table swap is empty.');
            }
            foreach ($tables as $table) {
                $moves[] = self::table($source, $table).' TO '.self::table($destination, $table);
            }
        }

        return 'RENAME TABLE '.implode(', ', $moves);
    }

    public function rollbackSql(string $staging, string $before): string
    {
        $moves = [];
        foreach ($this->tables($staging) as $table) {
            $moves[] = self::table($this->live, $table).' TO '.self::table($staging, $table);
        }
        foreach ($this->tables($this->live) as $table) {
            $moves[] = self::table($before, $table).' TO '.self::table($this->live, $table);
        }

        return 'RENAME TABLE '.implode(', ', $moves).';';
    }

    public static function table(string $database, string $table): string
    {
        return self::identifier($database).'.'.self::identifier($table);
    }

    /** @param list<string> $bindings */
    private function scalar(string $sql, array $bindings = []): int
    {
        return (int) ($this->column($sql, $bindings)[0] ?? 0);
    }

    /**
     * @param  list<string>  $bindings
     * @return list<string>
     */
    private function column(string $sql, array $bindings = []): array
    {
        $statement = $this->admin->prepare($sql);
        $statement->execute($bindings);

        return array_values(array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }
}

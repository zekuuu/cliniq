<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class RestoreImport
{
    public const TIMEOUT = 1800;

    public function load(
        string $client,
        string $work,
        string $target,
        string $host,
        int $port,
        string $username,
        #[\SensitiveParameter] string $password,
    ): void {
        if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true) || $port < 1 || $port > 65535) {
            throw new BackupFormatException('Restore requires MariaDB on this computer.');
        }
        if (preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $target) !== 1 || strcasecmp($target, 'cliniq_dev') === 0) {
            throw new BackupFormatException('Choose a new database name using only letters, digits and underscores. The demo database is reserved.');
        }

        $options = $work.DIRECTORY_SEPARATOR.'client.cnf';
        $output = @fopen($options, 'xb');
        if ($output === false) {
            throw new BackupFormatException('The temporary database options file could not be created.');
        }
        @chmod($options, 0600);
        try {
            try {
                $contents = "[client]\nuser=".self::optionValue($username)."\npassword=".self::optionValue($password)
                    ."\nhost=".self::optionValue($host)."\nport=".$port."\n";
                if (@fwrite($output, $contents) !== strlen($contents) || ! fflush($output)) {
                    throw new BackupFormatException('The temporary database options file could not be written.');
                }
            } finally {
                fclose($output);
                sodium_memzero($contents);
            }
            $this->runClient($client, $work, $options, $target);
        } finally {
            if (! @unlink($options)) {
                throw new BackupFormatException('The temporary database options file could not be removed.');
            }
        }
    }

    private function runClient(string $client, string $work, string $options, string $target): void
    {
        $input = @fopen($work.DIRECTORY_SEPARATOR.'cliniq.sql', 'rb');
        if ($input === false) {
            throw new BackupFormatException('The verified SQL file could not be opened for import.');
        }
        $env = ['MYSQL_PWD' => false];
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = getenv('SystemRoot') ?: (getenv('windir') ?: 'C:\\Windows');
        }
        $process = new Process([
            $client, '--defaults-file='.$options, '--protocol=TCP', '--default-character-set=utf8mb4',
            '--batch', '--binary-mode', '--sandbox', '--local-infile=0', '--database='.$target,
        ], env: $env, input: $input, timeout: self::TIMEOUT);
        $diagnostics = '';
        try {
            $process->run(static function (string $type, string $chunk) use ($process, &$diagnostics): void {
                // Client text can contain imported values. Keep only enough to parse the error code.
                if ($type === Process::ERR) {
                    $diagnostics = substr($diagnostics.$chunk, -4096);
                    $process->clearErrorOutput();
                } else {
                    $process->clearOutput();
                }
            });
        } catch (ProcessTimedOutException) {
            throw new BackupFormatException('MariaDB took too long to import the backup.');
        } finally {
            fclose($input);
        }
        if (! $process->isSuccessful()) {
            $code = preg_match('/(?:^|\n)ERROR (\d{3,5}) \(([A-Z0-9]{5})\)(?: at line (\d+))?:/', $diagnostics, $match) === 1
                ? ' error '.$match[1].' ('.$match[2].')'.(isset($match[3]) ? ' at SQL line '.$match[3] : '')
                : ' exit code '.$process->getExitCode();
            throw new BackupFormatException('The database import failed. MariaDB'.$code.'.');
        }
    }

    private static function optionValue(#[\SensitiveParameter] string $value): string
    {
        return '"'.strtr($value, ['\\' => '\\\\', '"' => '\\"', "\r" => '\\r', "\n" => '\\n', "\t" => '\\t', "\x08" => '\\b']).'"';
    }
}

<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Symfony\Component\Console\Output\Output;

/** Publishes recognized progress lines. Interactive prompts and raw error output stay private. */
final class DeveloperRestoreOutput extends Output
{
    private const SAFE_MESSAGES = [
        'Holidays are up to date.',
        'Automatic sync is off: no holiday source is set.',
        'A holiday sync is already running. Try again in a minute.',
        'Holiday sync failed; the last good list stays. It tries again at the next hourly check (7:00 to 17:00).',
        'Backup failed. See the Backup page.',
        'The backup file could not be opened.',
        'The encrypted backup is unavailable. Connect one of its recorded backup drives.',
        'The backup file is truncated.',
        'This backup is not encrypted.',
        'The backup header is damaged.',
        'The confirmation did not match. The live database was not replaced.',
        'MariaDB did not accept the privileged login. Check the username, password and local MariaDB service.',
        'Choose a key file on a local removable drive.',
        'The restore confirmation did not match.',
        'Select a known encrypted backup.',
        'Choose an existing encrypted CLINIQ archive on a local fixed or removable drive.',
        'Enter the migration account username and password.',
        'The demo database cannot be migrated from the Developer Console.',
        'The pending migration list changed. Review it and confirm again.',
        'Pending migrations applied.',
        'The backup key check succeeded.',
        'The operation could not complete. Check the selected inputs and technical diagnostics.',
        'CLINIQ is in maintenance mode. Verify the live database before reopening the app.',
        'CHECK automatic Windows backup permissions check is off. Verify the handover folders manually.',
        'Verify the MariaDB data drive separately if it uses a different volume.',
        'PASS NTFS access rules for backup-work',
        'PASS NTFS access rules for restore-work',
    ];

    /** @var list<string> */
    private array $progress = [];

    private float $startedAt;

    public function __construct(private readonly DeveloperRestoreTransport $transport, private readonly string $job)
    {
        parent::__construct(decorated: false);
        $this->startedAt = microtime(true);
    }

    protected function doWrite(string $message, bool $newline): void
    {
        $line = trim($message);
        $knownStatus = preg_match('/\A(?:Verified backup from [0-9TZ:+. -]+ in [0-9.]+ seconds\. [0-9]+ tables\.|Previous database kept as [a-zA-Z0-9_]{1,64}\.|Database kept for inspection: [a-zA-Z0-9_]{1,64}|Temporary drill database removed: [a-zA-Z0-9_]{1,64}|\d{4}_\d{2}_\d{2}_[a-z0-9_]+|The backup needs these migrations:|Live database replaced\. Everyone must sign in again\.|(?:Required backup key|Backup key) fingerprint: [a-fA-F0-9: -]{8,160}|(?:PASS|CHECK|UNKNOWN) (?:protection [a-z]+ (?:Windows system|CLINIQ storage) drive \([A-Z]:\)|CLINIQ Scheduler task (?:Ready|Running|Queued|disabled|missing)|public backup key (?:installed|missing|unreadable or invalid))|Encrypted backup finished\.|No pending migrations\.)\z/', $line) === 1;
        $rollbackInstruction = preg_match('/\A(?:Keep CLINIQ in maintenance mode\. Ask IT to check that `[a-zA-Z0-9_]{1,64}` contains the previous tables before rolling back\.|In the privileged MariaDB client, confirm `[a-zA-Z0-9_]{1,64}` is empty, then run:|CREATE DATABASE IF NOT EXISTS `[a-zA-Z0-9_]{1,64}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;|Verify the previous data and run php artisan optimize:clear and php artisan up when it is safe to reopen CLINIQ\.)\z/', $line) === 1;
        $identifier = '`[a-zA-Z0-9_]{1,64}`\.`[a-zA-Z0-9_]{1,64}`';
        $move = $identifier.' TO '.$identifier;
        $rollbackSql = strlen($line) <= 25000 && preg_match('/\ARENAME TABLE '.$move.'(?:, '.$move.')*;\z/', $line) === 1;
        $summary = preg_match('/\A(?:\d+ holidays loaded\.|\d+ follow-ups closed as missed\.|users \d+, students \d+, audit_logs \d+, visits \d+|Newest visit date: (?:\d{4}-\d{2}-\d{2}|No visits))\z/', $line) === 1;
        if (! $newline || (! $knownStatus && ! $rollbackInstruction && ! $rollbackSql && ! $summary && ! in_array($line, self::SAFE_MESSAGES, true))) {
            return;
        }
        $this->progress[] = $line;
        $this->transport->write($this->job, ['state' => 'running', 'progress' => $this->progress]);
    }

    public function complete(int $code): void
    {
        $this->transport->write($this->job, ['state' => $code === 0 ? 'succeeded' : 'failed', 'exitCode' => $code, 'durationSeconds' => round(microtime(true) - $this->startedAt, 1), 'progress' => $this->progress]);
    }

    public function failure(\Throwable $error): void
    {
        $this->writeln(in_array($error->getMessage(), self::SAFE_MESSAGES, true)
            ? $error->getMessage()
            : 'The operation could not complete. Check the selected inputs and technical diagnostics.');
    }
}

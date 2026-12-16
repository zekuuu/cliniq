<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Settings\SettingsService;
use Illuminate\Support\Facades\DB;

use function Illuminate\Support\defer;

/**
 * The backup at sign-out (ADR-037, ADR-052) in its own process, so signing out never waits for it.
 * XAMPP runs PHP as mod_php, where `defer()` still holds the response until the backup ends
 * (5.45 s on the 8081 demo, Monday, November 30, 2026). If the process cannot start, the backup
 * runs after the response as before, so it is never skipped.
 */
class SignOutBackup
{
    public function __construct(private readonly BackupService $backups, private readonly SettingsService $settings) {}

    public function start(string $reference): void
    {
        if (! $this->settings->bool('sign_out_backup')) {
            return; // turned off in Settings (ADR-099)
        }
        // mod_php's PHP_BINARY is Apache itself, so it names XAMPP's php.exe (config/cliniq.php).
        $php = in_array(PHP_SAPI, ['cli', 'cli-server'], true) ? PHP_BINARY : config()->string('cliniq.php_path');
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $ticket = null;
        try {
            if (is_file($php) && ! app()->runningUnitTests()) {
                $ticket = SignOutBackupTicket::issue($reference);
            }
        } catch (\Throwable $e) {
            report($e);
        }
        // The child does not see the vhost's SetEnv, so it is told which database this request used.
        $env = ['DB_DATABASE' => DB::connection()->getDatabaseName()] + getenv();
        // Tests keep the in-request path below, so they never start real processes.
        $process = $ticket !== null ? @proc_open(
            [$php, base_path('artisan'), 'cliniq:backup', '--sign-out-job', '--no-interaction'],
            [['pipe', 'r'], ['file', $null, 'w'], ['file', $null, 'w']],
            $pipes,
            base_path(),
            $env,
        ) : false;
        if ($process !== false) {
            $wrote = @fwrite($pipes[0], $ticket."\n");
            fclose($pipes[0]);
            if ($wrote === strlen($ticket) + 1) {
                return; // not proc_close(): that would wait for the backup to finish
            }
        }
        defer(function () use ($ticket, $reference): void {
            try {
                if ($ticket === null || SignOutBackupTicket::claim($ticket) === $reference) {
                    $this->backups->run(null, 'system', reason: 'Sign-out backup, logout reference '.$reference);
                }
            } catch (BusinessRuleViolation) {
                // No enabled location yet: nothing to back up to, and the Dashboard already says so.
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}

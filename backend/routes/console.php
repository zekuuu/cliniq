<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\SignOutBackupTicket;
use App\Modules\BackupVerification\Services\WindowsOperator;
use App\Modules\Dashboard\Services\CalendarService;
use App\Modules\UserManagement\Services\UserService;
use App\Shared\FollowUps\FollowUpService;
use App\Shared\Http\ApiError;
use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Support\Row;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Validation\ValidationException;

// ADR-051, contract Q7: a pending follow-up past the auto-close limit is written Missed once a day.
Artisan::command('cliniq:close-missed-follow-ups', function (FollowUpService $followUps): void {
    $this->info($followUps->closeMissed().' follow-ups closed as missed.');
})->purpose('Write Missed on pending follow-ups past the auto-close limit');

Schedule::command('cliniq:close-missed-follow-ups')->dailyAt('00:15');

// ADR-020 (Zean, November 13, 2026): once a month when online; a failed try (no internet) runs again at the
// next hourly check (ADR-102). Settings has a "Sync holidays now" button for the same sync (ADR-102).
Artisan::command('cliniq:sync-holidays {--force : Fetch even if the last good sync is recent} {--file= : Import a local holidays-ph.json instead}', function (CalendarService $calendar): void {
    $file = Row::text($this->option('file'));
    $result = $calendar->sync((bool) $this->option('force'), $file !== '' ? $file : null);
    $this->info($result['message']);
})->purpose('Sync the nationwide Philippine holidays when the last good sync is 30 or more days old');

// The first Admin (ADR-079): a generated one-time password, shown once here, never logged; it must be changed at first sign-in.
Artisan::command('cliniq:create-admin {username} {--name=Administrator}', function (UserService $users): int {
    try {
        $password = $users->createFirstAdmin(Row::text($this->option('name')) ?: 'Administrator', Row::text($this->argument('username')));
    } catch (ValidationException|BusinessRuleViolation $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Admin account created. One-time password (shown once, change it at first sign-in):');
    $this->line($password);

    return 0;
})->purpose('Create an Admin/Principal account with a one-time password');

// Break-glass (Environment-Setup.md): asks at the console, never takes the password as an argument.
Artisan::command('cliniq:reset-admin-password', function (UserService $users): int {
    $username = Row::text($this->ask('Administrator username'));
    $password = Row::text($this->secret('Temporary password (at least 8 characters)'));
    try {
        $users->breakGlass($username, $password);
    } catch (ValidationException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Done. The Administrator must choose a new password at the next sign-in. Record this use on paper with the Principal.');

    return 0;
})->purpose('Offline break-glass: reset the Administrator password');

// The nightly backup (ADR-037) to every enabled location. The scheduler runs it with --if-due every
// minute: it backs up once after 16:00, or within a minute of the PC starting if 16:00 was missed
// (ADR-098). Sign-out sends a single-use ticket through the worker's standard input.
Artisan::command('cliniq:backup {--sign-out-job : Read a sign-out ticket from standard input} {--if-due : Only when no backup has run since the last nightly time} {--allow-unencrypted : Local development and tests only, when no key is installed}', function (BackupService $backups, BackupSchedule $schedule): int {
    $allowUnencrypted = (bool) $this->option('allow-unencrypted');
    if ($allowUnencrypted && ! app()->environment('local', 'testing')) {
        $this->error('The unencrypted backup override is only available in local development and tests.');

        return 1;
    }
    $job = (bool) $this->option('sign-out-job');
    if ($job && ($allowUnencrypted || $this->option('if-due'))) {
        $this->error('The sign-out backup requires its own mode.');

        return 1;
    }
    if ($this->option('if-due')) {
        $schedule->tick();
        if (! $schedule->isDue()) {
            return 0;
        }
    }
    $reason = null;
    if ($job) {
        $reference = stream_isatty(STDIN) ? null : SignOutBackupTicket::claim(rtrim((string) fgets(STDIN, 67), "\r\n"));
        if ($reference === null) {
            $this->error('The sign-out backup ticket is invalid, expired, or already used.');

            return 1;
        }
        $reason = 'Sign-out backup, logout reference '.$reference;
    } elseif (! $this->option('if-due')) {
        $reason = 'Manual backup by '.WindowsOperator::identity();
    }
    try {
        $status = $backups->run(null, 'system', $allowUnencrypted, $reason);
    } catch (BusinessRuleViolation|ApiError $e) {
        if ($e instanceof BusinessRuleViolation && $e->rule === 'backup_running' && $this->option('if-due')) {
            return 0; // another backup is running; the scheduled check skips quietly (ADR-102 follow-up)
        }
        $this->error($e->getMessage());

        return 1;
    }
    $latest = is_array($status['latest']) ? $status['latest'] : [];
    if (($latest['status'] ?? '') !== 'ok') {
        $this->error('Backup failed. See the Backup page.');

        return 1;
    }
    $this->info(($latest['encrypted'] ?? false) ? 'Encrypted backup finished.' : 'Unencrypted development backup finished.');

    return 0;
})->purpose('Back up the database to every enabled backup location');

Artisan::command('cliniq:backup-key-generate', function (BackupKeys $keys): int {
    try {
        $locations = [];
        // An unconfigured offline installation has no clinic database and can generate keys independently.
        if (config('app.key')) {
            try {
                $locations = array_values(DB::table('backup_locations')->pluck('path')->map(Row::text(...))->all());
            } catch (Throwable) {
                throw new BackupFormatException('The configured backup locations could not be checked. Finish the clinic database setup and try again.');
            }
        }
        $private = Row::text($this->ask('New private key file on offline storage'));
        $public = Row::text($this->ask('New public key file'));
        $fingerprint = $keys->generate($private, $public, $locations);
    } catch (BackupFormatException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Key fingerprint: '.$fingerprint);
    $this->line('Keep the private key offline and test a restore before relying on the backups.');

    return 0;
})->purpose('Generate an offline backup key pair');

Artisan::command('cliniq:backup-key-setup', function (BackupKeys $keys): int {
    try {
        BackupArchive::requireSodium();
        try {
            $locations = array_values(DB::table('backup_locations')->pluck('path')->map(Row::text(...))->all());
        } catch (Throwable) {
            throw new BackupFormatException('The configured backup locations could not be checked. Finish the clinic database setup and try again.');
        }
        $private = Row::text($this->ask('New private key file on the dedicated USB drive'));
        $lock = Cache::lock(BackupService::RUN_LOCK, 3600);
        if (! $lock->get()) {
            throw new BackupFormatException(BackupService::RUNNING_MESSAGE);
        }
        try {
            $fingerprint = $keys->setup($private, $locations);
        } finally {
            $lock->release();
        }
    } catch (BackupFormatException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Backup key ready. Fingerprint: '.$fingerprint);
    $this->line('Keep the USB drive offline after checking the first encrypted backup.');

    return 0;
})->purpose('Create the offline private key and install the public key in one guided step');

Artisan::command('cliniq:backup-key-install {public-key-file} {--replace : Rotate an existing public key}', function (BackupKeys $keys): int {
    try {
        $public = BackupKeys::readPublic(Row::text($this->argument('public-key-file')));
        $replace = (bool) $this->option('replace');
        $lock = Cache::lock(BackupService::RUN_LOCK, 3600);
        if (! $lock->get()) {
            throw new BackupFormatException(BackupService::RUNNING_MESSAGE);
        }
        try {
            if ($replace && file_exists($keys->installedPath())) {
                $phrase = 'REPLACE BACKUP KEY';
                if ($this->ask('Type '.$phrase.' to install key '.BackupArchive::fingerprint($public)) !== $phrase) {
                    throw new BackupFormatException('Key replacement cancelled.');
                }
            }
            $fingerprint = $keys->install($public, $replace);
        } finally {
            $lock->release();
        }
    } catch (BackupFormatException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Installed backup key fingerprint: '.$fingerprint);

    return 0;
})->purpose('Install the backup public key on the clinic PC');

Artisan::command('cliniq:backup-key-check {--private-key= : Path to the offline private key}', function (BackupService $backups): int {
    try {
        BackupArchive::requireSodium();
        $fingerprint = $backups->checkNewestKey(Row::text($this->option('private-key')));
    } catch (BackupFormatException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('The private key matches the newest backup. Fingerprint: '.$fingerprint);

    return 0;
})->purpose('Check the custody key against the newest encrypted backup without restoring data');

// A 10-minute overlap lock, so a power-off does not block backups for 24 hours; BackupService's own
// 60-minute lock keeps a long backup from starting twice (Zean, December 1, 2026; ADR-102 follow-up).
Schedule::command('cliniq:backup --if-due')->everyMinute()->withoutOverlapping(10);

// On the hour from 7:00 to 17:00, school time (Zean, December 1, 2026), while the clinic PC is on, so a day
// the PC was off at the usual time still syncs. A cron range: between() would skip its own end hour (ADR-102).
// The 10-minute overlap lock: a power-off leaves it for 10 minutes, not 24 hours (ADR-102).
Schedule::command('cliniq:sync-holidays')->cron('0 7-17 * * *')->withoutOverlapping(10);

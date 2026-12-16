<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\UserManagement\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

uses(RefreshDatabase::class);

// ADR-098: the nightly backup is checked every minute and caught up after a missed 16:00.
beforeEach(function () {
    prepareBackupKey();
    Process::fake(function (PendingProcess $process) {
        $file = substr((string) collect((array) $process->command)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        file_put_contents($file, "-- dump\n");

        return Process::result('', '', 0);
    });
    $this->travelTo('2026-11-10 09:00:00');
    $this->staff = User::factory()->create(['name' => 'Nurse Joy', 'username' => 'nurse']);
    signIn($this->staff);
});

/** Hours pass in these tests, longer than the idle sign-out (ADR-078): sign in again. */
function travelAndSignIn(string $at): void
{
    test()->travelTo($at);
    app('auth')->forgetGuards();
    signIn(test()->staff);
}

function scheduleLocation(string $label): string
{
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-test-'.bin2hex(random_bytes(4));
    mkdir($dir);
    test()->postJson('/api/backups/locations', ['label' => $label, 'path' => $dir])->assertCreated();

    return $dir;
}

it('backs up once after the nightly time, and catches up a missed night within a minute of starting', function () {
    scheduleLocation('Internal drive');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0); // 09:00, nothing since yesterday 16:00: catch up
    expect(DB::table('backup_logs')->count())->toBe(1);

    $this->travelTo('2026-11-10 15:59:00');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    expect(DB::table('backup_logs')->count())->toBe(1); // not yet 16:00

    $this->travelTo('2026-11-10 16:00:00');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    $this->travelTo('2026-11-10 16:01:00');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    expect(DB::table('backup_logs')->count())->toBe(2); // once, not every minute

    // The PC was off at 16:00 on the 11th and starts again on the 12th at 07:00.
    $this->travelTo('2026-11-12 07:00:00');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    expect(DB::table('backup_logs')->count())->toBe(3);
});

it('reports the next nightly backup and whether the scheduler is running', function () {
    travelAndSignIn('2026-11-10 15:00:00');
    $this->getJson('/api/backups/status')
        ->assertJsonPath('data.schedule.nextAt', '2026-11-10T16:00:00+08:00')
        ->assertJsonPath('data.schedule.missed', true)
        ->assertJsonPath('data.schedule.schedulerRunning', false)
        ->assertJsonPath('data.schedule.schedulerLastSeenAt', null);

    scheduleLocation('Internal drive');
    travelAndSignIn('2026-11-10 17:00:00');
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    $this->getJson('/api/backups/status?summary=1')
        ->assertJsonPath('data.schedule.nextAt', '2026-11-11T16:00:00+08:00')
        ->assertJsonPath('data.schedule.missed', false)
        ->assertJsonPath('data.schedule.schedulerRunning', true);

    travelAndSignIn('2026-11-11 17:01:00'); // no check for more than a day
    $this->getJson('/api/backups/status?summary=1')->assertJsonPath('data.schedule.schedulerRunning', false);
});

it('names a location that has had no successful backup for the stale limit while another one is fine', function () {
    scheduleLocation('Internal drive');
    $external = scheduleLocation('External drive');
    $this->postJson('/api/backups/run')->assertOk();
    File::deleteDirectory($external); // unplugged

    travelAndSignIn('2026-11-12 10:00:00'); // 49 hours later
    $this->postJson('/api/backups/run')->assertOk();

    $locations = collect($this->getJson('/api/backups/locations')->json('data.locations'))->keyBy('label');
    expect($locations['Internal drive']['lagging'])->toBeFalse()
        ->and($locations['External drive']['lagging'])->toBeTrue()
        ->and($locations['External drive']['lastSuccessAt'])->toBe('2026-11-10T09:00:00+08:00');
    $this->getJson('/api/dashboard/summary?preset=today')
        ->assertJsonPath('data.backupAlert', null)
        ->assertJsonPath('data.laggingBackupLocations', [['label' => 'External drive', 'lastSuccessAt' => '2026-11-10T09:00:00+08:00']])
        ->assertJsonPath('data.backupSchedule.nextAt', '2026-11-12T16:00:00+08:00');
});

it('lets both roles set the backup time and the sign-out backup, validated and audit-logged (ADR-099)', function () {
    $this->getJson('/api/settings/backup')->assertOk()->assertJsonPath('data', ['time' => '16:00', 'signOutBackup' => true]);
    $this->putJson('/api/settings/backup', ['time' => '25:00', 'signOutBackup' => true])->assertUnprocessable()
        ->assertJsonPath('message', 'Enter a time such as 16:00.');

    $admin = User::factory()->admin()->create(['username' => 'principal']);
    app('auth')->forgetGuards();
    signIn($admin);
    $this->putJson('/api/settings/backup', ['time' => '12:30', 'signOutBackup' => false])->assertOk()
        ->assertJsonPath('data', ['time' => '12:30', 'signOutBackup' => false]);
    expect(DB::table('audit_logs')->where('target_label', 'settings/backup')->value('summary'))->toBe('Updated backup time and sign-out backup');
    $this->getJson('/api/backups/status?summary=1')->assertJsonPath('data.schedule.nextAt', '2026-11-10T12:30:00+08:00');
});

it('does not back up at sign-out when that is turned off (ADR-099)', function () {
    scheduleLocation('Internal drive');
    $this->putJson('/api/settings/backup', ['time' => '16:00', 'signOutBackup' => false])->assertOk();
    $this->withoutDefer();
    $this->postJson('/api/auth/logout')->assertNoContent();
    expect(DB::table('backup_logs')->count())->toBe(0);
});

// ADR-102 follow-up (Zean, December 1, 2026): a 10-minute overlap lock on the schedule, and the backup's own 60-minute lock.
it('gives the backup schedule a 10-minute overlap lock', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'cliniq:backup --if-due'));
    expect($event->withoutOverlapping)->toBeTrue()->and($event->expiresAt)->toBe(10);
});

it('starts no second backup while one is running: the check skips quietly and Back up now answers 409', function () {
    scheduleLocation('Internal drive');
    $lock = Cache::lock(BackupService::RUN_LOCK, 3600);
    expect($lock->get())->toBeTrue();
    $this->artisan('cliniq:backup --if-due')->assertExitCode(0);
    $this->postJson('/api/backups/run')->assertStatus(409)->assertJsonPath('rule', 'backup_running')
        ->assertJsonPath('message', 'A backup is already running. Try again in a few minutes.');
    expect(DB::table('backup_logs')->count())->toBe(0);
    $lock->release();
    $this->postJson('/api/backups/run')->assertOk();
    expect(DB::table('backup_logs')->count())->toBe(1);
});

it('releases the backup lock after a failed backup', function () {
    scheduleLocation('Internal drive');
    Process::fake(fn () => Process::result('', 'mysqldump: access denied', 2));
    $this->postJson('/api/backups/run')->assertOk()->assertJsonPath('data.latest.status', 'failed');
    expect(Cache::lock(BackupService::RUN_LOCK, 1)->get())->toBeTrue();
});

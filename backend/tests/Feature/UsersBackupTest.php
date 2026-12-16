<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\SignOutBackup;
use App\Modules\BackupVerification\Services\SignOutBackupTicket;
use App\Modules\UserManagement\Models\User;
use App\Shared\AuditLog\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-10 09:00:00');
    $this->admin = User::factory()->admin()->create(['name' => 'Principal Oak', 'username' => 'principal']);
    $this->staff = User::factory()->create(['name' => 'Nurse Joy', 'username' => 'nurse']);
});

/** A temporary folder standing in for a drive. */
function tempLocation(): string
{
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-test-'.bin2hex(random_bytes(4));
    mkdir($dir);

    return $dir;
}

it('lets the Admin add an account that must change its password, refusing a taken username', function () {
    signIn($this->admin);
    $id = $this->postJson('/api/users', ['name' => 'Nurse Two', 'username' => 'nurse2', 'role' => 'staff', 'temporaryPassword' => 'temp-pass-1'])->assertCreated()
        ->assertJsonMissingPath('data.password_hash')->json('data.id');
    expect((bool) DB::table('users')->where('id', $id)->value('must_change_password'))->toBeTrue();

    $this->postJson('/api/users', ['name' => 'Copy', 'username' => 'NURSE2', 'role' => 'staff', 'temporaryPassword' => 'temp-pass-1'])->assertConflict()->assertJsonPath('rule', 'duplicate_username');
    $this->postJson('/api/users', ['name' => 'Short', 'username' => 'short', 'role' => 'staff', 'temporaryPassword' => 'short'])->assertUnprocessable()->assertJsonPath('message', 'Password must be at least 8 characters.');
    $this->putJson("/api/users/{$id}", ['name' => 'Nurse Two Renamed', 'username' => 'nurse2', 'role' => 'staff'])->assertOk();
    expect(DB::table('audit_logs')->where('target_type', 'user')->orderBy('id')->pluck('summary')->all())->toBe([null, 'Updated name']);
});

it('never disables or demotes the last active Admin, and audits enable and disable', function () {
    signIn($this->admin);
    $this->putJson("/api/users/{$this->admin->id}/active", ['active' => false])->assertConflict()->assertJsonPath('rule', 'last_admin');
    $this->putJson("/api/users/{$this->admin->id}", ['name' => 'Principal Oak', 'username' => 'principal', 'role' => 'staff'])->assertConflict()->assertJsonPath('rule', 'last_admin');

    $this->putJson("/api/users/{$this->staff->id}/active", ['active' => false])->assertOk()->assertJsonPath('data.deactivatedAt', '2026-11-10T09:00:00+08:00');
    $this->putJson("/api/users/{$this->staff->id}/active", ['active' => false])->assertOk();
    expect(DB::table('audit_logs')->where('summary', 'Disabled account')->count())->toBe(1);
});

it('resets a password to a temporary one, clearing the history and the lock', function () {
    DB::table('password_histories')->insert(['user_id' => $this->staff->id, 'password_hash' => 'x']);
    DB::table('users')->where('id', $this->staff->id)->update(['failed_login_count' => 3, 'locked_until' => '2026-11-10 09:05:00']);
    signIn($this->admin);

    $this->postJson("/api/users/{$this->staff->id}/reset-password", ['temporaryPassword' => 'new-temp-1'])->assertNoContent();
    expect(DB::table('password_histories')->count())->toBe(0)->and(DB::table('users')->where('id', $this->staff->id)->value('locked_until'))->toBeNull()
        ->and(DB::table('audit_logs')->value('summary'))->toBe('Reset password');
});

it('shows Staff names only, and refuses them every account write', function () {
    signIn($this->staff);
    expect($this->getJson('/api/users')->assertOk()->json('data.0'))->toBe(['id' => (string) $this->staff->id, 'name' => 'Nurse Joy', 'role' => 'staff']);
    $this->getJson('/api/users/principal-name')->assertExactJson(['data' => 'Principal Oak']);
    $this->postJson('/api/users', ['name' => 'X', 'username' => 'xxx', 'role' => 'staff', 'temporaryPassword' => 'temp-pass-1'])->assertForbidden()
        ->assertJsonPath('message', 'Only the Admin/Principal can manage accounts.');
});

it('creates the first Admin from the console with a one-time password, and the break-glass resets it', function () {
    $this->artisan('cliniq:create-admin', ['username' => 'head', '--name' => 'Head Admin'])->expectsOutputToContain('One-time password')->assertSuccessful();
    $head = User::query()->where('username', 'head')->firstOrFail();
    expect($head->role)->toBe('admin')->and($head->must_change_password)->toBeTrue()
        ->and(DB::table('audit_logs')->pluck('summary')->implode(' '))->toBe('Created from the console');

    $this->artisan('cliniq:reset-admin-password')->expectsQuestion('Administrator username', 'HEAD')
        ->expectsQuestion('Temporary password (at least 8 characters)', 'break-glass-1')->assertSuccessful();
    expect(password_verify('break-glass-1', (string) DB::table('users')->where('username', 'head')->value('password_hash')))->toBeTrue()
        ->and(DB::table('audit_logs')->orderByDesc('id')->value('summary'))->toBe('Reset password with the break-glass command');
});

it('runs a backup to every enabled location without putting the password on the command line', function () {
    expect(class_exists(ZipArchive::class))->toBeTrue();
    $private = prepareBackupKey();
    $work = null;
    Process::fake(function (PendingProcess $process) use (&$work) {
        $args = (array) $process->command;
        $file = substr((string) collect($args)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        $work = dirname($file);
        file_put_contents($file, "-- dump\n");

        return Process::result('', '', 0);
    });
    $good = tempLocation();
    signIn($this->admin);
    $this->postJson('/api/backups/run')->assertConflict()->assertJsonPath('rule', 'no_backup_location');
    $this->app['auth']->forgetGuards();
    signIn($this->staff); // Staff manage the locations (ADR-101)
    $this->postJson('/api/backups/locations', ['label' => '', 'path' => ''])->assertUnprocessable();
    $this->postJson('/api/backups/locations', ['label' => 'USB drive', 'path' => $good])->assertCreated()->assertJsonPath('data.status', 'found');
    $this->postJson('/api/backups/locations', ['label' => 'Gone drive', 'path' => $good.DIRECTORY_SEPARATOR.'missing'])->assertUnprocessable()
        ->assertJsonPath('errors.path.0', 'This folder was not found. Plug in the drive or choose another folder.');
    $this->postJson('/api/backups/locations', ['label' => 'Same drive', 'path' => strtoupper($good).DIRECTORY_SEPARATOR])->assertUnprocessable()
        ->assertJsonPath('errors.path.0', 'This folder is already a backup location. Enable it in the list instead.');
    // A location that disappears after it was added still gets a failed result on the next run.
    $gone = tempLocation();
    $this->postJson('/api/backups/locations', ['label' => 'Gone drive', 'path' => $gone])->assertCreated();
    rmdir($gone);

    $this->app['auth']->forgetGuards();
    signIn($this->admin); // the Admin still runs and verifies (ADR-037)
    $status = $this->postJson('/api/backups/run')->assertOk()->json('data');
    expect($status['latest']['status'])->toBe('ok')->and($status['latest']['locationNames'])->toBe(['USB drive', 'Gone drive'])->and($status['needsVerification'])->toBeTrue()
        ->and($status['latest']['encrypted'])->toBeTrue()
        ->and($status['backupKeyInstalled'])->toBeTrue()
        ->and(is_file($good.'/.cliniq/cliniq.json'))->toBeTrue()
        ->and(DB::table('backup_location_results')->orderBy('id')->pluck('status')->all())->toBe(['ok', 'failed'])
        ->and(DB::table('audit_logs')->where('target_type', 'backup')->value('summary'))->toBe('Backup started from the Backup page (2 locations)');
    Process::assertRan(function (PendingProcess $process) {
        $line = implode(' ', (array) $process->command);

        return str_contains($line, '--defaults-extra-file=') && ! str_contains($line, '--password') && ! str_contains($line, '-p');
    });
    expect($work)->toBeString()->and(is_dir((string) $work))->toBeFalse();

    $this->postJson('/api/backups/verify-latest')->assertOk()->assertJsonPath('data.verifiedByName', 'Principal Oak')->assertJsonPath('data.needsVerification', false);

    $encrypted = $good.'/.cliniq/backups/2026/11/cliniq-2026-11-10_at_09-00.zip.enc';
    $plain = dirname($private).'/verified.zip';
    expect(is_file($encrypted))->toBeTrue()
        ->and(DB::table('backup_logs')->value('sha256'))->toBe(hash_file('sha256', $encrypted))
        ->and((int) DB::table('backup_logs')->value('file_size_bytes'))->toBe(filesize($encrypted));
    $this->artisan('cliniq:backup-key-check', ['--private-key' => $private])->expectsOutputToContain('The private key matches')->assertSuccessful();
    BackupArchive::decrypt($encrypted, $plain, BackupKeys::readPrivate($private));
    $zip = new ZipArchive;
    expect($zip->open($plain))->toBeTrue();
    try {
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        expect($manifest['database']['sha256'])->toBe(hash('sha256', (string) $zip->getFromName('cliniq.sql')));
    } finally {
        $zip->close();
    }
    $oldFolder = $good.'/.cliniq/backups/2025/01';
    mkdir($oldFolder, 0700, true);
    $legacy = $oldFolder.'/cliniq-2025-01-01_at_09-00.zip';
    $oldEncrypted = $legacy.'.enc';
    $unrelated = $oldFolder.'/cliniq-notes.zip';
    foreach ([$legacy, $oldEncrypted, $unrelated] as $old) {
        file_put_contents($old, 'fixture');
    }
    $this->postJson('/api/backups/run')->assertOk()->assertJsonPath('data.latest.encrypted', true);
    expect(is_file($good.'/.cliniq/backups/2026/11/cliniq-2026-11-10_at_09-00-2.zip.enc'))->toBeTrue()
        ->and(is_file($legacy))->toBeFalse()
        ->and(is_file($oldEncrypted))->toBeFalse()
        ->and(is_file($unrelated))->toBeTrue();
});

it('records a failed dump, refuses to verify it, and keeps the last enabled location on', function () {
    prepareBackupKey();
    $work = null;
    Process::fake(function (PendingProcess $process) use (&$work) {
        $file = substr((string) collect((array) $process->command)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        $work = dirname($file);
        file_put_contents($file, '-- incomplete dump');

        return Process::result('', 'Private child-process diagnostics', 2);
    });
    $loc = tempLocation();
    signIn($this->staff);
    $id = $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => $loc])->json('data.id');

    $this->postJson('/api/backups/run')->assertOk()->assertJsonPath('data.latest.status', 'failed');
    expect(DB::table('backup_logs')->value('error_message'))->toBe('The database dump failed (exit 2).')
        ->and($work)->toBeString()->and(is_dir((string) $work))->toBeFalse();
    $this->postJson('/api/backups/verify-latest')->assertConflict()->assertJsonPath('rule', 'backup_failed');
    $this->putJson("/api/backups/locations/{$id}/enabled", ['enabled' => false])->assertUnprocessable()
        ->assertJsonPath('message', 'Enable another backup location before disabling the last one.');
    $this->getJson('/api/backups/folders?path='.urlencode($loc))->assertOk()->assertJsonStructure(['data' => ['drives', 'folders']]);
});

it('removes the backup work folder when recording the backup fails', function () {
    prepareBackupKey();
    $loc = tempLocation();
    signIn($this->staff);
    $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => $loc])->assertCreated();
    rmdir($loc);

    $work = null;
    Process::fake(function (PendingProcess $process) use (&$work) {
        $file = substr((string) collect((array) $process->command)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        $work = dirname($file);
        file_put_contents($file, '-- dump');

        return Process::result('', '', 0);
    });
    $this->mock(AuditLogger::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Could not record the backup.'));

    $this->postJson('/api/backups/run')->assertInternalServerError();
    expect($work)->toBeString()->and(is_dir((string) $work))->toBeFalse()
        ->and(DB::table('backup_logs')->count())->toBe(0);
});

it('lets only Staff add and enable backup locations; the Admin reads the list', function () {
    $loc = tempLocation();
    signIn($this->staff);
    $id = $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => $loc])->assertCreated()->json('data.id');
    $this->putJson("/api/backups/locations/{$id}/enabled", ['enabled' => true])->assertOk();

    $this->app['auth']->forgetGuards();
    signIn($this->admin);
    $this->postJson('/api/backups/locations', ['label' => 'Other', 'path' => tempLocation()])->assertForbidden()
        ->assertJsonPath('code', 'forbidden')->assertJsonPath('message', "You don't have access to this.");
    $this->putJson("/api/backups/locations/{$id}/enabled", ['enabled' => false])->assertForbidden();
    $this->getJson('/api/backups/locations')->assertOk()->assertJsonCount(1, 'data');
    expect(DB::table('backup_locations')->count())->toBe(1)->and(DB::table('backup_locations')->value('enabled'))->toBe(1);

    $this->flushSession();
    $this->app['auth']->forgetGuards();
    $this->postJson('/api/backups/locations', ['label' => 'Other', 'path' => $loc])->assertUnauthorized();
    $this->putJson("/api/backups/locations/{$id}/enabled", ['enabled' => false])->assertUnauthorized();
});

it('takes issue reports from both roles and serves the reference lists', function () {
    signIn($this->staff);
    $this->postJson('/api/issue-reports', ['description' => ' ', 'route' => '/x', 'pageName' => 'X'])->assertUnprocessable()->assertJsonPath('message', 'Issue description is required.');
    $this->postJson('/api/issue-reports', ['description' => 'The save button is grey', 'route' => '/visits/new', 'pageName' => 'New Visit'])->assertCreated()->assertJsonPath('data.role', 'staff');
    $this->getJson('/api/issue-reports')->assertJsonCount(1, 'data');

    $type = DB::table('complaint_types')->insertGetId(['label' => 'Nosebleed', 'sort_order' => -1]);
    DB::table('triage_steps')->insert(['complaint_type_id' => $type, 'step_text' => 'Lean forward', 'sort_order' => 0]);
    $this->getJson('/api/reference/visit-complaint-types')->assertJsonPath('data.0', ['id' => (string) $type, 'label' => 'Nosebleed', 'triageSteps' => ['Lean forward']])
        ->assertJsonPath('data.1.label', 'Headache')->assertJsonPath('data.1.triageSteps', ['Check temperature', 'Ask about hydration and meals', 'Allow supervised rest']);
    $this->getJson('/api/reference/incident-complaint-types')->assertExactJson(['data' => ['Fainting', 'Fall injury', 'Asthma attack', 'Severe allergic reaction', 'Head bump during PE']]);
    $this->getJson('/api/reference/grade-levels')->assertJsonPath('data.0', 'Kinder');
    $this->getJson('/api/reference/large-write-off-percent')->assertExactJson(['data' => 25]);
    $this->getJson('/api/reference/vitals-ranges')->assertJsonPath('data.feverFromC', 37)->assertJsonPath('data.usual.temperatureMinC', 36);
    $this->getJson('/api/reference/personnel-types')->assertJsonPath('data.0', 'Teacher');
});

it('starts the sign-out backup in its own process, so signing out does not wait for it', function () {
    $reference = null;
    $this->mock(SignOutBackup::class)->shouldReceive('start')->once()->withArgs(function (string $value) use (&$reference): bool {
        $reference = $value;

        return true;
    });
    signIn($this->staff);
    $this->postJson('/api/auth/logout')->assertNoContent();
    expect(DB::table('audit_logs')->where('action_type', 'logout')->where('actor_user_id', $this->staff->id)->value('summary'))
        ->toBe('Logout reference '.$reference);
    $ticket = SignOutBackupTicket::issue((string) $reference);
    expect($ticket)->toBeString()
        ->and(SignOutBackupTicket::claim((string) $ticket))->toBe($reference)
        ->and(SignOutBackupTicket::claim((string) $ticket))->toBeNull();
    $expired = SignOutBackupTicket::issue((string) $reference);
    $this->travel(6)->minutes();
    expect(SignOutBackupTicket::claim((string) $expired))->toBeNull()
        ->and(SignOutBackupTicket::claim('untrusted'))->toBeNull();
});

it('links the sign-out fallback backup to the authenticated logout as a system operation', function () {
    prepareBackupKey();
    Process::fake(function (PendingProcess $process) {
        $file = substr((string) collect((array) $process->command)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        file_put_contents($file, '-- dump
');

        return Process::result('', '', 0);
    });
    signIn($this->staff);
    $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => tempLocation()])->assertCreated();
    $this->postJson('/api/auth/logout')->assertNoContent();
    $logout = DB::table('audit_logs')->where('action_type', 'logout')->value('summary');
    $backupAudit = DB::table('audit_logs')->where('target_type', 'backup')->where('action_type', 'create')->latest('id')->first();
    expect(DB::table('backup_logs')->latest('id')->value('status'))->toBe('ok')
        ->and((int) DB::table('backup_logs')->latest('id')->value('encrypted'))->toBe(1)
        ->and($backupAudit->actor_user_id)->toBeNull()
        ->and($backupAudit->summary)->toBe('Sign-out backup, '.lcfirst($logout).' (1 location)');
});

it('fails closed without a public key and restricts the unencrypted command override', function () {
    prepareBackupKey();
    unlink(app(BackupKeys::class)->installedPath());
    $loc = tempLocation();
    signIn($this->staff);
    $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => $loc])->assertCreated();
    Process::fake();
    $this->postJson('/api/backups/run')->assertConflict()
        ->assertJsonPath('rule', 'backup_key_missing')->assertJsonPath('message', 'Add the backup key first.');
    Process::assertNothingRan();
    expect(DB::table('backup_logs')->value('status'))->toBe('failed')
        ->and(DB::table('backup_logs')->value('error_message'))->toBe('Add the backup key first.')
        ->and(is_dir($loc.'/.cliniq'))->toBeFalse()
        ->and(is_dir(storage_path('app/backup-work')))->toBeFalse();
    $this->getJson('/api/backups/status')->assertJsonPath('data.backupKeyInstalled', false);

    app()->instance('env', 'production');
    $this->artisan('cliniq:backup', ['--allow-unencrypted' => true])->assertExitCode(1);
    Process::assertNothingRan();
    app()->instance('env', 'testing');
    Process::fake(function (PendingProcess $process) {
        if (in_array('/user', (array) $process->command, true)) {
            return Process::result('"CLINIC\operator","S-1-5-21-1-2-3-1001"');
        }
        $file = substr((string) collect((array) $process->command)->first(fn ($a) => str_starts_with((string) $a, '--result-file=')), strlen('--result-file='));
        file_put_contents($file, '-- development test dump');

        return Process::result();
    });
    $this->artisan('cliniq:backup', ['--allow-unencrypted' => true])->assertExitCode(0);
    expect((int) DB::table('backup_logs')->latest('id')->value('encrypted'))->toBe(0)
        ->and(is_file($loc.'/.cliniq/backups/2026/11/cliniq-2026-11-10_at_09-00.zip'))->toBeTrue();
});

it('refuses to dump when Windows backup permissions enforcement is enabled without approved accounts', function () {
    prepareBackupKey();
    config()->set('cliniq.enforce_windows_backup_permissions', true);
    config()->set('cliniq.windows_backup_trusted_sids', '');
    signIn($this->staff);
    $this->postJson('/api/backups/locations', ['label' => 'USB', 'path' => tempLocation()])->assertCreated();
    Process::fake();

    $this->postJson('/api/backups/run')->assertConflict()->assertJsonPath('rule', 'backup_permissions_unverified');

    Process::assertNothingRan();
    expect(is_dir(storage_path('app/backup-work')))->toBeFalse()
        ->and(DB::table('backup_logs')->value('status'))->toBe('failed');
});

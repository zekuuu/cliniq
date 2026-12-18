<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperAudit;
use App\DeveloperConsole\DeveloperAuthenticationController;
use App\DeveloperConsole\DeveloperDeploymentSettings;
use App\DeveloperConsole\DeveloperIdentity;
use App\DeveloperConsole\DeveloperInstallation;
use App\DeveloperConsole\DeveloperMaintenanceOperations;
use App\DeveloperConsole\DeveloperRestoreOutput;
use App\DeveloperConsole\DeveloperRestoreTransport;
use App\DeveloperConsole\DeveloperSessionStore;
use App\Modules\UserManagement\Models\User;
use App\Modules\UserManagement\Services\Totp;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $path = sys_get_temp_dir().'/cliniq-dev-accounts-'.bin2hex(random_bytes(12));
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($path));
    app()->useStoragePath($path);
    config(['cache.stores.file.path' => $path.'/cache', 'cache.stores.file.lock_path' => $path.'/cache']);
    $installation = app(DeveloperInstallation::class);
    foreach ([$installation->runtimeDirectory(), dirname($installation->identityPath()), dirname($installation->machineKeyPath()), dirname($installation->activityPath())] as $directory) {
        File::ensureDirectoryExists($directory, 0700);
    }
    $key = random_bytes(32);
    $identity = DeveloperIdentity::provision(base64_encode(random_bytes(32)), Totp::secret(), $key);
    File::put($installation->identityPath(), $identity->contents());
    File::put($installation->machineKeyPath(), $key);
    $session = $installation->sessions($identity)->update(fn (array &$state): array => DeveloperSessionStore::issue($state, now()->getTimestamp()));
    $this->withCredentials()->withHeader('Origin', 'http://localhost')->withUnencryptedCookie(DeveloperAuthenticationController::COOKIE, $session['token']);
});

it('separates first Admin creation from setup and requires a new Admin to enroll an authenticator', function (): void {
    $url = 'http://localhost/cliniq-dev/accounts/first-admin';
    $input = ['name' => 'School Principal', 'username' => 'principal', 'temporaryPassword' => 'Fixture only password 123'];
    $this->postJson($url, $input)->assertUnprocessable();
    expect(User::query()->count())->toBe(0);

    $this->postJson($url, $input + ['confirmation' => 'CREATE FIRST ADMIN'])->assertNoContent();
    $this->postJson($url, $input + ['confirmation' => 'CREATE FIRST ADMIN'])->assertConflict();
    $admin = User::query()->sole();
    expect($admin->requires_authenticator_setup)->toBeTrue()->and($admin->must_change_password)->toBeTrue();
    expect(DB::table('audit_logs')->where('developer_actor', true)->where('action_type', 'create')->count())->toBe(1);

    $admin->forceFill(['must_change_password' => false])->save();
    signIn($admin)->getJson('/api/users')->assertForbidden()->assertJsonPath('code', 'authenticator_setup_required');
    $this->getJson('/api/auth/authenticator')->assertOk();
});

it('keeps a ready oversight reader and records a developer session revocation', function (): void {
    $reader = User::factory()->admin()->create(['totp_secret' => Totp::secret(), 'totp_confirmed_at' => now()]);
    $backupReader = User::factory()->admin()->create();
    config(['cliniq.developer_activity_readers' => $reader->id.','.$backupReader->id]);

    $backupReader->forceFill(['locked_until' => now()->addMinutes(10), 'must_change_password' => true])->save();
    $listed = collect($this->getJson('http://localhost/cliniq-dev/accounts')->assertOk()->json('data'))->keyBy('id');
    expect($listed[(string) $reader->id])->toMatchArray(['locked' => false, 'authenticator' => true, 'passwordChangePending' => false])
        ->and($listed[(string) $backupReader->id])->toMatchArray(['locked' => true, 'authenticator' => false, 'passwordChangePending' => true]);
    $backupReader->forceFill(['locked_until' => null, 'must_change_password' => false])->save();

    $url = 'http://localhost/cliniq-dev/accounts/'.$reader->id;
    $this->postJson($url.'/disable', ['confirmation' => 'DISABLE ACCOUNT '.$reader->id])->assertConflict();
    expect($reader->fresh()->deactivated_at)->toBeNull();

    $backupReader->forceFill(['totp_secret' => Totp::secret(), 'totp_confirmed_at' => now()])->save();
    $this->postJson($url.'/force-sign-out', ['confirmation' => 'SIGN OUT ACCOUNT '.$reader->id])->assertNoContent();
    expect($reader->fresh()->session_revocation_version)->toBe(1);
    $this->postJson($url.'/disable', ['confirmation' => 'DISABLE ACCOUNT '.$reader->id])->assertNoContent();
    expect($reader->fresh()->deactivated_at)->not->toBeNull();
});

it('masks student LRNs, audits every developer record view and refuses changes in View as', function (): void {
    $staff = User::factory()->create();
    $id = DB::table('students')->insertGetId(['lrn' => '000000991234', 'first_name' => 'Sample', 'last_name' => 'Student']);
    $base = 'http://localhost/cliniq-dev';
    $this->getJson($base.'/view-as/students/'.$id)->assertForbidden();
    $this->postJson($base.'/view-as/start', ['userId' => $staff->id, 'reason' => 'Reason text stays private'])->assertOk();
    $this->postJson($base.'/accounts/'.$staff->id.'/unlock', ['confirmation' => 'UNLOCK ACCOUNT '.$staff->id])->assertForbidden();
    $this->putJson($base.'/diagnostics/flags/test-toasts', ['enabled' => true])->assertForbidden();
    $this->getJson($base.'/view-as/students/'.$id)->assertOk()->assertJsonPath('data.lrn', '●●●●●●●●1234');
    $this->getJson($base.'/view-as/students/'.$id)->assertOk();
    expect(DB::table('audit_logs')->where('developer_actor', true)->where('target_type', 'student')->where('target_id', $id)->count())->toBe(2);
    expect(File::get(app(DeveloperInstallation::class)->activityPath()))->not->toContain('000000991234', 'Reason text stays private');
    $this->postJson($base.'/view-as/end')->assertOk();
    $this->getJson($base.'/view-as/students/'.$id)->assertForbidden();
});

it('requires the designated reader and a fresh code for Developer activity exports', function (): void {
    $secret = Totp::secret();
    $reader = User::factory()->admin()->create(['totp_secret' => $secret, 'totp_confirmed_at' => now()]);
    $other = User::factory()->admin()->create();
    config(['cliniq.developer_activity_readers' => (string) $reader->id]);
    app(DeveloperAudit::class)->record('technical-status', 'viewed');
    $base = '/api/audit/developer-activity';
    signIn($reader)->getJson($base)->assertForbidden()->assertJsonPath('code', 'developer_activity_proof_required');
    $first = Totp::codeAt($secret, now()->getTimestamp());
    $this->postJson($base.'/authorize', ['code' => $first])->assertNoContent();
    $this->getJson($base)->assertOk()->assertJsonPath('data.rows.0.action', 'technical-status');
    $this->postJson($base.'/export', ['code' => $first])->assertForbidden();
    $this->travel(31)->seconds();
    $second = Totp::codeAt($secret, now()->getTimestamp());
    $response = $this->postJson($base.'/export', ['code' => $second])->assertOk()->assertDownload('cliniq-developer-activity.csv');
    expect($response->streamedContent())->toContain('technical-status')->not->toContain($second, $secret);
    signIn($other)->getJson($base)->assertNotFound();
});

it('exports only allow-listed diagnostics and exposes job state without worker credentials', function (): void {
    $marker = 'FixtureSensitiveMarker123';
    DB::table('students')->insert(['lrn' => '000000991234', 'first_name' => $marker, 'last_name' => 'Fixture']);
    File::ensureDirectoryExists(storage_path('logs'));
    File::put(storage_path('logs/laravel.log'), '[2026-12-18 12:00:00] production.ERROR: '.$marker.' token password APP_KEY=fixture-key 000000991234'.PHP_EOL);
    $base = 'http://localhost/cliniq-dev';
    $this->getJson($base.'/diagnostics/schema/students')->assertOk()->assertJsonPath('rowCount', 1)->assertJsonPath('rows', null);
    $response = $this->get($base.'/diagnostics/bundle')->assertOk()->assertDownload('cliniq-diagnostics.zip');
    $zip = new ZipArchive;
    expect($response->baseResponse)->toBeInstanceOf(BinaryFileResponse::class);
    expect($zip->open($response->baseResponse->getFile()->getPathname()))->toBeTrue();
    try {
        expect($zip->numFiles)->toBe(3);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            expect($zip->getFromIndex($i))->not->toContain($marker, '000000991234', 'fixture-key');
        }
    } finally {
        $zip->close();
    }

    $job = bin2hex(random_bytes(16));
    app(DeveloperRestoreTransport::class)->write($job, ['state' => 'ready', 'publicKey' => $marker, 'port' => 12345]);
    $this->getJson($base.'/restore/jobs')->assertOk()->assertJsonPath('jobs.0.job', $job)->assertDontSee($marker);
    $this->getJson($base.'/restore/jobs/'.$job)->assertOk()->assertJsonPath('state', 'ready')->assertDontSee($marker);
});

it('requires a migration login and exactly one encrypted archive source', function (): void {
    $base = 'http://localhost/cliniq-dev';
    $this->postJson($base.'/commands/apply-migrations', [
        'confirmation' => 'MIGRATE DATABASE', 'approvedMigrations' => [],
    ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
    $this->postJson($base.'/commands/backup-now', [
        'confirmation' => 'BACK UP CLINIC', 'username' => 'fixture', 'password' => 'fixture-secret',
    ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
    $restore = ['mode' => 'key-check', 'keyPath' => 'E:\\fixture.key', 'confirmation' => 'CHECK KEY fixture'];
    $this->postJson($base.'/restore/jobs', $restore)->assertUnprocessable()->assertJsonValidationErrors(['backupId', 'archivePath']);
    $this->postJson($base.'/restore/jobs', $restore + ['backupId' => 1, 'archivePath' => 'E:\\fixture.zip.enc'])->assertUnprocessable();
});

it('keeps restore options readable when the configured database is unavailable', function (): void {
    $original = DB::getDefaultConnection();
    $missing = 'cliniq_check_missing_'.bin2hex(random_bytes(8));
    $configuration = DB::connection()->getConfig();
    $configuration['database'] = $missing;
    $configuration['url'] = null;
    config(['database.connections.unavailable_fixture' => $configuration]);
    DB::setDefaultConnection('unavailable_fixture');
    try {
        $base = 'http://localhost/cliniq-dev';
        $this->getJson($base.'/restore/archives')->assertOk()->assertJsonPath('historyAvailable', false)->assertJsonPath('data', []);
        $this->getJson($base.'/restore/previous')->assertOk()->assertJsonPath('available', false)->assertJsonPath('live', $missing);
    } finally {
        DB::purge('unavailable_fixture');
        DB::setDefaultConnection($original);
        config(['database.connections.unavailable_fixture' => null]);
    }
});

it('lets the school select two enrolled activity readers without exposing or storing their authenticator secrets', function (): void {
    if (PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('The guided reader setup runs on the Windows clinic PC.');
    }
    config(['cliniq.developer_apache_sid' => 'S-1-5-21-1-2-3-1002', 'cliniq.developer_activity_readers' => '']);
    Process::fake(function (PendingProcess $process) {
        if (isset($process->environment['CLINIQ_SETUP_DIRECTORY'])) {
            File::ensureDirectoryExists($process->environment['CLINIQ_SETUP_DIRECTORY']);
        }

        return Process::result(output: 'verified');
    });
    $principal = User::factory()->admin()->create(['name' => 'Sample Principal', 'totp_secret' => Totp::secret(), 'totp_confirmed_at' => now()]);
    $privacy = User::factory()->create(['name' => 'Sample Privacy Officer', 'totp_secret' => Totp::secret(), 'totp_confirmed_at' => now()]);
    User::factory()->admin()->create(['name' => 'Unenrolled Admin']);
    $tester = new CommandTester(app(Kernel::class)->all()['cliniq:dev-readers']);
    $tester->setInputs(['0', '0', 'SET ACTIVITY READERS']);
    expect($tester->execute([]))->toBe(0, $tester->getDisplay())
        ->and(DeveloperDeploymentSettings::readerIds())->toBe($principal->id.','.$privacy->id)
        ->and(File::get(DeveloperDeploymentSettings::readersPath()))->not->toContain($principal->totp_secret, $privacy->totp_secret)
        ->and($tester->getDisplay())->not->toContain('Unenrolled Admin', $principal->totp_secret, $privacy->totp_secret);
    signIn($principal)->getJson('/api/audit/developer-activity')->assertForbidden()->assertJsonPath('code', 'developer_activity_proof_required');
    expect(DB::table('audit_logs')->where('developer_actor', true)->where('summary', 'configure-activity-readers completed')->count())->toBe(2);
});

it('browses local folders and shows only the kind of file being picked', function (): void {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-browse-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($root.'/Backups/.cliniq');
    File::put($root.'/cliniq-2026-12-18_at_16-00.zip.enc', 'x');
    File::put($root.'/backup-private.key', 'x');
    File::put($root.'/notes.txt', 'x');
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));
    $url = 'http://localhost/cliniq-dev/files';

    $names = fn (string $kind): array => array_column($this->getJson($url.'?'.http_build_query(['kind' => $kind, 'path' => $root]))->assertOk()->json('entries'), 'name');
    expect($names('folder'))->toBe(['Backups'])
        ->and($names('archive'))->toBe(['Backups', 'cliniq-2026-12-18_at_16-00.zip.enc'])
        ->and($names('key'))->toBe(['Backups', 'backup-private.key']);
    $inside = $this->getJson($url.'?'.http_build_query(['kind' => 'folder', 'path' => $root.'/Backups']))->assertOk();
    expect($inside->json('parent'))->toBe(realpath($root))
        ->and(array_column($inside->json('entries'), 'name'))->toBe(['.cliniq']);

    expect($this->getJson($url.'?kind=folder')->assertOk()->json('entries'))->not->toBeEmpty();
    $this->getJson($url.'?'.http_build_query(['kind' => 'folder', 'path' => 'relative\\folder']))->assertNotFound();
    $this->getJson($url.'?'.http_build_query(['kind' => 'folder', 'path' => $root.'/Backups/../Backups']))->assertNotFound();
    $this->getJson($url.'?'.http_build_query(['kind' => 'secrets', 'path' => $root]))->assertUnprocessable();
});

it('reports each setup check on its own so one unreadable item does not hide the rest', function (): void {
    User::factory()->admin()->create();
    DB::table('backup_locations')->insert(['label' => 'Fixture', 'path' => sys_get_temp_dir(), 'enabled' => true]);
    $setup = $this->getJson('http://localhost/cliniq-dev/setup')->assertOk();
    expect($setup->json())->toMatchArray(['connected' => true, 'admin' => true, 'location' => true, 'backup' => false, 'pendingMigrations' => 0]);

    DB::statement('ALTER TABLE backup_logs DROP COLUMN encrypted');
    $setup = $this->getJson('http://localhost/cliniq-dev/setup')->assertOk();
    expect($setup->json())->toMatchArray(['connected' => true, 'admin' => true, 'location' => true, 'backup' => null]);
});

it('installs the Windows scheduler through the same installer IT runs (ADR-109)', function (): void {
    $base = 'http://localhost/cliniq-dev';
    $this->postJson($base.'/commands/install-scheduler', ['confirmation' => 'INSTALL SCHEDULER', 'account' => 'Nurse'])
        ->assertUnprocessable()->assertJsonValidationErrors(['account']);
    $this->postJson($base.'/commands/backup-now', ['confirmation' => 'BACK UP CLINIC', 'account' => 'CLINIC\\Nurse'])
        ->assertUnprocessable()->assertJsonValidationErrors(['account']);
    if (PHP_OS_FAMILY !== 'Windows') {
        return;
    }

    Process::fake(fn () => Process::result(output: "Installed the task 'CLINIQ Scheduler': every minute, as CLINIC\\Nurse, no window, no stored password."));
    $installation = app(DeveloperInstallation::class);
    $job = bin2hex(random_bytes(16));
    $output = new DeveloperRestoreOutput(app(DeveloperRestoreTransport::class), $job);
    expect(app(DeveloperMaintenanceOperations::class)->run('install-scheduler', ['confirmation' => 'INSTALL SCHEDULER', 'account' => 'CLINIC\\Nurse'], $output))->toBe(0);
    Process::assertRan(function (PendingProcess $process): bool {
        $command = (array) $process->command;

        return str_ends_with((string) $command[0], 'powershell.exe')
            && in_array('install', $command, true)
            && array_slice($command, -2) === ['-User', 'CLINIC\\Nurse'];
    });
    expect(File::exists($installation->runtimeDirectory()))->toBeTrue();
});

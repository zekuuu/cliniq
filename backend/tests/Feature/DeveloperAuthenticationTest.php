<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperAuthenticationController;
use App\DeveloperConsole\DeveloperIdentity;
use App\DeveloperConsole\DeveloperInstallation;
use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Modules\UserManagement\Services\Totp;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\InMemoryAuditLogger;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

it('issues a developer-only session and records sign-in and sign-out without using users', function (): void {
    $fixture = sys_get_temp_dir().'/cliniq-dev-http-'.bin2hex(random_bytes(12));
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($fixture));
    app()->useStoragePath($fixture);
    File::ensureDirectoryExists($fixture.'/framework', 0700);
    $logger = new InMemoryAuditLogger;
    app()->instance(AuditLogger::class, $logger);
    $installation = app(DeveloperInstallation::class);
    $url = 'http://localhost/cliniq-dev';
    $this->withHeader('Origin', 'http://localhost')->withCredentials();
    $this->postJson($url.'/challenge')->assertNotFound();

    $keys = sodium_crypto_sign_keypair();
    $public = base64_encode(sodium_crypto_sign_publickey($keys));
    $machineKey = random_bytes(32);
    $secret = Totp::secret();
    $identity = DeveloperIdentity::provision($public, $secret, $machineKey);
    foreach ([$installation->runtimeDirectory(), dirname($installation->identityPath()), dirname($installation->machineKeyPath()), dirname($installation->activityPath())] as $dir) {
        File::ensureDirectoryExists($dir, 0700);
    }
    File::put($installation->identityPath(), $identity->contents());
    File::put($installation->machineKeyPath(), $machineKey);

    $this->getJson($url.'/session')->assertUnauthorized();
    $this->getJson($url.'/status')->assertUnauthorized();
    $this->getJson($url.'/ui/assets/developer-test.js')->assertUnauthorized();
    $challenge = $this->postJson($url.'/challenge')->assertOk()->json('challenge');
    $signature = base64_encode(sodium_crypto_sign_detached($challenge, sodium_crypto_sign_secretkey($keys)));
    $response = $this->postJson($url.'/sign-in', [
        'challenge' => $challenge,
        'signature' => $signature,
        'code' => Totp::codeAt($secret, now()->getTimestamp()),
    ])->assertOk()->assertJsonMissingPath('token');
    $cookie = $response->getCookie(DeveloperAuthenticationController::COOKIE, decrypt: false);
    $token = $cookie->getValue();
    expect($cookie->isHttpOnly())->toBeTrue()->and($cookie->isSecure())->toBeTrue();

    $name = DeveloperAuthenticationController::COOKIE;
    File::ensureDirectoryExists($fixture.'/app/developer-ui/assets', 0700);
    File::put($fixture.'/app/developer-ui/assets/developer-test.js', '/* Development test fixture. */');
    $this->withUnencryptedCookie($name, $token)->getJson($url.'/session')->assertOk();
    $this->get($url.'/ui/assets/developer-test.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
    app()->maintenanceMode()->activate(['status' => 503]);
    try {
        $this->withUnencryptedCookie($name, 'invalid')->getJson($url.'/session')->assertServiceUnavailable();
        $this->withUnencryptedCookie($name, $token)->getJson('http://localhost/api/health')->assertServiceUnavailable();
        $this->withUnencryptedCookie($name, $token)->getJson($url.'/accounts')->assertServiceUnavailable();
        $this->withUnencryptedCookie($name, $token)->getJson($url.'/session')->assertOk();
        $this->withHeader('Origin', 'http://localhost:9000')->getJson($url.'/session')->assertServiceUnavailable();
        $this->withHeader('Origin', 'http://localhost');
    } finally {
        app()->maintenanceMode()->deactivate();
    }
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getServerVersion')->once()->andReturn('disposable-fixture');
    DB::shouldReceive('connection')->once()->andReturn($connection);
    $schedule = Mockery::mock(BackupSchedule::class);
    $schedule->shouldReceive('summary')->once()->andReturn(['nextAt' => '2026-12-17T02:00:00+08:00', 'missed' => false, 'schedulerRunning' => true, 'schedulerLastSeenAt' => null]);
    app()->instance(BackupSchedule::class, $schedule);
    $this->withUnencryptedCookie($name, $token)->getJson($url.'/status')->assertOk()->assertJsonPath('databaseVersion', 'disposable-fixture');
    $id = $this->withUnencryptedCookie($name, $token)->getJson($url.'/sessions')->assertOk()->assertJsonPath('sessions.0.current', true)->json('sessions.0.id');
    expect($id)->not->toBe($token)->not->toBe(hash('sha256', $token));
    $this->withUnencryptedCookie($name, $token)->deleteJson($url.'/sessions/'.$id, ['confirmation' => 'SIGN OUT SESSION incorrect'])->assertUnprocessable();
    $this->withUnencryptedCookie($name, $token)->post($url.'/sign-out')->assertNoContent();
    $this->withUnencryptedCookie($name, $token)->getJson($url.'/session')->assertUnauthorized();

    expect($logger->events())->toHaveCount(4);
    foreach ($logger->events() as $event) {
        expect($event->developerActor)->toBeTrue()->and($event->actorId)->toBeNull();
    }
    expect(File::get($installation->activityPath()))->not->toContain($token, $signature, $secret);
});

it('sends a browser back to sign-in or shows a page instead of JSON when a console page fails', function (): void {
    $fixture = sys_get_temp_dir().'/cliniq-dev-pages-'.bin2hex(random_bytes(12));
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($fixture));
    app()->useStoragePath($fixture);
    $url = 'http://localhost/cliniq-dev';
    $browser = ['Sec-Fetch-Mode' => 'navigate', 'Accept' => 'text/html'];

    // Not set up yet: a page, not JSON.
    $this->withHeaders($browser)->get($url)->assertNotFound()->assertSee('This page isn’t available')->assertSee('Go to developer sign-in');
    $this->withHeaders(['Sec-Fetch-Mode' => 'cors'])->getJson($url.'/status')->assertNotFound()->assertJsonStructure(['message']);

    $installation = app(DeveloperInstallation::class);
    foreach ([$installation->runtimeDirectory(), dirname($installation->identityPath()), dirname($installation->machineKeyPath()), dirname($installation->activityPath())] as $dir) {
        File::ensureDirectoryExists($dir, 0700);
    }
    $machineKey = random_bytes(32);
    File::put($installation->identityPath(), DeveloperIdentity::provision(base64_encode(random_bytes(32)), Totp::secret(), $machineKey)->contents());
    File::put($installation->machineKeyPath(), $machineKey);

    // Set up, but not signed in: back to sign-in with a notice.
    $this->withHeaders($browser)->get($url.'/ui')->assertRedirect('/cliniq-dev?signin=required');
    $this->withHeaders(['Sec-Fetch-Mode' => 'cors'])->getJson($url.'/status')->assertUnauthorized()->assertJsonStructure(['message']);
    $this->withHeaders($browser)->get($url)->assertOk()->assertSee('signin');
});

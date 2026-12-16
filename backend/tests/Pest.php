<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupKeys;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// No test reaches the network: an outgoing request without an Http::fake fails (ADR-102, the holiday sync).
pest()->extend(TestCase::class)->beforeEach(fn () => Http::preventStrayRequests())->in('Feature', 'Unit');

/** Requests from the SPA's own origin, so Sanctum starts the session cookie as in the browser. */
function asSpa(): TestCase
{
    return test()->withHeader('Referer', 'http://'.config('sanctum.stateful')[0].'/');
}

/** A fresh sign-in: a new session, then the user. One session never switches user (Sanctum logs it out). */
function signIn(Authenticatable $user): TestCase
{
    return asSpa()->flushSession()->actingAs($user);
}

/** Keep test key files and backup work away from the workstation's real storage. */
function prepareBackupKey(): string
{
    $fixture = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-key-test-'.bin2hex(random_bytes(12));
    mkdir($fixture, 0700);
    $test = test();
    $test->beforeApplicationDestroyed(fn () => File::deleteDirectory($fixture));
    app()->useStoragePath($fixture.DIRECTORY_SEPARATOR.'storage');
    $keys = app(BackupKeys::class);
    $private = $fixture.DIRECTORY_SEPARATOR.'private.key';
    $public = $fixture.DIRECTORY_SEPARATOR.'public.key';
    $keys->generate($private, $public, []);
    $keys->install(BackupKeys::readPublic($public), false);

    return $private;
}

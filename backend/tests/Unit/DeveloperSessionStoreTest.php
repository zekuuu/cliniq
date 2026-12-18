<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperLocalRequest;
use App\DeveloperConsole\DeveloperSessionStore;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;

it('restricts requests to direct same-origin localhost browsers', function (): void {
    $direct = ['REMOTE_ADDR' => '::1', 'HTTP_ORIGIN' => 'http://localhost:8080', 'HTTP_SEC_FETCH_SITE' => 'same-origin'];
    $url = 'http://localhost:8080/cliniq-dev/sign-in';

    expect(DeveloperLocalRequest::allows(Request::create($url, 'POST', server: $direct)))->toBeTrue()
        ->and(DeveloperLocalRequest::allows(Request::create($url, 'POST', server: ['REMOTE_ADDR' => '::1'])))->toBeFalse()
        ->and(DeveloperLocalRequest::allows(Request::create($url, 'POST', server: array_replace($direct, ['REMOTE_ADDR' => '192.0.2.1']))))->toBeFalse()
        ->and(DeveloperLocalRequest::allows(Request::create($url, 'POST', server: $direct + ['HTTP_X_FORWARDED_HOST' => 'localhost'])))->toBeFalse()
        ->and(DeveloperLocalRequest::allows(Request::create($url, 'POST', server: array_replace($direct, ['HTTP_ORIGIN' => 'http://localhost:9999']))))->toBeFalse()
        ->and(DeveloperLocalRequest::allows(Request::create('http://untrusted.test/cliniq-dev/sign-in', 'GET', server: ['REMOTE_ADDR' => '::1'])))->toBeFalse();
});

it('persists sessions without raw tokens and enforces idle and absolute deadlines', function (): void {
    $files = new Filesystem;
    $directory = sys_get_temp_dir().'/cliniq-developer-test-'.bin2hex(random_bytes(12));
    $files->makeDirectory($directory, 0700);

    try {
        $store = new DeveloperSessionStore($files, $directory);
        $idle = $store->update(fn (array &$state): array => DeveloperSessionStore::issue($state, 1000));
        $active = $store->update(fn (array &$state): array => DeveloperSessionStore::issue($state, 1000));
        $reopened = new DeveloperSessionStore($files, $directory);

        expect($files->get($directory.'/sessions.json'))->not->toContain($idle['token'], $active['token'])
            ->and($reopened->check($active['token'], 1240, touch: true))->not->toBeNull()
            ->and($reopened->check($idle['token'], 1299))->not->toBeNull()
            ->and($reopened->check($idle['token'], 1300))->toBeNull();

        for ($now = 1480; $now < 2800; $now += 240) {
            expect($reopened->check($active['token'], $now, touch: true))->not->toBeNull();
        }
        expect($reopened->check($active['token'], 2799))->toBe(['maximumExpiresAt' => 2800, 'idleExpiresAt' => 2800])
            ->and($reopened->check($active['token'], 2800, touch: true))->toBeNull();

        $signedOut = $store->update(fn (array &$state): array => DeveloperSessionStore::issue($state, 2800));
        expect($reopened->revoke($signedOut['token'], 2801))->toBeTrue()
            ->and($store->check($signedOut['token'], 2802))->toBeNull()
            ->and($reopened->revoke($signedOut['token'], 2802))->toBeFalse();
    } finally {
        $files->delete([$directory.'/sessions.json', $directory.'/sessions.lock']);
        rmdir($directory);
    }
});

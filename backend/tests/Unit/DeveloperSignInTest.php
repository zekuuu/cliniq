<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperCredentials;
use App\DeveloperConsole\DeveloperSessionStore;
use App\DeveloperConsole\DeveloperSignIn;
use App\Modules\UserManagement\Services\Totp;
use Illuminate\Filesystem\Filesystem;

it('consumes challenges, rejects replay and expires the developer lockout', function (): void {
    $files = new Filesystem;
    $directory = sys_get_temp_dir().'/cliniq-developer-test-'.bin2hex(random_bytes(12));
    $files->makeDirectory($directory, 0700);

    try {
        $store = new DeveloperSessionStore($files, $directory);
        $signIn = new DeveloperSignIn($store, challengeSeconds: 90, maximumFailures: 3, lockoutSeconds: 300);
        $keyPair = sodium_crypto_sign_keypair();
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $sign = fn (string $challenge): string => base64_encode(sodium_crypto_sign_detached($challenge, sodium_crypto_sign_secretkey($keyPair)));
        $machineKey = random_bytes(32);
        $secret = Totp::secret();
        $sealedSecret = DeveloperCredentials::sealAuthenticator($secret, $machineKey);
        $attempt = fn (string $challenge, string $signature, string $code, int $at): array => $signIn->attempt(
            $challenge, $signature, $code, $publicKey, $sealedSecret, $machineKey, $at,
        );
        $now = 1_800_000_000;
        $code = Totp::codeAt($secret, $now);

        $challenge = $signIn->challenge($now);
        $success = $attempt($challenge, $sign($challenge), $code, $now);
        expect($success['status'])->toBe('signed-in')
            ->and($store->check($success['session']['token'], $now))->not->toBeNull()
            ->and($attempt($challenge, $sign($challenge), $code, $now)['status'])->toBe('invalid-challenge');

        $challenge = $signIn->challenge($now);
        expect($attempt($challenge, $sign($challenge), $code, $now)['status'])->toBe('invalid-code');

        $challenge = $signIn->challenge($now);
        expect($attempt($challenge, $sign($challenge), $code, $now + 90)['status'])->toBe('locked')
            ->and($signIn->challenge($now + 389))->toBeNull();

        $now += 390;
        $challenge = $signIn->challenge($now);
        expect($attempt($challenge, 'invalid', Totp::codeAt($secret, $now), $now)['status'])->toBe('invalid-signature')
            ->and($attempt($challenge, $sign($challenge), Totp::codeAt($secret, $now), $now)['status'])->toBe('invalid-challenge');

        $challenge = $signIn->challenge($now);
        expect($attempt($challenge, $sign($challenge), Totp::codeAt($secret, $now), $now)['status'])->toBe('signed-in');
    } finally {
        $files->delete([$directory.'/sessions.json', $directory.'/sessions.lock']);
        rmdir($directory);
    }
});

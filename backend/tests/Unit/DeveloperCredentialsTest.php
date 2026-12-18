<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperCredentials;
use App\DeveloperConsole\DeveloperIdentity;
use App\Modules\UserManagement\Services\Totp;
use Illuminate\Contracts\Encryption\DecryptException;

it('accepts a signature only for its challenge and developer public key', function (): void {
    $keyPair = sodium_crypto_sign_keypair();
    $publicKey = base64_encode(sodium_crypto_sign_publickey($keyPair));
    $otherPublicKey = base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()));
    $challenge = 'CLINIQ developer sign-in:'.bin2hex(random_bytes(32));
    $signature = base64_encode(sodium_crypto_sign_detached($challenge, sodium_crypto_sign_secretkey($keyPair)));

    expect(DeveloperCredentials::verifySignature($challenge, $signature, $publicKey))->toBeTrue()
        ->and(DeveloperCredentials::verifySignature($challenge.'x', $signature, $publicKey))->toBeFalse()
        ->and(DeveloperCredentials::verifySignature($challenge, $signature, $otherPublicKey))->toBeFalse()
        ->and(DeveloperCredentials::verifySignature($challenge, 'invalid', $publicKey))->toBeFalse();
});

it('encrypts the authenticator secret and refuses a used authenticator step', function (): void {
    $key = random_bytes(32);
    $secret = Totp::secret();
    $sealed = DeveloperCredentials::sealAuthenticator($secret, $key);
    $now = 1_800_000_000;
    $step = intdiv($now, Totp::STEP_SECONDS);
    $code = Totp::codeAt($secret, $now);

    expect($sealed)->not->toContain($secret)
        ->and(DeveloperCredentials::authenticatorStep($sealed, $key, $code, $now, null))->toBe($step)
        ->and(DeveloperCredentials::authenticatorStep($sealed, $key, $code, $now, $step))->toBeNull()
        ->and(DeveloperCredentials::authenticatorStep($sealed, $key, 'invalid', $now, null))->toBeNull();

    expect(fn () => DeveloperCredentials::authenticatorStep($sealed, random_bytes(32), $code, $now, null))
        ->toThrow(DecryptException::class);
});

it('provisions a replaceable identity without persisting either private key', function (): void {
    $keys = DeveloperCredentials::generateKeyPair();
    $secret = Totp::secret();
    $machineKey = random_bytes(32);
    $identity = DeveloperIdentity::provision($keys['publicKey'], $secret, $machineKey);
    $reloaded = DeveloperIdentity::read($identity->contents());

    expect($identity->contents())->not->toContain($keys['privateKey'], $secret, $machineKey)
        ->and(DeveloperCredentials::publicKeyFromPrivate($keys['privateKey']))->toBe($keys['publicKey'])
        ->and(DeveloperCredentials::publicKeyFromPrivate('invalid'))->toBeNull()
        ->and($reloaded)->toEqual($identity)
        ->and(DeveloperIdentity::provision($keys['publicKey'], $secret, $machineKey)->generation)->not->toBe($identity->generation)
        ->and(fn () => DeveloperIdentity::read('{"version":2}'))->toThrow(RuntimeException::class);
});

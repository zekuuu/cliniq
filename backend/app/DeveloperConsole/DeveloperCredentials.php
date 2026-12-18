<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Services\Totp;
use Illuminate\Encryption\Encrypter;

/** Cryptographic checks shared by developer provisioning and sign-in. */
final class DeveloperCredentials
{
    /** RFC 8410 PKCS#8 wraps an Ed25519 seed for the browser's Web Crypto import. */
    private const ED25519_PKCS8_PREFIX = "\x30\x2e\x02\x01\x00\x30\x05\x06\x03\x2b\x65\x70\x04\x22\x04\x20";

    /** @return array{publicKey: string, privateKey: string} */
    public static function generateKeyPair(): array
    {
        $seed = random_bytes(SODIUM_CRYPTO_SIGN_SEEDBYTES);
        $keyPair = sodium_crypto_sign_seed_keypair($seed);

        try {
            return [
                'publicKey' => base64_encode(sodium_crypto_sign_publickey($keyPair)),
                'privateKey' => self::ED25519_PKCS8_PREFIX.$seed,
            ];
        } finally {
            sodium_memzero($keyPair);
            sodium_memzero($seed);
        }
    }

    public static function verifySignature(string $challenge, string $encodedSignature, string $encodedPublicKey): bool
    {
        $signature = base64_decode($encodedSignature, true);
        $publicKey = base64_decode($encodedPublicKey, true);

        return extension_loaded('sodium')
            && $challenge !== ''
            && is_string($signature) && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
            && is_string($publicKey) && strlen($publicKey) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            && sodium_crypto_sign_verify_detached($signature, $challenge, $publicKey);
    }

    public static function publicKeyFromPrivate(#[\SensitiveParameter] string $privateKey): ?string
    {
        if (! extension_loaded('sodium') || ! str_starts_with($privateKey, self::ED25519_PKCS8_PREFIX)
            || strlen($privateKey) !== strlen(self::ED25519_PKCS8_PREFIX) + SODIUM_CRYPTO_SIGN_SEEDBYTES) {
            return null;
        }
        $seed = substr($privateKey, strlen(self::ED25519_PKCS8_PREFIX));
        if ($seed === '') {
            return null;
        }
        $pair = sodium_crypto_sign_seed_keypair($seed);
        try {
            return base64_encode(sodium_crypto_sign_publickey($pair));
        } finally {
            sodium_memzero($seed);
            sodium_memzero($pair);
        }
    }

    public static function sealAuthenticator(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $machineKey): string
    {
        return self::encrypter($machineKey)->encryptString($secret);
    }

    /** The caller must atomically persist the accepted step before issuing a session. */
    public static function authenticatorStep(
        string $sealedSecret,
        #[\SensitiveParameter] string $machineKey,
        #[\SensitiveParameter] string $code,
        int $now,
        ?int $lastUsedStep,
    ): ?int {
        $secret = self::encrypter($machineKey)->decryptString($sealedSecret);
        try {
            $step = Totp::matchStep($secret, $code, $now);
        } finally {
            sodium_memzero($secret);
        }

        return $step !== null && ($lastUsedStep === null || $step > $lastUsedStep) ? $step : null;
    }

    private static function encrypter(#[\SensitiveParameter] string $machineKey): Encrypter
    {
        return new Encrypter($machineKey, 'AES-256-GCM');
    }
}

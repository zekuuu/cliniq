<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use RuntimeException;

/** The provisioned public identity contains neither the signing key nor the machine secret. */
final readonly class DeveloperIdentity
{
    private function __construct(
        public string $publicKey,
        public string $sealedAuthenticator,
        public string $generation,
    ) {}

    public static function provision(
        string $publicKey,
        #[\SensitiveParameter] string $authenticatorSecret,
        #[\SensitiveParameter] string $machineKey,
    ): self {
        return self::validated(
            $publicKey,
            DeveloperCredentials::sealAuthenticator($authenticatorSecret, $machineKey),
            bin2hex(random_bytes(16)),
        );
    }

    public static function read(string $contents): self
    {
        $record = json_decode($contents, true);
        if (! is_array($record) || ($record['version'] ?? null) !== 1
            || ! is_string($publicKey = $record['publicKey'] ?? null)
            || ! is_string($authenticator = $record['sealedAuthenticator'] ?? null)
            || ! is_string($generation = $record['generation'] ?? null)) {
            throw new RuntimeException('The developer identity file is invalid.');
        }

        return self::validated($publicKey, $authenticator, $generation);
    }

    public function contents(): string
    {
        return json_encode([
            'version' => 1,
            'publicKey' => $this->publicKey,
            'sealedAuthenticator' => $this->sealedAuthenticator,
            'generation' => $this->generation,
        ], JSON_THROW_ON_ERROR)."\n";
    }

    private static function validated(string $publicKey, string $sealedAuthenticator, string $generation): self
    {
        $raw = base64_decode($publicKey, true);
        if (! is_string($raw) || strlen($raw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $sealedAuthenticator === '' || preg_match('/\A[a-f0-9]{32}\z/', $generation) !== 1) {
            throw new RuntimeException('The developer identity file is invalid.');
        }

        return new self(base64_encode($raw), $sealedAuthenticator, $generation);
    }
}

<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use InvalidArgumentException;
use RuntimeException;

/** Consumes the challenge and the authenticator step under the same lock as session issuance. */
final readonly class DeveloperSignIn
{
    public function __construct(
        private DeveloperSessionStore $store,
        private int $challengeSeconds,
        private int $maximumFailures,
        private int $lockoutSeconds,
    ) {
        if (min($challengeSeconds, $maximumFailures, $lockoutSeconds) < 1) {
            throw new InvalidArgumentException('Developer sign-in limits must be positive.');
        }
    }

    public function challenge(int $now): ?string
    {
        return $this->store->update(function (array &$state) use ($now): ?string {
            if (self::number($state, 'lockoutUntil') > $now) {
                return null;
            }

            $challenge = 'CLINIQ developer sign-in v1: '.bin2hex(random_bytes(32));
            $state['challengeHash'] = hash('sha256', $challenge);
            $state['challengeExpiresAt'] = $now + $this->challengeSeconds;

            return $challenge;
        });
    }

    /**
     * @return array{status: 'signed-in', session: array{token: string, maximumExpiresAt: int, idleExpiresAt: int}}
     *                                                                                                              |array{status: 'locked'|'invalid-challenge'|'invalid-signature'|'invalid-code'}
     */
    public function attempt(
        string $challenge,
        string $signature,
        #[\SensitiveParameter] string $code,
        string $publicKey,
        string $sealedSecret,
        #[\SensitiveParameter] string $machineKey,
        int $now,
    ): array {
        return $this->store->update(function (array &$state) use ($challenge, $signature, $code, $publicKey, $sealedSecret, $machineKey, $now): array {
            $lockoutUntil = self::number($state, 'lockoutUntil');
            if ($lockoutUntil > $now) {
                return ['status' => 'locked'];
            }
            if ($lockoutUntil > 0) {
                unset($state['lockoutUntil'], $state['failures']);
            }

            $challengeHash = $state['challengeHash'] ?? null;
            $expiresAt = self::number($state, 'challengeExpiresAt');
            if (! is_string($challengeHash) || $expiresAt <= $now || ! hash_equals($challengeHash, hash('sha256', $challenge))) {
                return ['status' => $this->fail($state, $now, 'invalid-challenge')];
            }
            unset($state['challengeHash'], $state['challengeExpiresAt']);

            if (! DeveloperCredentials::verifySignature($challenge, $signature, $publicKey)) {
                return ['status' => $this->fail($state, $now, 'invalid-signature')];
            }

            $step = DeveloperCredentials::authenticatorStep($sealedSecret, $machineKey, $code, $now, self::number($state, 'authenticatorStep'));
            if ($step === null) {
                return ['status' => $this->fail($state, $now, 'invalid-code')];
            }

            $state['authenticatorStep'] = $step;
            unset($state['failures']);

            return ['status' => 'signed-in', 'session' => DeveloperSessionStore::issue($state, $now)];
        });
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  'invalid-challenge'|'invalid-signature'|'invalid-code'  $status
     * @return 'locked'|'invalid-challenge'|'invalid-signature'|'invalid-code'
     */
    private function fail(array &$state, int $now, string $status): string
    {
        $failures = self::number($state, 'failures') + 1;
        $state['failures'] = $failures;
        if ($failures < $this->maximumFailures) {
            return $status;
        }

        unset($state['challengeHash'], $state['challengeExpiresAt']);
        $state['lockoutUntil'] = $now + $this->lockoutSeconds;

        return 'locked';
    }

    /** @param array<string, mixed> $state */
    private static function number(array $state, string $key): int
    {
        $value = $state[$key] ?? 0;
        if (! is_int($value) || $value < 0) {
            throw new RuntimeException('Developer sign-in storage could not be read.');
        }

        return $value;
    }
}

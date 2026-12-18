<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use RuntimeException;

/** Authenticates ordered activity records and supports verification against a retained head. */
final readonly class DeveloperActivityChain
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    private string $key;

    public function __construct(#[\SensitiveParameter] string $machineKey)
    {
        if (strlen($machineKey) !== 32) {
            throw new RuntimeException('The developer activity key is unavailable.');
        }

        $this->key = hash_hkdf('sha256', $machineKey, 32, 'CLINIQ developer activity v1');
    }

    /** @return array{previous: string, event: string, hash: string} */
    public function record(string $previous, string $event): array
    {
        return ['previous' => $previous, 'event' => $event, 'hash' => $this->hash($previous, $event)];
    }

    /** @param iterable<mixed> $records */
    public function verify(iterable $records, string $expectedHead): bool
    {
        $head = self::GENESIS;
        foreach ($records as $record) {
            if (! is_array($record) || ($record['previous'] ?? null) !== $head
                || ! is_string($event = $record['event'] ?? null) || ! is_string($hash = $record['hash'] ?? null)
                || ! hash_equals($this->hash($head, $event), $hash)) {
                return false;
            }

            $head = $hash;
        }

        return hash_equals($head, $expectedHead);
    }

    private function hash(string $previous, string $event): string
    {
        return hash_hmac('sha256', $previous."\n".$event, $this->key);
    }
}

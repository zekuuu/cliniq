<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Generator;
use RuntimeException;

/** The journal and its checkpoint live outside the database and restore workspace. */
final readonly class DeveloperActivityLog
{
    public function __construct(
        private DeveloperActivityChain $chain,
        private string $journal,
        private string $checkpoint,
    ) {}

    public function append(string $action, string $outcome, ?string $targetType = null, ?string $targetId = null): void
    {
        // Callers pass fixed operation identifiers and outcomes. Keep request text out of the journal.
        foreach ([$action, $outcome, $targetType] as $identifier) {
            if ($identifier !== null && preg_match('/\A[a-z][a-z0-9-]{0,63}\z/', $identifier) !== 1) {
                throw new RuntimeException('Invalid developer activity identifier.');
            }
        }
        if ($targetId !== null && ($targetType === null || preg_match('/\A[1-9][0-9]{0,10}\z/', $targetId) !== 1)) {
            throw new RuntimeException('Invalid developer activity target.');
        }

        $lock = $this->lock(exclusive: true);
        try {
            $head = $this->verifiedHead();
            $event = json_encode([
                'time' => now()->toIso8601String(),
                'action' => $action,
                'outcome' => $outcome,
                'targetType' => $targetType,
                'targetId' => $targetId,
            ], JSON_THROW_ON_ERROR);
            $record = $this->chain->record($head, $event);
            self::write($this->journal, 'ab', json_encode($record, JSON_THROW_ON_ERROR)."\n");

            $pending = $this->checkpoint.'.'.bin2hex(random_bytes(12)).'.tmp';
            try {
                self::write($pending, 'xb', $record['hash']);
                if (! @rename($pending, $this->checkpoint)) {
                    throw new RuntimeException('Could not update the developer activity checkpoint.');
                }
            } finally {
                if (is_file($pending)) {
                    @unlink($pending);
                }
            }
        } finally {
            fclose($lock);
        }
    }

    /** @return Generator<int, array{time: string, action: string, outcome: string, targetType: ?string, targetId: ?string}> */
    public function entries(): Generator
    {
        $lock = $this->lock(exclusive: false);
        try {
            $this->verifiedHead();
            foreach ($this->records() as $index => $record) {
                if (! is_array($record) || ! is_string($record['event'] ?? null)) {
                    throw new RuntimeException('Developer activity integrity check failed.');
                }
                $event = json_decode($record['event']);
                if (! $event instanceof \stdClass
                    || ! is_string($time = $event->time ?? null)
                    || ! is_string($action = $event->action ?? null)
                    || ! is_string($outcome = $event->outcome ?? null)
                    || (! is_null($targetType = $event->targetType ?? null) && ! is_string($targetType))
                    || (! is_null($targetId = $event->targetId ?? null) && ! is_string($targetId))) {
                    throw new RuntimeException('Developer activity integrity check failed.');
                }
                yield $index => ['time' => $time, 'action' => $action, 'outcome' => $outcome, 'targetType' => $targetType, 'targetId' => $targetId];
            }
        } finally {
            fclose($lock);
        }
    }

    /** @return resource */
    private function lock(bool $exclusive)
    {
        $lock = @fopen($this->checkpoint.'.lock', 'c+b');
        if ($lock === false) {
            throw new RuntimeException('Developer activity storage is unavailable.');
        }
        if (! flock($lock, $exclusive ? LOCK_EX : LOCK_SH)) {
            fclose($lock);
            throw new RuntimeException('Could not lock developer activity storage.');
        }

        return $lock;
    }

    private function verifiedHead(): string
    {
        $head = is_file($this->checkpoint) ? @file_get_contents($this->checkpoint) : DeveloperActivityChain::GENESIS;
        if (! is_string($head) || ! $this->chain->verify($this->records(), $head)) {
            throw new RuntimeException('Developer activity integrity check failed.');
        }

        return $head;
    }

    /** @return Generator<int, mixed> */
    private function records(): Generator
    {
        if (! file_exists($this->journal)) {
            return;
        }

        $stream = @fopen($this->journal, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Could not read developer activity storage.');
        }
        try {
            while (($line = fgets($stream, 4096)) !== false) {
                yield str_ends_with($line, "\n") ? json_decode($line, true) : null;
            }
            if (! feof($stream)) {
                throw new RuntimeException('Could not read developer activity storage.');
            }
        } finally {
            fclose($stream);
        }
    }

    private static function write(string $path, string $mode, string $value): void
    {
        $stream = @fopen($path, $mode);
        if ($stream === false) {
            throw new RuntimeException('Could not open developer activity storage.');
        }
        try {
            if (@fwrite($stream, $value) !== strlen($value) || ! @fsync($stream)) {
                throw new RuntimeException('Could not write developer activity storage.');
            }
        } finally {
            fclose($stream);
        }
    }
}

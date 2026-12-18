<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

/** Uses a dedicated, provisioned private directory outside Laravel's cache and session stores. */
final readonly class DeveloperSessionStore
{
    public const IDLE_SECONDS = 5 * 60;

    public const MAX_SECONDS = 30 * 60;

    public function __construct(
        private Filesystem $files,
        private string $directory,
        private string $stateName = 'sessions',
    ) {}

    /**
     * Keep the lock on a separate file so that replacing the state leaves the lock intact.
     *
     * @template T
     *
     * @param  callable(array<string, mixed> &$state): T  $change
     * @return T
     */
    public function update(callable $change): mixed
    {
        $lock = @fopen($this->directory.'/'.$this->stateName.'.lock', 'c+b');
        if ($lock === false) {
            throw new RuntimeException('Developer session storage is unavailable.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock developer session storage.');
            }

            $path = $this->directory.'/'.$this->stateName.'.json';
            $previous = $this->files->exists($path) ? $this->files->get($path) : '{}';
            $decoded = json_decode($previous, true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                throw new RuntimeException('Developer session storage could not be read.');
            }
            $state = [];
            foreach ($decoded as $key => $value) {
                if (! is_string($key)) {
                    throw new RuntimeException('Developer session storage could not be read.');
                }
                $state[$key] = $value;
            }

            $result = $change($state);
            $next = json_encode((object) $state, JSON_THROW_ON_ERROR);
            if ($previous !== $next) {
                $this->replace($path, $next);
            }

            return $result;
        } finally {
            fclose($lock);
        }
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{token: string, maximumExpiresAt: int, idleExpiresAt: int}
     */
    public static function issue(array &$state, int $now): array
    {
        $token = bin2hex(random_bytes(32));
        $sessions = self::activeSessions($state, $now);
        $sessions[hash('sha256', $token)] = ['created' => $now, 'lastActivity' => $now];
        $state['sessions'] = $sessions;

        return ['token' => $token, 'maximumExpiresAt' => $now + self::MAX_SECONDS, 'idleExpiresAt' => $now + self::IDLE_SECONDS];
    }

    /** @return array{maximumExpiresAt: int, idleExpiresAt: int}|null */
    public function check(#[\SensitiveParameter] string $token, int $now, bool $touch = false): ?array
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return null;
        }

        return $this->update(function (array &$state) use ($token, $now, $touch): ?array {
            $sessions = self::activeSessions($state, $now);
            $id = hash('sha256', $token);
            $session = $sessions[$id] ?? null;
            if ($session !== null && $touch) {
                $session['lastActivity'] = $now;
                $sessions[$id] = $session;
            }
            $state['sessions'] = $sessions;

            return $session === null ? null : [
                'maximumExpiresAt' => $session['created'] + self::MAX_SECONDS,
                'idleExpiresAt' => min($session['lastActivity'] + self::IDLE_SECONDS, $session['created'] + self::MAX_SECONDS),
            ];
        });
    }

    public function revoke(#[\SensitiveParameter] string $token, int $now): bool
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return false;
        }

        return $this->update(function (array &$state) use ($token, $now): bool {
            $sessions = self::activeSessions($state, $now);
            $id = hash('sha256', $token);
            $existed = isset($sessions[$id]);
            unset($sessions[$id]);
            $state['sessions'] = $sessions;

            return $existed;
        });
    }

    /** @return list<array{id: string, startedAt: int, lastActivityAt: int, current: bool}>|null */
    public function list(#[\SensitiveParameter] string $token, int $now): ?array
    {
        return $this->update(function (array &$state) use ($token, $now): ?array {
            $sessions = self::activeSessions($state, $now);
            $state['sessions'] = $sessions;
            $current = hash('sha256', $token);
            if (! isset($sessions[$current])) {
                return null;
            }

            $result = [];
            foreach ($sessions as $id => $session) {
                $result[] = ['id' => self::publicId($id), 'startedAt' => $session['created'], 'lastActivityAt' => $session['lastActivity'], 'current' => $id === $current];
            }

            return $result;
        });
    }

    public function revokeSession(#[\SensitiveParameter] string $token, string $id, int $now): ?bool
    {
        return $this->update(function (array &$state) use ($token, $id, $now): ?bool {
            $sessions = self::activeSessions($state, $now);
            if (! isset($sessions[hash('sha256', $token)])) {
                return null;
            }

            foreach (array_keys($sessions) as $storedId) {
                if (hash_equals(self::publicId($storedId), $id)) {
                    unset($sessions[$storedId]);
                    $state['sessions'] = $sessions;

                    return true;
                }
            }

            return false;
        });
    }

    public static function publicId(string $storedId): string
    {
        return hash('sha256', 'CLINIQ developer session listing: '.$storedId);
    }

    /** @return array{userId: int, expiresAt: int}|null */
    public function viewAs(#[\SensitiveParameter] string $token, int $now): ?array
    {
        return $this->update(function (array &$state) use ($token, $now): ?array {
            $session = self::activeSessions($state, $now)[hash('sha256', $token)] ?? null;
            $view = $session['viewAs'] ?? null;

            return $view !== null && $view['expiresAt'] > $now ? $view : null;
        });
    }

    public function setViewAs(#[\SensitiveParameter] string $token, ?int $userId, int $now): bool
    {
        return $this->update(function (array &$state) use ($token, $userId, $now): bool {
            $sessions = self::activeSessions($state, $now);
            $id = hash('sha256', $token);
            if (! isset($sessions[$id])) {
                return false;
            }
            if ($userId === null) {
                unset($sessions[$id]['viewAs']);
            } else {
                $sessions[$id]['viewAs'] = ['userId' => $userId, 'expiresAt' => min($now + 300, $sessions[$id]['created'] + self::MAX_SECONDS)];
            }
            $state['sessions'] = $sessions;

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, array{created: int, lastActivity: int, viewAs?: array{userId: int, expiresAt: int}}>
     */
    private static function activeSessions(array $state, int $now): array
    {
        $sessions = $state['sessions'] ?? [];
        if (! is_array($sessions)) {
            throw new RuntimeException('Developer session storage could not be read.');
        }

        $active = [];
        foreach ($sessions as $id => $session) {
            if (! is_string($id) || ! is_array($session) || ! is_int($session['created'] ?? null) || ! is_int($session['lastActivity'] ?? null)) {
                throw new RuntimeException('Developer session storage could not be read.');
            }
            if ($session['created'] <= $session['lastActivity'] && $session['lastActivity'] <= $now
                && $now - $session['lastActivity'] < self::IDLE_SECONDS && $now - $session['created'] < self::MAX_SECONDS) {
                $active[$id] = ['created' => $session['created'], 'lastActivity' => $session['lastActivity']];
                $view = $session['viewAs'] ?? null;
                if (is_array($view) && is_int($view['userId'] ?? null) && is_int($view['expiresAt'] ?? null)) {
                    $active[$id]['viewAs'] = ['userId' => $view['userId'], 'expiresAt' => $view['expiresAt']];
                }
            }
        }

        return $active;
    }

    private function replace(string $path, string $contents): void
    {
        $temporary = $this->directory.'/sessions-'.bin2hex(random_bytes(16)).'.tmp';
        $stream = @fopen($temporary, 'xb');
        if ($stream === false) {
            throw new RuntimeException('Could not prepare developer session storage.');
        }

        try {
            try {
                if (fwrite($stream, $contents) !== strlen($contents) || ! fsync($stream)) {
                    throw new RuntimeException('Could not write developer session storage.');
                }
            } finally {
                fclose($stream);
            }
            if (! @rename($temporary, $path)) {
                throw new RuntimeException('Could not save developer session storage.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}

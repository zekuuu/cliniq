<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Models\User;
use App\Shared\Http\Middleware\FixedSessionLifetime;
use App\Shared\Http\Middleware\IdleSignOut;
use App\Shared\Support\Row;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Projects session metadata only. Session IDs, cookies and serialized payloads stay server-side. */
final class DeveloperClinicSessions
{
    /** @return array{available: bool, sessions: list<array{signedInAt: int, lastActivityAt: int}>} */
    public function forAccount(User $account): array
    {
        $driver = config()->string('session.driver');
        $guard = Auth::guard('web');
        if (config()->boolean('session.encrypt') || ! in_array($driver, ['database', 'file'], true)) {
            return ['available' => false, 'sessions' => []];
        }
        $now = now()->getTimestamp();
        $sessions = [];
        foreach ($this->payloads($driver, $account->id) as $payload) {
            $attributes = config('session.serialization', 'php') === 'json'
                ? json_decode($payload, true)
                : @unserialize($payload, ['allowed_classes' => false, 'max_depth' => 12]);
            if (! is_array($attributes) || ($attributes[$guard->getName()] ?? null) !== $account->id
                || ($attributes[FixedSessionLifetime::REVOCATION_VERSION] ?? 0) !== ($account->session_revocation_version ?? 0)) {
                continue;
            }
            $signedIn = $attributes[FixedSessionLifetime::KEY] ?? null;
            $last = $attributes[IdleSignOut::LAST] ?? null;
            $limit = $attributes[IdleSignOut::LIMIT] ?? null;
            if (! is_int($signedIn) || ! is_int($last) || ! is_int($limit) || $limit < 1
                || $now - $signedIn >= config()->integer('cliniq.session_days') * 86400 || $now - $last >= $limit * 60) {
                continue;
            }
            $sessions[] = ['signedInAt' => $signedIn, 'lastActivityAt' => $last];
        }
        usort($sessions, static fn (array $a, array $b): int => $b['lastActivityAt'] <=> $a['lastActivityAt']);

        return ['available' => true, 'sessions' => $sessions];
    }

    /** @return iterable<string> */
    private function payloads(string $driver, int $userId): iterable
    {
        if ($driver === 'database') {
            $connection = config('session.connection');
            foreach (DB::connection(is_string($connection) ? $connection : null)
                ->table(config()->string('session.table'))->where('user_id', $userId)->latest('last_activity')->limit(100)->pluck('payload') as $stored) {
                $raw = base64_decode(Row::text($stored), true);
                if ($raw !== false && strlen($raw) <= 65536) {
                    yield $raw;
                }
            }

            return;
        }

        $directory = config()->string('session.files');
        if (! is_dir($directory)) {
            return;
        }
        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
            if (! $file instanceof \SplFileInfo || ! $file->isFile() || $file->isLink() || $file->getSize() > 65536 || preg_match('/\A[A-Za-z0-9]{40}\z/', $file->getFilename()) !== 1) {
                continue;
            }
            $payload = @file_get_contents($file->getPathname(), length: 65537);
            if (is_string($payload) && strlen($payload) <= 65536) {
                yield $payload;
            }
        }
    }
}

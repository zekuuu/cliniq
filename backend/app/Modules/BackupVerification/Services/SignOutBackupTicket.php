<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SignOutBackupTicket
{
    public static function reference(): string
    {
        return implode('-', str_split(bin2hex(random_bytes(8)), 4));
    }

    public static function issue(string $reference): ?string
    {
        $ticket = bin2hex(random_bytes(32));

        return Cache::store('file')->put(self::key($ticket), $reference, now()->addMinutes(5)) ? $ticket : null;
    }

    public static function claim(#[\SensitiveParameter] string $ticket): ?string
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $ticket) !== 1) {
            return null;
        }
        $key = self::key($ticket);
        $store = Cache::store('file');
        $provider = $store->getStore();
        if (! $provider instanceof LockProvider) {
            return null;
        }
        $lock = $provider->lock($key.':claim', 15);
        if (! $lock->get()) {
            return null;
        }
        try {
            $reference = $store->get($key);
            if (! is_string($reference) || preg_match('/\A[a-f0-9]{4}(?:-[a-f0-9]{4}){3}\z/', $reference) !== 1 || ! $store->forget($key)) {
                return null;
            }

            return DB::table('audit_logs')->where('action_type', 'logout')->whereNotNull('actor_user_id')
                ->where('summary', 'Logout reference '.$reference)->exists() ? $reference : null;
        } finally {
            $lock->release();
        }
    }

    private static function key(#[\SensitiveParameter] string $ticket): string
    {
        return 'cliniq:signout-backup:'.hash('sha256', DB::connection()->getDatabaseName().':'.$ticket);
    }
}

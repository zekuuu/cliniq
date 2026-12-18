<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Illuminate\Support\Facades\Process;
use Throwable;

final class WindowsOperator
{
    public static function identity(): string
    {
        $account = self::account((getenv('SystemRoot') ?: 'C:\Windows').'\System32\whoami.exe');
        if ($account === null) {
            return 'Windows account unavailable';
        }

        $name = preg_replace('/[^\p{L}\p{N} ._\\\\-]/u', '?', $account['name']) ?? '';
        if ($name === '' || preg_match('/\d{12}/', $name) === 1) {
            return $account['sid'];
        }

        return mb_substr($name, 0, 60).' ('.$account['sid'].')';
    }

    public static function sid(): ?string
    {
        // This result authorizes provisioning, so it uses the clinic PC's fixed system executable.
        return self::account('C:\Windows\System32\whoami.exe')['sid'] ?? null;
    }

    /** @return array{name: string, sid: string}|null */
    private static function account(string $executable): ?array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        try {
            $result = Process::timeout(5)->run([$executable, '/user', '/fo', 'csv', '/nh']);
            if ($result->successful()) {
                [$name, $sid] = array_pad(str_getcsv(trim($result->output()), ',', '"', ''), 2, null);
                if (is_string($name) && is_string($sid) && preg_match('/\AS-1-\d{1,10}(?:-\d{1,10}){1,15}\z/', $sid) === 1) {
                    return ['name' => $name, 'sid' => $sid];
                }
            }
        } catch (Throwable) {
            // The command can finish even if Windows cannot identify the operator for the audit.
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Illuminate\Support\Facades\Process;
use Throwable;

final class WindowsOperator
{
    public static function identity(): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return 'Windows account unavailable';
        }

        try {
            $exe = (getenv('SystemRoot') ?: 'C:\Windows').'\System32\whoami.exe';
            $result = Process::timeout(5)->run([$exe, '/user', '/fo', 'csv', '/nh']);
            if ($result->successful()) {
                [$name, $sid] = array_pad(str_getcsv(trim($result->output()), ',', '"', ''), 2, null);
                if (is_string($name) && is_string($sid) && preg_match('/\AS-1-\d{1,10}(?:-\d{1,10}){1,15}\z/', $sid) === 1) {
                    $name = preg_replace('/[^\p{L}\p{N} ._\\\\-]/u', '?', $name) ?? '';
                    if ($name === '' || preg_match('/\d{12}/', $name) === 1) {
                        return $sid;
                    }

                    return mb_substr($name, 0, 60).' ('.$sid.')';
                }
            }
        } catch (Throwable) {
            // The command can finish even if Windows cannot identify the operator for the audit.
        }

        return 'Windows account unavailable';
    }
}

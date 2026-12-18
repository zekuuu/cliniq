<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsOperator;
use RuntimeException;

/** Key provisioning checks the Windows account running the local command. */
final class DeveloperKeyOperator
{
    public static function requireDesignatedAccount(string $designatedSid): void
    {
        if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Windows' || $designatedSid === '') {
            throw new RuntimeException('Run developer key setup as the designated Windows account on the clinic PC.');
        }

        $sid = WindowsOperator::sid();
        if ($sid === null || ! hash_equals($designatedSid, $sid)) {
            throw new RuntimeException('Run developer key setup as the designated Windows account on the clinic PC.');
        }
    }
}

<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperKeyOperator;
use App\Modules\BackupVerification\Services\WindowsOperator;
use Illuminate\Support\Facades\Process;

it('allows key operations only for the configured Windows account SID', function (): void {
    if (PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('CLINIQ provisions developer keys on Windows.');
    }

    $sid = 'S-1-5-21-1-2-3-1001';
    Process::fake(['*whoami.exe*' => Process::result(output: '"CLINIC\Developer","'.$sid.'"')]);

    DeveloperKeyOperator::requireDesignatedAccount($sid);

    expect(WindowsOperator::identity())->toBe('CLINIC\Developer ('.$sid.')')
        ->and(fn () => DeveloperKeyOperator::requireDesignatedAccount('S-1-5-21-1-2-3-1002'))->toThrow(RuntimeException::class)
        ->and(fn () => DeveloperKeyOperator::requireDesignatedAccount(''))->toThrow(RuntimeException::class);
});

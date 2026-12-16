<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Commands;

use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Throwable;

final class SecurityCheckCommand extends Command
{
    protected $signature = 'cliniq:security-check';

    protected $description = 'Check Windows disk protection, the public backup key and the scheduled task';

    public function handle(BackupKeys $keys): int
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->warn('Run this readiness check on the Windows clinic PC.');

            return self::FAILURE;
        }

        $paths = [
            'Windows system drive' => getenv('SystemDrive') ?: '',
            'CLINIQ storage drive' => realpath(storage_path()) ?: storage_path(),
        ];
        $protection = [];
        $ready = true;
        foreach ($paths as $label => $path) {
            if (preg_match('/\A([A-Z]:)(?:[\\\\\/]|\z)/i', $path, $match) !== 1) {
                $this->warn('UNKNOWN '.$label.' drive letter unavailable.');
                $ready = false;

                continue;
            }
            $drive = strtoupper($match[1]);
            $status = $protection[$drive] ??= $this->protectionStatus($drive);
            $this->line($status.' '.$label.' ('.$drive.')');
            $ready = $ready && $status === 'PASS protection on';
        }
        $this->line('Verify the MariaDB data drive separately if it uses a different volume.');

        try {
            $key = $keys->installed();
            $this->line($key === null ? 'CHECK public backup key missing' : 'PASS public backup key installed');
            $ready = $ready && $key !== null;
        } catch (BackupFormatException) {
            $this->warn('CHECK public backup key unreadable or invalid');
            $ready = false;
        }
        if (config()->boolean('cliniq.enforce_windows_backup_permissions')) {
            foreach (['backup-work', 'restore-work'] as $folder) {
                try {
                    WindowsBackupPermissions::requirePrivateDirectory(storage_path('app/'.$folder));
                    $this->line('PASS NTFS access rules for '.$folder);
                } catch (BackupFormatException $e) {
                    $this->warn('CHECK '.$e->getMessage());
                    $ready = false;
                }
            }
        } else {
            $this->line('CHECK automatic Windows backup permissions check is off. Verify the handover folders manually.');
        }

        $task = $this->probe(<<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $tasks = Get-ScheduledTask -TaskPath '\'
            $task = $tasks | Where-Object TaskName -eq 'CLINIQ Scheduler'
            if ($null -eq $task) { 'Missing' } else { [string] $task.State }
            POWERSHELL);
        $this->line(match ($task) {
            'Ready', 'Running', 'Queued' => 'PASS CLINIQ Scheduler task '.$task,
            'Disabled' => 'CHECK CLINIQ Scheduler task disabled',
            'Missing' => 'CHECK CLINIQ Scheduler task missing',
            default => 'UNKNOWN CLINIQ Scheduler task. Ask IT to verify it in Windows Task Scheduler with an account that can inspect the task.',
        });

        return $ready && in_array($task, ['Ready', 'Running', 'Queued'], true) ? self::SUCCESS : self::FAILURE;
    }

    private function protectionStatus(string $drive): string
    {
        $status = $this->probe(<<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $volume = Get-CimInstance -Namespace 'root/CIMV2/Security/MicrosoftVolumeEncryption' -ClassName Win32_EncryptableVolume -Filter "DriveLetter = '$($env:CLINIQ_READINESS_DRIVE)'"
            if ($null -eq $volume) { 'Unavailable'; exit }
            $status = Invoke-CimMethod -InputObject $volume -MethodName GetProtectionStatus
            if ($status.ReturnValue -eq 0) { $status.ProtectionStatus }
            POWERSHELL, ['CLINIQ_READINESS_DRIVE' => $drive]);

        return match ($status) {
            '1' => 'PASS protection on',
            '0' => 'CHECK protection off',
            default => 'UNKNOWN protection. Ask IT to verify BitLocker or Device Encryption with administrator access.',
        };
    }

    /** @param array<string, string> $env */
    private function probe(string $script, array $env = []): ?string
    {
        $powershell = (getenv('SystemRoot') ?: 'C:\Windows').'\System32\WindowsPowerShell\v1.0\powershell.exe';
        try {
            $result = Process::timeout(15)->env($env)->run([$powershell, '-NoProfile', '-NonInteractive', '-Command', $script]);

            return $result->successful() ? trim($result->output()) : null;
        } catch (Throwable) {
            return null;
        }
    }
}

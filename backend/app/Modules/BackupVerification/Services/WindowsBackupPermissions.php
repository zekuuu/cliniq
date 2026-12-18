<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Illuminate\Support\Facades\Process;
use Throwable;

final class WindowsBackupPermissions
{
    public const ERROR_PREFIX = 'Windows backup permissions';

    public static function requirePrivateDirectory(string $path): void
    {
        if (! config()->boolean('cliniq.enforce_windows_backup_permissions')) {
            return;
        }

        self::requireRestrictedDirectory($path, config()->string('cliniq.windows_backup_trusted_sids'));
    }

    public static function requireRestrictedDirectory(string $path, string $trustedSids, bool $removable = false): void
    {
        $trusted = preg_split('/\s*,\s*/', trim($trustedSids), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $broad = ['S-1-1-0', 'S-1-5-4', 'S-1-5-11', 'S-1-5-32-545', 'S-1-5-32-546'];
        if (PHP_OS_FAMILY !== 'Windows' || $trusted === [] || array_intersect($broad, $trusted) !== []
            || array_any($trusted, static fn (string $sid): bool => preg_match('/\AS-1-\d{1,10}(?:-\d{1,10}){1,15}\z/', $sid) !== 1)) {
            throw new BackupFormatException(self::ERROR_PREFIX.' require an approved Windows account SID list.');
        }

        $script = <<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $path = $env:CLINIQ_CHECK_PRIVATE_DIRECTORY
            $trusted = @('S-1-5-18', 'S-1-5-32-544') + ($env:CLINIQ_CHECK_TRUSTED_SIDS -split ',')
            if ($path -notmatch '^[A-Za-z]:[\\/]') { exit 1 }
            $directory = Get-Item -LiteralPath $path -Force
            if (-not $directory.PSIsContainer) { exit 1 }
            $volume = [IO.DriveInfo]::new($directory.FullName.Substring(0, 2))
            if ($volume.DriveType -notin @([IO.DriveType]::Fixed, [IO.DriveType]::Removable) -or $volume.DriveFormat -ne 'NTFS') { exit 1 }
            if ($env:CLINIQ_CHECK_REMOVABLE -eq '1' -and $volume.DriveType -ne [IO.DriveType]::Removable) { exit 1 }
            for ($parent = $directory; $null -ne $parent; $parent = $parent.Parent) {
                if ($parent.Attributes -band [IO.FileAttributes]::ReparsePoint) { exit 1 }
            }
            $acl = Get-Acl -LiteralPath $directory.FullName
            $descriptor = [Security.AccessControl.RawSecurityDescriptor]::new($acl.GetSecurityDescriptorBinaryForm(), 0)
            if ($null -eq $descriptor.DiscretionaryAcl) { exit 1 }
            if ($trusted -notcontains $acl.GetOwner([Security.Principal.SecurityIdentifier]).Value) { exit 1 }
            $rules = $acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier])
            foreach ($rule in $rules) {
                if ($rule.AccessControlType -eq 'Allow' -and $trusted -notcontains $rule.IdentityReference.Value) { exit 1 }
            }
            'verified'
            POWERSHELL;

        try {
            $powershell = (getenv('SystemRoot') ?: 'C:\Windows').'\System32\WindowsPowerShell\v1.0\powershell.exe';
            $result = Process::timeout(8)->env([
                'CLINIQ_CHECK_PRIVATE_DIRECTORY' => str_replace('/', '\\', $path),
                'CLINIQ_CHECK_TRUSTED_SIDS' => implode(',', $trusted),
                'CLINIQ_CHECK_REMOVABLE' => $removable ? '1' : '0',
            ])->run([$powershell, '-NoProfile', '-NonInteractive', '-Command', $script]);
            if ($result->successful() && trim($result->output()) === 'verified') {
                return;
            }
        } catch (Throwable) {
            // An unavailable or unreadable security descriptor leaves the directory unverified.
        }

        throw new BackupFormatException(self::ERROR_PREFIX.' could not be verified for '.$path.'. Ask IT to check the NTFS folder and its access rules.');
    }
}

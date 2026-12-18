<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/** Local setup only. All paths and SIDs are passed as data to fixed PowerShell scripts. */
final class WindowsDeveloperSetup
{
    public function requireElevated(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || PHP_SAPI !== 'cli') {
            throw new RuntimeException('Run this setup in an elevated PowerShell on the Windows clinic PC.');
        }
        $output = $this->run(<<<'POWERSHELL'
            $principal = [Security.Principal.WindowsPrincipal]::new([Security.Principal.WindowsIdentity]::GetCurrent())
            if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) { exit 1 }
            'verified'
            POWERSHELL);
        if ($output !== 'verified') {
            throw new RuntimeException('Run PowerShell as administrator using the designated Windows account.');
        }
    }

    /** @return array<string, string> SID => account name */
    public function apacheAccounts(): array
    {
        $output = $this->run(<<<'POWERSHELL'
            $accounts = foreach ($process in Get-CimInstance Win32_Process -Filter "Name = 'httpd.exe'") {
                $sid = Invoke-CimMethod -InputObject $process -MethodName GetOwnerSid
                if ($sid.ReturnValue -eq 0) {
                    $name = [Security.Principal.SecurityIdentifier]::new($sid.Sid).Translate([Security.Principal.NTAccount]).Value
                    [PSCustomObject]@{ sid = $sid.Sid; name = $name }
                }
            }
            ConvertTo-Json -InputObject @($accounts) -Compress
            POWERSHELL);

        return self::accounts($output);
    }

    /** @return array<string, string> SID => account name */
    public function localAccounts(): array
    {
        $output = $this->run(<<<'POWERSHELL'
            $accounts = @(Get-CimInstance Win32_UserAccount -Filter 'LocalAccount = TRUE AND Disabled = FALSE' | ForEach-Object {
                [PSCustomObject]@{ sid = $_.SID; name = "$($_.Domain)\$($_.Name)" }
            })
            ConvertTo-Json -InputObject $accounts -Compress
            POWERSHELL);

        return self::accounts($output);
    }

    /** @return list<string> */
    public function usbDrives(): array
    {
        $output = $this->run(<<<'POWERSHELL'
            $drives = @([IO.DriveInfo]::GetDrives() | Where-Object { $_.IsReady -and $_.DriveType -eq [IO.DriveType]::Removable -and $_.DriveFormat -eq 'NTFS' } | ForEach-Object { $_.Name })
            ConvertTo-Json -InputObject $drives -Compress
            POWERSHELL);
        $drives = json_decode($output, true);

        return is_array($drives) ? array_values(array_filter($drives, static fn (mixed $drive): bool => is_string($drive) && preg_match('/\A[A-Z]:\\\\\z/i', $drive) === 1)) : [];
    }

    public function prepareDirectory(string $path, ?string $operator, ?string $apache, bool $apacheWrites = false, bool $removable = false, bool $operatorWrites = true): void
    {
        $path = str_replace('/', '\\', $path);
        $trusted = implode(',', array_filter([$operator, $apache]));
        if (preg_match('/\A[A-Za-z]:\\\\[^\x00-\x1f:<>"|?*]+\z/', $path) !== 1
            || preg_match('/(?:^|\\\\)\.{1,2}(?:\\\\|$)/', $path) === 1
            || ($operator !== null && ! DeveloperDeploymentSettings::validSid($operator))
            || ($apache !== null && ! DeveloperDeploymentSettings::validSid($apache))) {
            throw new RuntimeException('Choose a dedicated local folder and valid Windows accounts.');
        }

        // Preserve existing protected directories, especially keys, journal, and readers.
        if (is_dir($path)) {
            try {
                WindowsBackupPermissions::requireRestrictedDirectory($path, $trusted, $removable);

                return;
            } catch (RuntimeException) {
                // The script below only prepares a new or empty directory; it never rewrites existing files.
            }
        }

        $result = $this->run(<<<'POWERSHELL'
            $path = $env:CLINIQ_SETUP_DIRECTORY
            $volume = [IO.DriveInfo]::new($path.Substring(0, 2))
            if ($volume.DriveType -notin @([IO.DriveType]::Fixed, [IO.DriveType]::Removable) -or $volume.DriveFormat -ne 'NTFS') { exit 1 }
            if ($env:CLINIQ_SETUP_REMOVABLE -eq '1' -and $volume.DriveType -ne [IO.DriveType]::Removable) { exit 1 }
            $directory = [IO.DirectoryInfo]::new($path)
            for ($parent = $directory; $null -ne $parent; $parent = $parent.Parent) {
                if ($parent.Exists -and ($parent.Attributes -band [IO.FileAttributes]::ReparsePoint)) { exit 1 }
            }
            if ([IO.File]::Exists($path)) { exit 1 }
            if ($directory.Exists -and @(Get-ChildItem -LiteralPath $path -Force).Count -gt 0) { exit 1 }
            if ($env:CLINIQ_SETUP_REMOVABLE -eq '1' -and -not $directory.Parent.Exists) { exit 1 }
            $rights = @{ 'S-1-5-18' = 'FullControl'; 'S-1-5-32-544' = 'FullControl' }
            if ($env:CLINIQ_SETUP_OPERATOR -and -not $rights.ContainsKey($env:CLINIQ_SETUP_OPERATOR)) {
                $rights[$env:CLINIQ_SETUP_OPERATOR] = if ($env:CLINIQ_SETUP_OPERATOR_WRITES -eq '1') { 'FullControl' } else { 'ReadAndExecute' }
            }
            if ($env:CLINIQ_SETUP_APACHE -and -not $rights.ContainsKey($env:CLINIQ_SETUP_APACHE)) {
                $rights[$env:CLINIQ_SETUP_APACHE] = if ($env:CLINIQ_SETUP_APACHE_WRITES -eq '1') { 'Modify' } else { 'ReadAndExecute' }
            }
            $acl = [Security.AccessControl.DirectorySecurity]::new()
            $acl.SetAccessRuleProtection($true, $false)
            $owner = if ($env:CLINIQ_SETUP_REMOVABLE -eq '1') { $env:CLINIQ_SETUP_OPERATOR } else { 'S-1-5-32-544' }
            $acl.SetOwner([Security.Principal.SecurityIdentifier]::new($owner))
            foreach ($sid in $rights.Keys) {
                $rule = [Security.AccessControl.FileSystemAccessRule]::new([Security.Principal.SecurityIdentifier]::new($sid), $rights[$sid], 'ContainerInherit,ObjectInherit', 'None', 'Allow')
                $acl.AddAccessRule($rule)
            }
            if ($directory.Exists) { Set-Acl -LiteralPath $path -AclObject $acl }
            else { [void][IO.Directory]::CreateDirectory($path, $acl) }
            'verified'
            POWERSHELL, [
            'CLINIQ_SETUP_DIRECTORY' => $path,
            'CLINIQ_SETUP_OPERATOR' => $operator ?? '',
            'CLINIQ_SETUP_APACHE' => $apache ?? '',
            'CLINIQ_SETUP_APACHE_WRITES' => $apacheWrites ? '1' : '0',
            'CLINIQ_SETUP_OPERATOR_WRITES' => $operatorWrites ? '1' : '0',
            'CLINIQ_SETUP_REMOVABLE' => $removable ? '1' : '0',
        ]);
        if ($result !== 'verified') {
            throw new RuntimeException('Could not protect the selected folder. Choose a new or empty local NTFS folder with an existing parent on the USB.');
        }
        WindowsBackupPermissions::requireRestrictedDirectory($path, $trusted, $removable);
    }

    /** @param array<string, string> $environment */
    private function run(string $script, array $environment = []): string
    {
        $result = Process::timeout(15)->env($environment)->run([
            'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe', '-NoProfile', '-NonInteractive', '-Command',
            '$ErrorActionPreference = \'Stop\'; '.$script,
        ]);

        return $result->successful() ? trim($result->output()) : '';
    }

    /** @return array<string, string> */
    private static function accounts(string $output): array
    {
        $accounts = [];
        $rows = json_decode($output, true);
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && is_string($row['sid'] ?? null) && DeveloperDeploymentSettings::validSid($row['sid']) && is_string($row['name'] ?? null)) {
                $accounts[$row['sid']] = $row['name'];
            }
        }

        return $accounts;
    }
}

<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupService;
use App\Modules\BackupVerification\Services\RestoreFiles;
use App\Shared\Support\Row;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

final class DeveloperRestoreArchives
{
    /** @return list<array{id: int, name: string, sizeBytes: int, fingerprint: string|null}> */
    public function list(): array
    {
        $rows = DB::table('backup_logs')->where('status', 'ok')->where('encrypted', true)->latest('ran_at')
            ->limit(100)->get(['id', 'file_name', 'file_size_bytes', 'key_fingerprint']);
        $archives = [];
        foreach ($rows as $row) {
            $name = Row::str($row, 'file_name') ?? '';
            if (self::validName($name)) {
                $archives[] = [
                    'id' => Row::int($row, 'id') ?? 0,
                    'name' => $name,
                    'sizeBytes' => Row::int($row, 'file_size_bytes') ?? 0,
                    'fingerprint' => Row::str($row, 'key_fingerprint'),
                ];
            }
        }

        return $archives;
    }

    public function find(int $id): string
    {
        $backup = DB::table('backup_logs')->where('id', $id)->where('status', 'ok')->where('encrypted', true)->first();
        $name = $backup === null ? '' : (Row::str($backup, 'file_name') ?? '');
        if ($backup === null || ! self::validName($name)) {
            throw new BackupFormatException('Select a known encrypted backup.');
        }

        $at = CarbonImmutable::parse((string) Row::str($backup, 'ran_at'));
        $locations = DB::table('backup_location_results as r')->join('backup_locations as l', 'l.id', '=', 'r.backup_location_id')
            ->where('r.backup_log_id', $id)->where('r.status', 'ok')->pluck('l.path');
        foreach ($locations as $location) {
            $directory = realpath(BackupService::backupFolder(Row::text($location), $at));
            if ($directory === false) {
                continue;
            }
            $candidate = $directory.DIRECTORY_SEPARATOR.$name;
            if (is_file($candidate) && ! is_link($candidate) && realpath($candidate) === $candidate
                && BackupArchive::requiredFingerprint($candidate) === Row::str($backup, 'key_fingerprint')) {
                return $candidate;
            }
        }

        throw new BackupFormatException('The encrypted backup is unavailable. Connect one of its recorded backup drives.');
    }

    public function localPath(string $path): string
    {
        $path = str_replace('/', '\\', $path);
        $error = 'Choose an existing encrypted CLINIQ archive on a local fixed or removable drive.';
        if (PHP_OS_FAMILY !== 'Windows' || preg_match('/\A[A-Za-z]:\\\\[^\x00-\x1f:<>"|?*]+\z/', $path) !== 1
            || preg_match('/(?:^|\\\\)\.{1,2}(?:\\\\|$)/', $path) === 1 || ! self::validName(basename($path))) {
            throw new BackupFormatException($error);
        }

        // Reject mapped network volumes and every reparse point, even if realpath resolves it.
        $script = <<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $path = $env:CLINIQ_ARCHIVE_PATH
            $volume = [IO.DriveInfo]::new($path.Substring(0, 2))
            if ($volume.DriveType -notin @([IO.DriveType]::Fixed, [IO.DriveType]::Removable)) { exit 1 }
            $item = Get-Item -LiteralPath $path -Force
            if ($item.PSIsContainer -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { exit 1 }
            for ($parent = $item.Directory; $null -ne $parent; $parent = $parent.Parent) {
                if ($parent.Attributes -band [IO.FileAttributes]::ReparsePoint) { exit 1 }
            }
            'verified'
            POWERSHELL;
        try {
            $powershell = (getenv('SystemRoot') ?: 'C:\\Windows').'\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
            $result = Process::timeout(8)->env(['CLINIQ_ARCHIVE_PATH' => $path])->run([$powershell, '-NoProfile', '-NonInteractive', '-Command', $script]);
            if (! $result->successful() || trim($result->output()) !== 'verified') {
                throw new BackupFormatException($error);
            }
        } catch (\Throwable) {
            throw new BackupFormatException($error);
        }
        $resolved = realpath($path);
        if ($resolved === false || ! is_file($resolved) || ! is_readable($resolved) || is_link($path)
            || strcasecmp($resolved, $path) !== 0) {
            throw new BackupFormatException($error);
        }
        RestoreFiles::fingerprint($resolved);

        return $resolved;
    }

    private static function validName(string $name): bool
    {
        return preg_match('/\Acliniq-\d{4}-\d{2}-\d{2}_at_\d{2}-\d{2}(?:-\d+)?\.zip\.enc\z/', $name) === 1;
    }
}

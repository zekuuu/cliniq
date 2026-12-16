<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use DateTimeImmutable;
use ZipArchive;

final class RestoreFiles
{
    private const MANIFEST_LIMIT = 16_384;

    public static function workspace(string $root): string
    {
        if (is_link($root) || (! is_dir($root) && ! @mkdir($root, 0700, true) && ! is_dir($root))) {
            throw new BackupFormatException('The restore work folder could not be created in app storage.');
        }
        $work = $root.DIRECTORY_SEPARATOR.bin2hex(random_bytes(16));
        if (! @mkdir($work, 0700)) {
            throw new BackupFormatException('The restore work folder could not be created in app storage.');
        }

        return $work;
    }

    public static function cleanup(string $work): void
    {
        foreach (['client.cnf', 'cliniq.sql', 'backup.zip'] as $name) {
            $path = $work.DIRECTORY_SEPARATOR.$name;
            if (is_file($path) || is_link($path)) {
                @unlink($path);
            }
        }
        if (! @rmdir($work)) {
            throw new BackupFormatException('The restore work folder could not be fully cleaned. Ask IT to remove the private files in '.$work.'.');
        }
    }

    /** Leave space for the decrypted ZIP and for MariaDB to start writing the imported tables. */
    public static function expansionLimit(int $encryptedSize, float|false $available): int
    {
        if ($encryptedSize < 1 || $available === false || $available / 3 < $encryptedSize) {
            throw new BackupFormatException('There is not enough free disk space in the restore work folder. Free at least three times the backup file size.');
        }

        return (int) min(4_294_967_296, ($available - $encryptedSize) / 2);
    }

    public static function fingerprint(string $source): string
    {
        $fingerprint = BackupArchive::requiredFingerprint($source);
        if (preg_match('/\Acliniq-\d{4}-\d{2}-\d{2}_at_\d{2}-\d{2}(?:-\d+)?\.zip\.enc\z/', basename($source)) !== 1) {
            throw new BackupFormatException('The backup filename must look like cliniq-YYYY-MM-DD_at_HH-mm.zip.enc, with an optional numeric suffix.');
        }

        return $fingerprint;
    }

    /**
     * mysqldump writes each CREATE and INSERT at the beginning of a line.
     * Read a bounded prefix even when a single extended INSERT spans megabytes.
     *
     * @return array<string, bool> Table names and whether the dump contains rows.
     */
    public static function tables(string $dump): array
    {
        $input = @fopen($dump, 'rb');
        if ($input === false) {
            throw new BackupFormatException('The backup SQL file could not be read.');
        }
        $tables = [];
        try {
            $startOfLine = true;
            while (($chunk = fgets($input, 8192)) !== false) {
                if ($startOfLine && preg_match('/\ACREATE TABLE `([a-zA-Z0-9_]+)` \(/', $chunk, $match) === 1) {
                    $tables[$match[1]] = false;
                }
                if ($startOfLine && preg_match('/\AINSERT INTO `([a-zA-Z0-9_]+)` VALUES /', $chunk, $match) === 1
                    && array_key_exists($match[1], $tables)) {
                    $tables[$match[1]] = true;
                }
                $startOfLine = str_ends_with($chunk, "\n");
            }
            if (! feof($input) || $tables === []) {
                throw new BackupFormatException('The backup SQL file does not contain a readable CLINIQ table dump.');
            }

            return $tables;
        } finally {
            fclose($input);
        }
    }

    /** Extract only the verified dump. Return the backup date from the manifest. */
    public static function extract(string $archive, string $dump, int $limit): string
    {
        $zip = new ZipArchive;
        if (@$zip->open($archive, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new BackupFormatException('The decrypted backup is not a valid ZIP.');
        }

        try {
            $names = [];
            for ($index = 0; $index < min($zip->numFiles, 3); $index++) {
                $names[] = $zip->getNameIndex($index, ZipArchive::FL_UNCHANGED);
            }
            sort($names);
            if ($names !== ['cliniq.sql', 'manifest.json']) {
                throw new BackupFormatException('The backup ZIP contains unexpected filenames. It must contain only cliniq.sql and manifest.json.');
            }
            $database = $zip->statName('cliniq.sql', ZipArchive::FL_UNCHANGED);
            $manifest = $zip->statName('manifest.json', ZipArchive::FL_UNCHANGED);
            if ($database === false || $manifest === false || $database['size'] < 1 || $database['size'] > $limit
                || $manifest['size'] < 1 || $manifest['size'] > self::MANIFEST_LIMIT) {
                throw new BackupFormatException('The backup ZIP has an unsafe expanded size or there is not enough disk space.');
            }

            $contents = $zip->getFromName('manifest.json', self::MANIFEST_LIMIT + 1);
            $metadata = is_string($contents) ? json_decode($contents, true, 16) : null;
            $details = is_array($metadata) ? ($metadata['database'] ?? null) : null;
            $createdAt = is_array($metadata) ? ($metadata['createdAt'] ?? null) : null;
            $checksum = is_array($details) ? ($details['sha256'] ?? null) : null;
            $date = is_string($createdAt) ? DateTimeImmutable::createFromFormat(DATE_ATOM, $createdAt) : false;
            if (! is_array($metadata) || ($metadata['app'] ?? null) !== 'CLINIQ'
                || ! is_string($metadata['version'] ?? null) || $date === false || $date->format(DATE_ATOM) !== $createdAt
                || ! is_array($details) || ($details['file'] ?? null) !== 'cliniq.sql'
                || ! is_string($checksum) || preg_match('/\A[a-f0-9]{64}\z/', $checksum) !== 1) {
                throw new BackupFormatException('The backup manifest is missing or invalid.');
            }
            self::copyDump($zip, $dump, $database['size'], $checksum);

            return $createdAt;
        } finally {
            $zip->close();
        }
    }

    private static function copyDump(ZipArchive $zip, string $dump, int $size, string $checksum): void
    {
        $input = @$zip->getStream('cliniq.sql');
        if ($input === false) {
            throw new BackupFormatException('The backup SQL file could not be read.');
        }
        $output = @fopen($dump, 'xb');
        if ($output === false) {
            fclose($input);
            throw new BackupFormatException('The SQL output file already exists or could not be created.');
        }
        @chmod($dump, 0600);
        $done = false;
        try {
            if (@stream_copy_to_stream($input, $output, $size + 1) !== $size || ! fflush($output)) {
                throw new BackupFormatException('The backup SQL file could not be extracted at its declared size.');
            }
            $actual = @hash_file('sha256', $dump);
            if (! is_string($actual) || ! hash_equals($checksum, $actual)) {
                throw new BackupFormatException('The backup SQL checksum does not match the manifest.');
            }
            $done = true;
        } finally {
            fclose($input);
            fclose($output);
            if (! $done) {
                @unlink($dump);
            }
        }
    }
}

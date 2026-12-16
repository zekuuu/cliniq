<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

/** File format shared with the portable scripts/decrypt-backup.php. */
final class BackupKeyFile
{
    public const PUBLIC_HEADER = "CLINIQ BACKUP PUBLIC KEY v1\n";

    public const PRIVATE_HEADER = "CLINIQ BACKUP PRIVATE KEY v1\n";

    public static function read(string $path, string $header, string $message): string
    {
        $contents = is_file($path) ? @file_get_contents($path, length: 128) : false;
        if (! is_string($contents)) {
            throw new BackupFormatException($header === self::PRIVATE_HEADER
                ? 'The CLINIQ backup private key file could not be opened. Check the path and make sure its drive is connected.'
                : $message);
        }
        try {
            if (! str_starts_with($contents, $header)) {
                throw new BackupFormatException($message);
            }
            $encoded = substr($contents, strlen($header), 44);
            if ($contents !== $header.$encoded."\n") {
                throw new BackupFormatException($message);
            }
            $key = base64_decode($encoded, true);
            if ($key === false || strlen($key) !== 32 || base64_encode($key) !== $encoded || $key === str_repeat("\0", 32)) {
                throw new BackupFormatException($message);
            }

            return $key;
        } finally {
            if (function_exists('sodium_memzero')) {
                sodium_memzero($contents);
                if (isset($encoded)) {
                    sodium_memzero($encoded);
                }
            }
        }
    }
}

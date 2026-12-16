<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use DateTimeImmutable;
use ZipArchive;

// Portable CLI. The codec below comes from backend/app/Modules/BackupVerification/Services/BackupArchive.php.
// Run php scripts/build-decrypt-backup.php after changing the shared sources.

/** @param list<string> $arguments */
function decryptBackup(array $arguments): void
{
    $files = [];
    $output = null;
    $info = false;
    $extract = false;
    foreach ($arguments as $argument) {
        if ($argument === '--info' && ! $info) {
            $info = true;
        } elseif ($argument === '--extract' && ! $extract) {
            $extract = true;
        } elseif (str_starts_with($argument, '--out=') && $output === null) {
            $output = substr($argument, 6);
        } elseif (! str_starts_with($argument, '-') && count($files) < 2) {
            $files[] = $argument;
        } else {
            throw new BackupFormatException('Unknown or repeated argument. Run with --help for usage.');
        }
    }
    if ($files === [] || ($info && ($extract || $output !== null)) || (! $info && count($files) !== 2)) {
        throw new BackupFormatException('Supply the encrypted backup and offline key file, or use --info with only the backup. Run with --help for usage.');
    }
    $source = $files[0];
    $fingerprint = RestoreFiles::fingerprint($source);
    fwrite(STDOUT, 'CLQB format version: 1'.PHP_EOL.'Required backup key fingerprint: '.$fingerprint.PHP_EOL);
    if ($info) {
        return;
    }
    BackupArchive::requireSodium();
    if ($extract && ! class_exists(ZipArchive::class)) {
        throw new BackupFormatException('Extracting cliniq.sql needs PHP zip. Ask IT to enable extension=zip in php.ini.');
    }
    $out = decryptOutputPath($output ?? substr(basename($source), 0, -8).($extract ? '.sql' : '.zip'));
    $limit = null;
    if ($extract) {
        $size = @filesize($source);
        $available = @disk_free_space(dirname($out));
        $limit = RestoreFiles::expansionLimit($size === false ? 0 : $size, $available);
    }
    $secret = BackupKeyFile::read($files[1], BackupKeyFile::PRIVATE_HEADER, 'The file is not a valid CLINIQ backup private key.');
    $temporary = $extract ? dirname($out).DIRECTORY_SEPARATOR.'.cliniq-decrypt-'.bin2hex(random_bytes(16)).'.zip' : null;
    $created = false;
    try {
        BackupArchive::decrypt($source, $temporary ?? $out, $secret);
        if ($temporary !== null && $limit !== null) {
            $created = true;
            RestoreFiles::extract($temporary, $out, $limit);
        }
    } finally {
        sodium_memzero($secret);
        if ($created && $temporary !== null && ! @unlink($temporary)) {
            throw new BackupFormatException('The temporary decrypted ZIP could not be removed. Ask IT to remove '.$temporary.'.');
        }
    }
    fwrite(STDOUT, 'Wrote '.$out.PHP_EOL);
}

function decryptOutputPath(string $path): string
{
    $parent = realpath(dirname($path));
    $name = basename($path);
    if ($parent === false || ! is_dir($parent) || $name === '' || $name !== rtrim($name, ' .')
        || strpbrk($name, '<>:"/\\|?*') !== false || preg_match('/[\x00-\x1f\x7f]/', $name) === 1
        || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9¹²³]|LPT[1-9¹²³])(?:\.|\z)/iu', $name) === 1) {
        throw new BackupFormatException('Choose an existing output folder and a valid new filename.');
    }
    for ($ancestor = $parent; ; $ancestor = dirname($ancestor)) {
        if (strcasecmp(basename($ancestor), '.cliniq') === 0 || is_dir($ancestor.DIRECTORY_SEPARATOR.'.cliniq'.DIRECTORY_SEPARATOR.'backups')) {
            throw new BackupFormatException('Choose an output folder outside the backup locations.');
        }
        if ($ancestor === dirname($ancestor)) {
            break;
        }
    }
    $out = $parent.DIRECTORY_SEPARATOR.$name;
    if (file_exists($out) || is_link($out)) {
        throw new BackupFormatException('The output file already exists. Choose a new filename.');
    }

    return $out;
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}
if (array_slice($argv, 1) === ['--help']) {
    fwrite(STDOUT, 'php decrypt-backup.php <encrypted-file> <private-key-file> [--out=<path>] [--extract]'.PHP_EOL
        .'php decrypt-backup.php <encrypted-file> --info'.PHP_EOL);
    exit(0);
}
try {
    decryptBackup(array_slice($argv, 1));
    exit(0);
} catch (BackupFormatException $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
} catch (\Throwable) {
    fwrite(STDERR, 'The backup could not be opened. Ask IT to check the files and available disk space.'.PHP_EOL);
    exit(1);
}

// BEGIN GENERATED PORTABLE BACKUP CLASSES

final class BackupFormatException extends \RuntimeException {}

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

/**
 * CLQB v1: magic, version, 16-byte fingerprint, sealed data key, stream header, then 1 MiB records.
 * This codec is also bundled in scripts/decrypt-backup.php by scripts/build-decrypt-backup.php.
 */
final class BackupArchive
{
    private const MAGIC = 'CLQB';

    private const VERSION = "\x01";

    private const FINGERPRINT_BYTES = 16;

    private const SEALED_KEY_BYTES = 80;

    private const STREAM_HEADER_BYTES = 24;

    private const CHUNK = 1_048_576;

    public static function requireSodium(): void
    {
        if (! extension_loaded('sodium')) {
            throw new BackupFormatException('Encrypted backups need PHP sodium. On Windows, use C:\xampp\php\php.exe and ask IT to enable extension=sodium in its php.ini.');
        }
    }

    public static function fingerprint(string $publicKey): string
    {
        return substr(hash('sha256', $publicKey), 0, self::FINGERPRINT_BYTES * 2);
    }

    public static function encrypt(string $source, string $destination, string $publicKey): void
    {
        self::requireSodium();
        $key = sodium_crypto_secretstream_xchacha20poly1305_keygen();
        try {
            $sealed = sodium_crypto_box_seal($key, $publicKey);
            [$state, $streamHeader] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            if (! is_string($state) || ! is_string($streamHeader)) {
                throw new BackupFormatException('The encrypted backup could not be started.');
            }
            $header = self::MAGIC.self::VERSION.substr(hash('sha256', $publicKey, true), 0, self::FINGERPRINT_BYTES).$sealed.$streamHeader;
            self::transform($source, $destination, static function ($input, $output) use ($header, &$state): void {
                self::write($output, $header);
                do {
                    $chunk = self::read($input, self::CHUNK);
                    $final = strlen($chunk) < self::CHUNK;
                    $tag = $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                    self::write($output, sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, $header, $tag));
                } while (! $final);
            });
        } finally {
            sodium_memzero($key);
            if (isset($state)) {
                sodium_memzero($state);
            }
        }
    }

    public static function requiredFingerprint(string $source): string
    {
        $input = self::open($source);
        try {
            return self::header($input)['fingerprint'];
        } finally {
            fclose($input);
        }
    }

    public static function decrypt(string $source, string $destination, #[\SensitiveParameter] string $secretKey): void
    {
        self::requireSodium();
        self::transform($source, $destination, static function ($input, $output) use ($secretKey): void {
            [$state, $associatedData] = self::startDecrypt($input, $secretKey);
            try {
                while (! self::decryptChunk($input, $state, $associatedData, $output)) {
                    // Process the next record until the authenticated final record.
                }
            } finally {
                sodium_memzero($state);
            }
        });
    }

    public static function checkFirstBlock(string $source, #[\SensitiveParameter] string $secretKey): void
    {
        self::requireSodium();
        $input = self::open($source);
        try {
            [$state, $associatedData] = self::startDecrypt($input, $secretKey);
            self::decryptChunk($input, $state, $associatedData);
        } finally {
            if (isset($state)) {
                sodium_memzero($state);
            }
            fclose($input);
        }
    }

    /** @param resource $input
     * @return array{string, string}
     */
    private static function startDecrypt($input, #[\SensitiveParameter] string $secretKey): array
    {
        $header = self::header($input);
        $publicKey = sodium_crypto_box_publickey_from_secretkey($secretKey);
        if (! hash_equals($header['fingerprint'], self::fingerprint($publicKey))) {
            throw new BackupFormatException('This backup needs key '.$header['fingerprint'].'. The provided key does not match.');
        }
        $pair = sodium_crypto_box_keypair_from_secretkey_and_publickey($secretKey, $publicKey);
        try {
            $key = sodium_crypto_box_seal_open($header['sealed'], $pair);
            if ($key === false) {
                throw new BackupFormatException('The backup header is damaged.');
            }

            return [sodium_crypto_secretstream_xchacha20poly1305_init_pull($header['stream'], $key), $header['data']];
        } finally {
            sodium_memzero($pair);
            if (is_string($key ?? null)) {
                sodium_memzero($key);
            }
        }
    }

    /** @param resource $input
     * @param  resource|null  $output
     */
    private static function decryptChunk($input, #[\SensitiveParameter] string &$state, string $header, $output = null): bool
    {
        $recordSize = self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
        $record = self::read($input, $recordSize);
        if (strlen($record) < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES) {
            throw new BackupFormatException('The backup file is truncated.');
        }
        $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $record, $header);
        if ($result === false) {
            throw new BackupFormatException(strlen($record) < $recordSize
                ? 'The final backup block is damaged or truncated.'
                : 'The backup file did not pass its integrity check.');
        }
        [$plaintext, $tag] = $result;
        if (! is_string($plaintext)) {
            throw new BackupFormatException('The backup file contains an invalid record.');
        }
        $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
        if ($final ? self::read($input, 1) !== '' : ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE || strlen($record) !== $recordSize)) {
            throw new BackupFormatException('The backup file contains unexpected data.');
        }
        if ($output !== null) {
            self::write($output, $plaintext);
        }

        return $final;
    }

    /** @param resource $input
     * @return array{fingerprint: string, sealed: string, stream: string, data: string}
     */
    private static function header($input): array
    {
        $magic = self::read($input, 4);
        if (in_array($magic, ["PK\x03\x04", "PK\x05\x06"], true)) {
            throw new BackupFormatException('This backup is not encrypted.');
        }
        if ($magic !== self::MAGIC) {
            throw new BackupFormatException('This file does not have a valid CLINIQ backup header.');
        }
        $version = self::read($input, 1);
        if ($version !== '' && $version !== self::VERSION) {
            throw new BackupFormatException('This backup format version is not supported.');
        }
        $fingerprint = self::read($input, self::FINGERPRINT_BYTES);
        $sealed = self::read($input, self::SEALED_KEY_BYTES);
        $stream = self::read($input, self::STREAM_HEADER_BYTES);
        if (strlen($stream) !== self::STREAM_HEADER_BYTES) {
            throw new BackupFormatException('The backup header is truncated.');
        }

        return ['fingerprint' => bin2hex($fingerprint), 'sealed' => $sealed, 'stream' => $stream, 'data' => $magic.$version.$fingerprint.$sealed.$stream];
    }

    /** @return resource */
    private static function open(string $path)
    {
        $handle = is_file($path) ? @fopen($path, 'rb') : false;
        if ($handle === false) {
            throw new BackupFormatException('The backup file could not be opened.');
        }

        return $handle;
    }

    /** @param \Closure(resource, resource): void $transfer */
    private static function transform(string $source, string $destination, \Closure $transfer): void
    {
        $input = self::open($source);
        $output = @fopen($destination, 'xb');
        if ($output === false) {
            fclose($input);
            throw new BackupFormatException('The output file could not be created.');
        }
        @chmod($destination, 0600);
        $done = false;
        try {
            $transfer($input, $output);
            if (! fflush($output)) {
                throw new BackupFormatException('The backup output could not be written.');
            }
            $done = true;
        } finally {
            fclose($input);
            fclose($output);
            if (! $done) {
                @unlink($destination);
            }
        }
    }

    /** @param resource $stream */
    private static function read($stream, int $length): string
    {
        $bytes = @stream_get_contents($stream, $length);
        if ($bytes === false) {
            throw new BackupFormatException('The backup could not be read.');
        }

        return $bytes;
    }

    /** @param resource $stream */
    private static function write($stream, string $bytes): void
    {
        if (fwrite($stream, $bytes) !== strlen($bytes)) {
            throw new BackupFormatException('The backup output could not be written.');
        }
    }
}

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

<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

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

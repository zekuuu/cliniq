<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

final class BackupKeys
{
    private const PUBLIC_HEADER = "CLINIQ BACKUP PUBLIC KEY v1\n";

    private const PRIVATE_HEADER = "CLINIQ BACKUP PRIVATE KEY v1\n";

    private const KEY_BYTES = 32;

    public function installedPath(): string
    {
        return storage_path('app/keys/backup-public.key');
    }

    public function installed(): ?string
    {
        $path = $this->installedPath();
        clearstatcache(true, $path);

        return file_exists($path) || is_link($path) ? self::readPublic($path) : null;
    }

    public function isInstalled(): bool
    {
        try {
            return $this->installed() !== null;
        } catch (BackupFormatException) {
            return false;
        }
    }

    public static function readPublic(string $path): string
    {
        return self::read($path, self::PUBLIC_HEADER, 'The file is not a valid CLINIQ backup public key.');
    }

    public static function readPrivate(string $path): string
    {
        return self::read($path, self::PRIVATE_HEADER, 'The file is not a valid CLINIQ backup private key.');
    }

    /** @param list<string> $backupLocations */
    public function generate(string $privatePath, string $publicPath, array $backupLocations): string
    {
        BackupArchive::requireSodium();
        $privatePath = self::outsideProtectedFolders($privatePath, $backupLocations);
        $publicPath = self::outsideProtectedFolders($publicPath, []);
        $pair = sodium_crypto_box_keypair();
        $secret = sodium_crypto_box_secretkey($pair);
        $public = sodium_crypto_box_publickey($pair);
        try {
            self::create($privatePath, self::PRIVATE_HEADER.base64_encode($secret)."\n");
            try {
                self::create($publicPath, self::PUBLIC_HEADER.base64_encode($public)."\n");
            } catch (BackupFormatException $e) {
                @unlink($privatePath);
                throw $e;
            }

            return BackupArchive::fingerprint($public);
        } finally {
            sodium_memzero($secret);
            sodium_memzero($pair);
        }
    }

    /** @param list<string> $backupLocations */
    public function setup(string $privatePath, array $backupLocations): string
    {
        BackupArchive::requireSodium();
        if (file_exists($this->installedPath()) || is_link($this->installedPath())) {
            throw new BackupFormatException('A backup key is already installed. Use the rotation procedure to replace it.');
        }
        $privatePath = self::outsideProtectedFolders($privatePath, $backupLocations);
        $pair = sodium_crypto_box_keypair();
        $secret = sodium_crypto_box_secretkey($pair);
        $public = sodium_crypto_box_publickey($pair);
        try {
            self::create($privatePath, self::PRIVATE_HEADER.base64_encode($secret)."\n");
            try {
                return $this->install($public, false);
            } catch (BackupFormatException $e) {
                @unlink($privatePath);
                throw $e;
            }
        } finally {
            sodium_memzero($secret);
            sodium_memzero($pair);
        }
    }

    /** The command holds the backup lock during installation and checks the operator's confirmation. */
    public function install(string $publicKey, bool $replace): string
    {
        BackupArchive::requireSodium();
        $path = $this->installedPath();
        $folder = dirname($path);
        if (is_link($path) || is_link($folder)) {
            throw new BackupFormatException('The backup key location must be a regular file and folder.');
        }
        $exists = file_exists($path);
        if ($exists && ! $replace) {
            throw new BackupFormatException('A backup key is already installed. Use --replace to rotate it.');
        }
        try {
            $previous = $this->installed();
        } catch (BackupFormatException) {
            $previous = null;
        }
        try {
            sodium_crypto_box_seal('', $publicKey);
        } catch (\SodiumException) {
            throw new BackupFormatException('The file is not a valid CLINIQ backup public key.');
        }
        if (! is_dir($folder) && ! @mkdir($folder, 0700, true)) {
            throw new BackupFormatException('The backup key folder could not be created.');
        }
        $temp = $path.'.'.bin2hex(random_bytes(12)).'.tmp';
        self::create($temp, self::PUBLIC_HEADER.base64_encode($publicKey)."\n");
        try {
            if ($exists) {
                $old = $previous === null ? 'invalid key file' : BackupArchive::fingerprint($previous);
                $entry = now()->toIso8601String().' Previous backup key '.$old.PHP_EOL;
                if (@file_put_contents($folder.DIRECTORY_SEPARATOR.'backup-key-rotation.log', $entry, FILE_APPEND | LOCK_EX) !== strlen($entry)) {
                    throw new BackupFormatException('The previous key fingerprint could not be recorded.');
                }
            }
            if (! @rename($temp, $path)) {
                throw new BackupFormatException('The public key could not be installed.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }

        return BackupArchive::fingerprint($publicKey);
    }

    /** @param list<string> $backupLocations */
    private static function outsideProtectedFolders(string $path, array $backupLocations): string
    {
        $parent = realpath(dirname($path));
        $name = basename($path);
        if ($path === '' || $parent === false || ! is_dir($parent) || $name === '' || $name !== rtrim($name, ' .')
            || preg_match('/[<>:"\/\\\\|?*\x00-\x1f]/', $name) === 1
            || preg_match('/^(?:CON|PRN|AUX|NUL|COM[0-9¹²³]|LPT[0-9¹²³])(?:\.|$)/iu', $name) === 1) {
            throw new BackupFormatException('Choose an existing folder and a valid new key filename.');
        }
        $candidate = self::canonical($parent);
        foreach ([dirname(base_path()), base_path(), storage_path(), ...$backupLocations] as $folder) {
            $root = self::canonical(realpath($folder) ?: $folder);
            if ($root !== '' && str_starts_with($candidate.'/', $root.'/')) {
                throw new BackupFormatException('Choose a folder outside the repository, app storage and backup locations.');
            }
        }

        return $parent.DIRECTORY_SEPARATOR.$name;
    }

    private static function canonical(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');

        return PHP_OS_FAMILY === 'Windows' ? mb_strtolower($path) : $path;
    }

    private static function read(string $path, string $header, string $message): string
    {
        $contents = is_file($path) ? @file_get_contents($path, length: 128) : false;
        if (! is_string($contents) || ! str_starts_with($contents, $header)) {
            throw new BackupFormatException($message);
        }
        $encoded = substr($contents, strlen($header), 44);
        if ($contents !== $header.$encoded."\n") {
            throw new BackupFormatException($message);
        }
        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== self::KEY_BYTES || base64_encode($key) !== $encoded || $key === str_repeat("\0", self::KEY_BYTES)) {
            throw new BackupFormatException($message);
        }

        return $key;
    }

    private static function create(string $path, #[\SensitiveParameter] string $contents): void
    {
        $file = @fopen($path, 'xb');
        if ($file === false) {
            throw new BackupFormatException('The key file could not be created. Choose a new path.');
        }
        @chmod($path, 0600);
        $written = false;
        try {
            $written = @fwrite($file, $contents) === strlen($contents) && fflush($file);
        } finally {
            fclose($file);
            if (! $written) {
                @unlink($path);
            }
        }
        if (! $written) {
            throw new BackupFormatException('The key file could not be written.');
        }
    }
}

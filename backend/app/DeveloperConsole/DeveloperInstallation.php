<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final readonly class DeveloperInstallation
{
    public function __construct(private Filesystem $files) {}

    public function ready(): bool
    {
        return extension_loaded('sodium')
            && is_file($this->identityPath())
            && is_file($this->machineKeyPath())
            && is_dir($this->runtimeDirectory());
    }

    public function identity(): DeveloperIdentity
    {
        $contents = @file_get_contents($this->identityPath(), length: 4096);
        if ($contents === false || strlen($contents) === 4096) {
            throw new RuntimeException('The developer identity is unavailable.');
        }

        return DeveloperIdentity::read($contents);
    }

    public function machineKey(): string
    {
        $key = @file_get_contents($this->machineKeyPath(), length: 33);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('The developer machine secret is unavailable.');
        }

        return $key;
    }

    public function sessions(DeveloperIdentity $identity): DeveloperSessionStore
    {
        return new DeveloperSessionStore($this->files, $this->runtimeDirectory(), 'sessions-'.$identity->generation);
    }

    public function activity(): DeveloperActivityLog
    {
        $key = $this->machineKey();
        try {
            return new DeveloperActivityLog(
                new DeveloperActivityChain($key),
                $this->activityPath(),
                $this->runtimeDirectory().'/activity-head',
            );
        } finally {
            sodium_memzero($key);
        }
    }

    public function identityPath(): string
    {
        return storage_path('app/keys/developer/identity.json');
    }

    public function machineKeyPath(): string
    {
        return storage_path('app/developer-machine/machine.key');
    }

    public function runtimeDirectory(): string
    {
        return storage_path('app/developer-runtime');
    }

    public function activityPath(): string
    {
        return storage_path('logs/developer/dev-activity.log');
    }

    public static function writeNew(string $path, #[\SensitiveParameter] string $contents): void
    {
        $file = @fopen($path, 'xb');
        if ($file === false) {
            throw new RuntimeException('Could not create a new developer setup file.');
        }
        $written = false;
        try {
            $written = @fwrite($file, $contents) === strlen($contents) && @fsync($file);
            if (! $written) {
                throw new RuntimeException('Could not save the developer setup file.');
            }
        } finally {
            fclose($file);
            if (! $written) {
                @unlink($path);
            }
        }
    }
}

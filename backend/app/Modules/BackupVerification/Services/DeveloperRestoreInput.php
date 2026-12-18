<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

/** A single restore's browser answers, held in memory by the local worker. */
final class DeveloperRestoreInput
{
    /** @param list<string> $approvedMigrations */
    public function __construct(
        public readonly string $username,
        #[\SensitiveParameter] private ?string $password,
        public readonly string $confirmation,
        public readonly array $approvedMigrations,
    ) {}

    public function connect(string $host, int $port, string $live): RestoreDatabase
    {
        if ($this->password === null) {
            throw new BackupFormatException('The restore credential has expired. Start the restore again.');
        }
        try {
            return RestoreDatabase::connect($host, $port, $live, $this->username, $this->password);
        } finally {
            $this->clearPassword();
        }
    }

    public function clearPassword(): void
    {
        if ($this->password !== null) {
            sodium_memzero($this->password);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use Illuminate\Console\Command;
use RuntimeException;

final class GenerateDeveloperKeyCommand extends Command
{
    protected $signature = 'cliniq:dev-key-generate {directory : Protected NTFS directory on the removable signing USB}';

    protected $description = 'Create an offline developer signing key pair on the removable USB';

    public function handle(): int
    {
        try {
            $operator = DeveloperDeploymentSettings::operatorSid();
            DeveloperKeyOperator::requireDesignatedAccount($operator);
            $directory = (string) $this->argument('directory');
            WindowsBackupPermissions::requireRestrictedDirectory($directory, $operator, removable: true);
            if (! extension_loaded('sodium')) {
                throw new RuntimeException('Developer key generation requires PHP sodium.');
            }

            $keys = DeveloperCredentials::generateKeyPair();
            $private = $directory.DIRECTORY_SEPARATOR.'developer-private.pk8';
            try {
                DeveloperInstallation::writeNew($private, $keys['privateKey']);
                try {
                    DeveloperInstallation::writeNew($directory.DIRECTORY_SEPARATOR.'developer-public.key', $keys['publicKey']."\n");
                } catch (RuntimeException $error) {
                    @unlink($private);
                    throw $error;
                }
            } finally {
                sodium_memzero($keys['privateKey']);
            }
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info('Developer key pair created on the USB. Install developer-public.key and keep developer-private.pk8 on the USB.');

        return self::SUCCESS;
    }
}

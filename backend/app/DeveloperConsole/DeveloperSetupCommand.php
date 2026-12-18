<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsOperator;
use Illuminate\Console\Command;
use RuntimeException;

final class DeveloperSetupCommand extends Command
{
    protected $signature = 'cliniq:dev-setup {--replace : Recover or rotate an existing developer signing key}';

    protected $description = 'Guide the Windows operator through Developer Console setup or key replacement';

    public function handle(DeveloperInstallation $installation, WindowsDeveloperSetup $windows): int
    {
        try {
            if (! $this->input->isInteractive() || ! extension_loaded('sodium')) {
                throw new RuntimeException('Run setup interactively with XAMPP PHP and sodium enabled.');
            }
            $current = WindowsOperator::sid();
            if ($current === null || ! DeveloperDeploymentSettings::validSid($current)) {
                throw new RuntimeException('Could not identify the current Windows account.');
            }
            $replacing = (bool) $this->option('replace');
            $exists = file_exists($installation->identityPath());
            if ($exists !== $replacing || is_link($installation->identityPath())) {
                throw new RuntimeException($exists ? 'A developer key is already installed. Run cliniq:dev-setup --replace to recover or rotate it.' : 'No developer identity is installed. Run cliniq:dev-setup first.');
            }
            $operator = DeveloperDeploymentSettings::operatorSid();
            $settingsPath = DeveloperDeploymentSettings::identitySettingsPath();
            if (is_link($settingsPath)) {
                throw new RuntimeException('The developer deployment settings must be a protected regular file.');
            }
            $priorSetup = $exists || file_exists($settingsPath) || file_exists($installation->machineKeyPath())
                || file_exists($installation->activityPath()) || file_exists(DeveloperDeploymentSettings::readersPath());
            if ($operator === '' && ($priorSetup || config()->string('cliniq.developer_operator_sid') !== '')) {
                throw new RuntimeException('The designated developer account could not be verified. Ask the clinic administrator to recover the existing setup.');
            }
            if ($operator !== '') {
                DeveloperKeyOperator::requireDesignatedAccount($operator);
                $this->line('Developer Windows account: '.WindowsOperator::identity());
                if (! $this->confirm('Continue using your designated Windows account?', true)) {
                    throw new RuntimeException('Setup cancelled.');
                }
            } else {
                $windows->requireElevated();
                $operator = $this->chooseOperator($windows, $current);
            }
            $apache = $this->chooseApache($windows);
            if ($operator !== $current) {
                if ($this->ask('Type PROVISION DEVELOPER to prepare the clinic PC for the chosen Windows account') !== 'PROVISION DEVELOPER') {
                    throw new RuntimeException('Setup cancelled.');
                }
                $this->prepareServer($installation, $windows, $operator, $apache);
                $this->info('Clinic PC prepared. Sign into the chosen developer Windows account and run cliniq:dev-setup again to select the USB and enroll the authenticator.');

                return self::SUCCESS;
            }
            $directory = $this->chooseUsb($windows);
            $this->line('USB signing key folder: '.$directory);
            $this->line('CLINIQ will prepare its own protected identity, machine secret, session and journal folders.');
            if ($this->ask('Type '.($replacing ? 'PREPARE DEV KEY' : 'PROVISION DEVELOPER').' to continue') !== ($replacing ? 'PREPARE DEV KEY' : 'PROVISION DEVELOPER')) {
                throw new RuntimeException('Setup cancelled.');
            }

            $this->prepareServer($installation, $windows, $operator, $apache);
            $windows->prepareDirectory($directory, $operator, null, removable: true);
            $public = $this->prepareKey($directory, $installation, $replacing);
            if ($public === null) {
                return self::FAILURE;
            }
            if ($this->call('cliniq:dev-key-install', ['public-key' => $public, '--replace' => $replacing]) !== self::SUCCESS) {
                $this->line('Your USB key files were kept. Run the same setup command and choose that folder to retry enrollment.');

                return self::FAILURE;
            }
            if (! is_file(storage_path('app/developer-ui/developer.html'))) {
                $this->warn('The Developer Console build is not installed yet. Run the normal npm run prod packaging step on the clinic PC before opening it.');
            }
            $this->info('Open http://localhost/api/dev/console in your browser.');
            $this->line('Select '.$directory.DIRECTORY_SEPARATOR.'developer-private.pk8 and enter your authenticator code.');
            $this->line('After the Principal and privacy officer enroll authenticators, the school administrator runs cliniq:dev-readers to choose their accounts.');

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }

    private function chooseOperator(WindowsDeveloperSetup $windows, string $current): string
    {
        $this->line('Current Windows account: '.WindowsOperator::identity());
        if ($this->confirm('Use this Windows account for Developer key setup and recovery?', true)) {
            return $current;
        }
        $choices = [];
        foreach ($windows->localAccounts() as $sid => $name) {
            $choices[$name.' ('.$sid.')'] = $sid;
        }
        if ($choices === []) {
            throw new RuntimeException('No active local Windows accounts were detected.');
        }
        $selected = $this->choice('Choose the developer’s designated Windows account', array_keys($choices));

        return is_string($selected) && isset($choices[$selected]) ? $choices[$selected] : throw new RuntimeException('Choose a developer account to continue.');
    }

    private function prepareServer(DeveloperInstallation $installation, WindowsDeveloperSetup $windows, string $operator, string $apache): void
    {
        $windows->prepareDirectory(dirname($installation->identityPath()), $operator, $apache);
        $windows->prepareDirectory(dirname($installation->machineKeyPath()), $operator, $apache);
        $windows->prepareDirectory($installation->runtimeDirectory(), $operator, $apache, apacheWrites: true);
        $windows->prepareDirectory(dirname($installation->activityPath()), $operator, $apache, apacheWrites: true);
        $settingsPath = DeveloperDeploymentSettings::identitySettingsPath();
        $usesEnvironment = config()->string('cliniq.developer_operator_sid') !== '' && config()->string('cliniq.developer_apache_sid') !== '';
        if (! file_exists($settingsPath) && ! $usesEnvironment) {
            $windows->requireElevated();
            $windows->prepareDirectory(dirname($settingsPath), $operator, $apache, operatorWrites: false);
            DeveloperInstallation::writeNew($settingsPath, json_encode(['operatorSid' => $operator, 'apacheSid' => $apache], JSON_THROW_ON_ERROR));
        }
        if (DeveloperDeploymentSettings::operatorSid() !== $operator || DeveloperDeploymentSettings::apacheSid() !== $apache) {
            throw new RuntimeException('The saved Windows account settings did not match the selected accounts.');
        }
    }

    private function chooseApache(WindowsDeveloperSetup $windows): string
    {
        $configured = DeveloperDeploymentSettings::apacheSid();
        if ($configured !== '') {
            $this->line('Apache uses the already designated Windows account.');

            return $configured;
        }
        if (config()->string('cliniq.developer_apache_sid') !== '' || file_exists(DeveloperDeploymentSettings::identitySettingsPath())) {
            throw new RuntimeException('The saved Apache account is invalid. Ask clinic IT to verify the existing configuration.');
        }
        $accounts = $windows->apacheAccounts();
        if ($accounts === []) {
            throw new RuntimeException('Start Apache in XAMPP first, then run setup again so CLINIQ can detect its Windows account.');
        }
        $choices = [];
        foreach ($accounts as $sid => $name) {
            $choices[$name.' ('.$sid.')'] = $sid;
        }
        $selected = $this->choice('Choose the Windows account running clinic Apache', array_keys($choices), count($choices) === 1 ? 0 : null);

        return is_string($selected) && isset($choices[$selected]) ? $choices[$selected] : throw new RuntimeException('Choose an Apache account to continue.');
    }

    private function chooseUsb(WindowsDeveloperSetup $windows): string
    {
        $drives = $windows->usbDrives();
        if ($drives === []) {
            throw new RuntimeException('Connect your NTFS signing USB first, then run setup again.');
        }
        $drive = $this->choice('Select your signing USB drive', $drives, count($drives) === 1 ? 0 : null);
        if (! is_string($drive)) {
            throw new RuntimeException('Choose a signing USB drive.');
        }
        $directory = $this->ask('Choose the full path of the dedicated folder on this USB', $drive.'DeveloperKeys');
        if (! is_string($directory) || ! str_starts_with(strtolower(str_replace('/', '\\', $directory)), strtolower($drive))) {
            throw new RuntimeException('Choose a folder on the selected USB drive.');
        }

        return rtrim(str_replace('/', '\\', $directory), '\\');
    }

    private function prepareKey(string $directory, DeveloperInstallation $installation, bool $replacing): ?string
    {
        $private = $directory.DIRECTORY_SEPARATOR.'developer-private.pk8';
        $public = $directory.DIRECTORY_SEPARATOR.'developer-public.key';
        if (file_exists($private) || file_exists($public) || is_link($private) || is_link($public)) {
            if (! is_file($private) || ! is_file($public) || is_link($private) || is_link($public)) {
                throw new RuntimeException('Only one key file is present or a key is linked. Choose a different USB folder.');
            }
            $key = @file_get_contents($private, length: 49);
            $encoded = @file_get_contents($public, length: 128);
            try {
                $matches = is_string($key) && is_string($encoded) && DeveloperCredentials::publicKeyFromPrivate($key) === trim($encoded);
            } finally {
                if (is_string($key)) {
                    sodium_memzero($key);
                }
            }
            if (! $matches || ! is_string($encoded)) {
                throw new RuntimeException('The existing USB key files do not match. Choose a different USB folder.');
            }
            if ($replacing && trim($encoded) === $installation->identity()->publicKey) {
                throw new RuntimeException('Choose a new key folder for replacement. The selected USB contains the currently installed key.');
            }
            if (! $this->confirm('Reuse the matching key pair already in this folder?', true)) {
                return null;
            }
        } elseif ($this->call('cliniq:dev-key-generate', ['directory' => $directory]) !== self::SUCCESS) {
            return null;
        }

        return $public;
    }
}

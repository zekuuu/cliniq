<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use App\Modules\UserManagement\Services\Totp;
use App\Shared\AuditLog\AuditAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Symfony\Component\Console\Question\Question;

final class InstallDeveloperKeyCommand extends Command
{
    protected $signature = 'cliniq:dev-key-install {public-key : Base64 Ed25519 public key file} {--replace : Replace the installed signing key and authenticator}';

    protected $description = 'Enroll or recover the Developer Console on the clinic PC';

    public function handle(DeveloperInstallation $installation, DeveloperAudit $audit): int
    {
        try {
            $operator = DeveloperDeploymentSettings::operatorSid();
            DeveloperKeyOperator::requireDesignatedAccount($operator);
            $trusted = $operator.','.DeveloperDeploymentSettings::apacheSid();
            foreach ([dirname($installation->identityPath()), dirname($installation->machineKeyPath()), $installation->runtimeDirectory(), dirname($installation->activityPath())] as $directory) {
                WindowsBackupPermissions::requireRestrictedDirectory($directory, $trusted);
            }

            $path = $installation->identityPath();
            $lock = @fopen($path.'.lock', 'c+b');
            if ($lock === false) {
                throw new RuntimeException('The developer identity directory is unavailable.');
            }
            try {
                if (! flock($lock, LOCK_EX | LOCK_NB)) {
                    throw new RuntimeException('Developer key setup is already running.');
                }
                $this->install($installation, $audit);
            } finally {
                fclose($lock);
            }
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info('Developer identity installed. Use the USB signing key and the enrolled authenticator to sign in.');

        return self::SUCCESS;
    }

    private function install(DeveloperInstallation $installation, DeveloperAudit $audit): void
    {
        $path = $installation->identityPath();
        $replacing = (bool) $this->option('replace');
        if (file_exists($path) !== $replacing || is_link($path) || ! $this->input->isInteractive()) {
            throw new RuntimeException('Run setup interactively. Use --replace only to replace an installed developer identity.');
        }
        while ($replacing && ($typed = $this->ask('Type REPLACE DEV KEY to continue (leave empty to cancel)')) !== 'REPLACE DEV KEY') {
            if (! is_string($typed) || trim($typed) === '') {
                throw new RuntimeException('Developer key replacement cancelled.');
            }
            $this->warn('That did not match. Type REPLACE DEV KEY exactly, in capital letters.');
        }

        $public = @file_get_contents((string) $this->argument('public-key'), length: 128);
        if (! is_string($public) || strlen($public) === 128) {
            throw new RuntimeException('The developer public key file is unavailable or invalid.');
        }
        $raw = base64_decode(trim($public), true);
        if (! extension_loaded('sodium') || ! is_string($raw) || strlen($raw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('A valid Ed25519 public key and PHP sodium are required.');
        }

        $secret = Totp::secret();
        try {
            $this->showAuthenticatorSetup($secret);
            while (true) {
                $proof = $this->output->askQuestion((new Question('Current authenticator code'))->setHidden(true)->setHiddenFallback(false));
                if (is_string($proof) && Totp::matchStep($secret, trim($proof), now()->getTimestamp()) !== null) {
                    break;
                }
                $this->warn('The authenticator code did not match. Type the newest 6-digit code, and check that the phone sets its time automatically.');
                $next = $this->choice('What would you like to do?', ['Try another code', 'Show the QR code and setup key again', 'Cancel enrollment'], 0);
                if ($next === 'Cancel enrollment') {
                    throw new RuntimeException('Enrollment cancelled.');
                }
                if ($next === 'Show the QR code and setup key again') {
                    $this->showAuthenticatorSetup($secret);
                }
            }

            $machinePath = $installation->machineKeyPath();
            if (! file_exists($machinePath) && ! $replacing && ! file_exists($installation->activityPath())) {
                DeveloperInstallation::writeNew($machinePath, random_bytes(32));
            }
            $key = $installation->machineKey();
            try {
                $identity = DeveloperIdentity::provision(base64_encode($raw), $secret, $key);
            } finally {
                sodium_memzero($key);
            }
        } finally {
            sodium_memzero($secret);
        }

        $pending = $path.'.'.bin2hex(random_bytes(12)).'.tmp';
        $operation = $replacing ? 'replace-developer-key' : 'install-developer-key';
        try {
            DeveloperInstallation::writeNew($pending, $identity->contents());
            $audit->record($operation, 'started', AuditAction::Update);
            if (! @rename($pending, $path)) {
                throw new RuntimeException('The public developer identity could not be installed.');
            }
            $audit->record($operation, 'completed', AuditAction::Update);
        } finally {
            if (is_file($pending)) {
                @unlink($pending);
            }
        }
    }

    private function showAuthenticatorSetup(#[\SensitiveParameter] string $secret): void
    {
        $this->newLine();
        $this->line('Open an authenticator app on your phone, such as Google Authenticator or Microsoft Authenticator, and scan this QR code:');
        // The secret goes to the script on stdin, so it never appears in a command line.
        $script = base_path('../scripts/terminal-qr.mjs');
        $qr = is_file($script) ? Process::timeout(10)->input(Totp::uri('Developer', $secret))->run(['node', $script]) : null;
        if ($qr !== null && $qr->successful() && trim($qr->output()) !== '') {
            // The compact QR uses half-block characters, which the Windows console shows only in UTF-8.
            if (function_exists('sapi_windows_cp_set')) {
                sapi_windows_cp_set(65001);
            }
            $this->output->write($qr->output());
        } else {
            $this->warn('The QR code could not be shown here (Node.js and the frontend packages are needed). Use the setup key below instead.');
        }
        $this->line('If you cannot scan it, choose "Enter a setup key" in the app and type this key:');
        $this->line('Setup key: '.$secret);
        $this->line('Then type the 6-digit code the app shows for CLINIQ.');
        $this->newLine();
    }
}

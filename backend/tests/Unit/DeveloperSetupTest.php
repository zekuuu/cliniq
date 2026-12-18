<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperCredentials;
use App\DeveloperConsole\DeveloperDeploymentSettings;
use App\DeveloperConsole\DeveloperInstallation;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Console\Tester\CommandTester;

beforeEach(function (): void {
    $this->setupFixture = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-wizard-'.bin2hex(random_bytes(12));
    File::ensureDirectoryExists($this->setupFixture);
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->setupFixture));
    app()->useStoragePath($this->setupFixture.DIRECTORY_SEPARATOR.'storage');
    config(['cliniq.developer_operator_sid' => '', 'cliniq.developer_apache_sid' => '', 'cliniq.developer_activity_readers' => '']);
});

it('uses protected deployment settings, respects explicit configuration, and validates reader IDs', function (): void {
    $sid = 'S-1-5-21-1-2-3-1001';
    $apache = 'S-1-5-21-1-2-3-1002';
    File::ensureDirectoryExists(dirname(DeveloperDeploymentSettings::identitySettingsPath()));
    File::ensureDirectoryExists(dirname(DeveloperDeploymentSettings::readersPath()));
    File::put(DeveloperDeploymentSettings::identitySettingsPath(), json_encode(['operatorSid' => $sid, 'apacheSid' => $apache]));
    File::put(DeveloperDeploymentSettings::readersPath(), '{"readerIds":"4,7"}');
    expect(DeveloperDeploymentSettings::operatorSid())->toBe($sid)
        ->and(DeveloperDeploymentSettings::apacheSid())->toBe($apache)
        ->and(DeveloperDeploymentSettings::readerIds())->toBe('4,7');
    config(['cliniq.developer_operator_sid' => $apache, 'cliniq.developer_activity_readers' => '9,10']);
    expect(DeveloperDeploymentSettings::operatorSid())->toBe($apache)
        ->and(DeveloperDeploymentSettings::readerIds())->toBe('9,10');
    config(['cliniq.developer_operator_sid' => 'S-1-1-0', 'cliniq.developer_activity_readers' => '']);
    File::put(DeveloperDeploymentSettings::readersPath(), '{"readerIds":"4,invalid"}');
    expect(DeveloperDeploymentSettings::operatorSid())->toBe('')
        ->and(DeveloperDeploymentSettings::readerIds())->toBe('');
});

it('guides the first setup and resumes enrollment without overwriting the USB keys', function (): void {
    if (PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('The guided setup is a Windows clinic PC command.');
    }
    $sid = 'S-1-5-21-1-2-3-1001';
    $apache = 'S-1-5-21-1-2-3-1002';
    $usb = $this->setupFixture.DIRECTORY_SEPARATOR.'SigningUSB';
    $drive = substr($usb, 0, 3);
    Process::fake(function (PendingProcess $process) use ($sid, $apache, $drive) {
        $command = implode(' ', (array) $process->command);
        if (str_contains($command, 'whoami.exe')) {
            return Process::result(output: '"CLINIC\Developer","'.$sid.'"');
        }
        if (str_contains($command, 'Get-CimInstance')) {
            return Process::result(output: json_encode([['sid' => $apache, 'name' => 'CLINIC\Apache']]));
        }
        if (str_contains($command, 'GetDrives')) {
            return Process::result(output: json_encode([$drive]));
        }
        if (isset($process->environment['CLINIQ_SETUP_DIRECTORY'])) {
            File::ensureDirectoryExists($process->environment['CLINIQ_SETUP_DIRECTORY']);

            return Process::result(output: 'verified');
        }
        if (isset($process->environment['CLINIQ_CHECK_PRIVATE_DIRECTORY']) || str_contains($command, 'WindowsPrincipal')) {
            return Process::result(output: 'verified');
        }
        throw new RuntimeException('Unexpected Windows setup process.');
    });

    // Enrollment is tested separately; the simulated response lets us rehearse cancellation and retry.
    $enrollment = new class extends Command
    {
        protected $signature = 'cliniq:dev-key-install {public-key} {--replace}';

        public string $publicPath = '';

        public int $result = self::FAILURE;

        public function handle(): int
        {
            $this->publicPath = (string) $this->argument('public-key');

            return $this->result;
        }
    };
    $kernel = app(Kernel::class);
    $kernel->registerCommand($enrollment);
    $tester = new CommandTester($kernel->all()['cliniq:dev-setup']);
    $tester->setInputs(['yes', '0', '0', $usb, 'PROVISION DEVELOPER']);
    expect($tester->execute([]))->toBe(1, $tester->getDisplay());
    $private = File::get($usb.DIRECTORY_SEPARATOR.'developer-private.pk8');
    expect($enrollment->publicPath)->toBe($usb.DIRECTORY_SEPARATOR.'developer-public.key')
        ->and(DeveloperCredentials::publicKeyFromPrivate($private))->toBe(trim(File::get($enrollment->publicPath)))
        ->and(DeveloperDeploymentSettings::operatorSid())->toBe($sid)
        ->and(DeveloperDeploymentSettings::apacheSid())->toBe($apache)
        ->and(File::get(DeveloperDeploymentSettings::identitySettingsPath()))->not->toContain($private);

    $enrollment->result = Command::SUCCESS;
    $retry = new CommandTester($kernel->all()['cliniq:dev-setup']);
    $retry->setInputs(['yes', '0', $usb, 'PROVISION DEVELOPER', 'yes']);
    expect($retry->execute([]))->toBe(0, $retry->getDisplay())
        ->and(File::get($usb.DIRECTORY_SEPARATOR.'developer-private.pk8'))->toBe($private)
        ->and($retry->getDisplay())->toContain('http://localhost/api/dev/console', 'cliniq:dev-readers');
    sodium_memzero($private);

    Process::assertRan(fn (PendingProcess $process): bool => ($process->environment['CLINIQ_SETUP_DIRECTORY'] ?? null) === app(DeveloperInstallation::class)->runtimeDirectory()
        || ($process->environment['CLINIQ_SETUP_DIRECTORY'] ?? null) === str_replace('/', '\\', app(DeveloperInstallation::class)->runtimeDirectory()));
});

it('prepares the clinic for a separate designated account without generating a signing key for the installer', function (): void {
    if (PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('The guided setup is a Windows clinic PC command.');
    }
    $installer = 'S-1-5-21-1-2-3-1001';
    $developer = 'S-1-5-21-1-2-3-1002';
    $apache = 'S-1-5-18';
    Process::fake(function (PendingProcess $process) use ($installer, $developer, $apache) {
        $command = implode(' ', (array) $process->command);
        if (str_contains($command, 'whoami.exe')) {
            return Process::result(output: '"CLINIC\IT","'.$installer.'"');
        }
        if (str_contains($command, 'Win32_UserAccount')) {
            return Process::result(output: json_encode([['sid' => $developer, 'name' => 'CLINIC\Developer']]));
        }
        if (str_contains($command, 'Win32_Process')) {
            return Process::result(output: json_encode([['sid' => $apache, 'name' => 'SYSTEM']]));
        }
        if (isset($process->environment['CLINIQ_SETUP_DIRECTORY'])) {
            File::ensureDirectoryExists($process->environment['CLINIQ_SETUP_DIRECTORY']);

            return Process::result(output: 'verified');
        }
        if (isset($process->environment['CLINIQ_CHECK_PRIVATE_DIRECTORY']) || str_contains($command, 'WindowsPrincipal')) {
            return Process::result(output: 'verified');
        }
        throw new RuntimeException('The installer should not generate a signing USB key.');
    });
    $kernel = app(Kernel::class);
    $tester = new CommandTester($kernel->all()['cliniq:dev-setup']);
    $tester->setInputs(['no', '0', '0', 'PROVISION DEVELOPER']);
    expect($tester->execute([]))->toBe(0, $tester->getDisplay())
        ->and(DeveloperDeploymentSettings::operatorSid())->toBe($developer)
        ->and(DeveloperDeploymentSettings::apacheSid())->toBe($apache)
        ->and(app(DeveloperInstallation::class)->ready())->toBeFalse()
        ->and($tester->getDisplay())->toContain('Sign into the chosen developer Windows account');
    $retry = new CommandTester($kernel->all()['cliniq:dev-setup']);
    expect($retry->execute([]))->toBe(1)
        ->and($retry->getDisplay())->toContain('designated Windows account');
});

it('keeps asking instead of exiting when the USB is missing, the folder is wrong or the phrase is mistyped', function (): void {
    if (PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('The guided setup is a Windows clinic PC command.');
    }
    $sid = 'S-1-5-21-1-2-3-1001';
    $apache = 'S-1-5-21-1-2-3-1002';
    $usb = $this->setupFixture.DIRECTORY_SEPARATOR.'SigningUSB';
    $drive = substr($usb, 0, 3);
    $scans = 0;
    Process::fake(function (PendingProcess $process) use ($sid, $apache, $drive, &$scans) {
        $command = implode(' ', (array) $process->command);
        if (str_contains($command, 'whoami.exe')) {
            return Process::result(output: '"CLINIC\Developer","'.$sid.'"');
        }
        if (str_contains($command, 'Get-CimInstance')) {
            return Process::result(output: json_encode([['sid' => $apache, 'name' => 'CLINIC\Apache']]));
        }
        if (str_contains($command, 'GetDrives')) {
            return Process::result(output: json_encode(++$scans === 1 ? [] : [$drive]));
        }
        if (isset($process->environment['CLINIQ_SETUP_DIRECTORY'])) {
            File::ensureDirectoryExists($process->environment['CLINIQ_SETUP_DIRECTORY']);

            return Process::result(output: 'verified');
        }

        return Process::result(output: 'verified');
    });
    $enrollment = new class extends Command
    {
        protected $signature = 'cliniq:dev-key-install {public-key} {--replace}';

        public function handle(): int
        {
            return self::SUCCESS;
        }
    };
    $kernel = app(Kernel::class);
    $kernel->registerCommand($enrollment);
    $tester = new CommandTester($kernel->all()['cliniq:dev-setup']);
    $tester->setInputs(['yes', '0', 'Scan again', '0', 'Z:\\Elsewhere', $usb, 'provision developer', 'PROVISION DEVELOPER']);
    expect($tester->execute([]))->toBe(0, $tester->getDisplay())
        ->and($scans)->toBe(2)
        ->and($tester->getDisplay())->toContain('No NTFS USB drive was found', 'Choose a folder inside', 'That did not match')
        ->and(File::exists($usb.DIRECTORY_SEPARATOR.'developer-private.pk8'))->toBeTrue();
});

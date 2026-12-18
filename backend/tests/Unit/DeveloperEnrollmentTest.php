<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperInstallation;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

it('lets the operator retry a wrong authenticator code, see the setup key again, or cancel', function (): void {
    if (PHP_OS_FAMILY !== 'Windows' || ! extension_loaded('sodium')) {
        $this->markTestSkipped('Developer enrollment is a Windows clinic PC command and needs sodium.');
    }
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-enroll-'.bin2hex(random_bytes(8));
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));
    app()->useStoragePath($folder.DIRECTORY_SEPARATOR.'storage');
    $sid = 'S-1-5-21-1-2-3-1001';
    config(['cliniq.developer_operator_sid' => $sid, 'cliniq.developer_apache_sid' => 'S-1-5-21-1-2-3-1002']);
    Process::fake(fn (PendingProcess $process) => str_contains(implode(' ', (array) $process->command), 'whoami.exe')
        ? Process::result(output: '"CLINIC\Developer","'.$sid.'"')
        : Process::result(output: 'verified'));
    $installation = app(DeveloperInstallation::class);
    foreach ([dirname($installation->identityPath()), dirname($installation->machineKeyPath()), $installation->runtimeDirectory(), dirname($installation->activityPath())] as $directory) {
        File::ensureDirectoryExists($directory);
    }
    $pair = sodium_crypto_sign_keypair();
    $public = $folder.DIRECTORY_SEPARATOR.'developer-public.key';
    File::put($public, base64_encode(sodium_crypto_sign_publickey($pair)));

    $this->artisan('cliniq:dev-key-install', ['public-key' => $public])
        ->expectsQuestion('Current authenticator code', '000000')
        ->expectsChoice('What would you like to do?', 'Show the QR code and setup key again', ['Try another code', 'Show the QR code and setup key again', 'Cancel enrollment'])
        ->expectsQuestion('Current authenticator code', '111111')
        ->expectsChoice('What would you like to do?', 'Cancel enrollment', ['Try another code', 'Show the QR code and setup key again', 'Cancel enrollment'])
        ->expectsOutputToContain('Setup key: ')
        ->expectsOutputToContain('Enrollment cancelled.')
        ->assertFailed();

    expect(File::exists($installation->identityPath()))->toBeFalse();
});

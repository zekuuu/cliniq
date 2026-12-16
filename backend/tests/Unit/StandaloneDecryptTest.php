<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupArchive;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    if (! extension_loaded('sodium') || ! extension_loaded('zip')) {
        $this->markTestSkipped('These fixtures need sodium and ZIP.');
    }
    $this->decryptTestFolder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-portable-'.bin2hex(random_bytes(8));
    mkdir($this->decryptTestFolder, 0700);
    copy(base_path('../scripts/decrypt-backup.php'), $this->decryptTestFolder.'/decrypt-backup.php');
});

afterEach(function (): void {
    if (isset($this->decryptTestFolder)) {
        File::deleteDirectory($this->decryptTestFolder);
    }
});

function portableCommand(string $folder, array $args, bool $info = false): Process
{
    $options = $info ? ['-n'] : ['-d', 'extension=sodium'];
    $process = new Process([PHP_BINARY, ...$options, $folder.'/decrypt-backup.php', ...$args], $folder);
    $process->run();

    return $process;
}

it('keeps the portable script in sync with its backend sources', function (): void {
    $builder = new Process([PHP_BINARY, base_path('../scripts/build-decrypt-backup.php'), '--check']);
    expect($builder->run())->toBe(0);
});

it('opens a CLINIQ backup with a single copied script and refuses to overwrite or write into managed folders', function (): void {
    $folder = $this->decryptTestFolder;
    $sql = "SELECT 'fixture', 42;\n";
    $zip = new ZipArchive;
    $plain = $folder.'/source.zip';
    $zip->open($plain, ZipArchive::CREATE);
    $zip->addFromString('cliniq.sql', $sql);
    $zip->addFromString('manifest.json', json_encode([
        'app' => 'CLINIQ', 'version' => '1', 'createdAt' => '2026-12-16T08:00:00+08:00',
        'database' => ['file' => 'cliniq.sql', 'sha256' => hash('sha256', $sql)],
    ], JSON_THROW_ON_ERROR));
    $zip->close();
    $archive = $folder.'/cliniq-2026-12-16_at_08-00.zip.enc';
    $pair = sodium_crypto_box_keypair();
    $secret = sodium_crypto_box_secretkey($pair);
    $public = sodium_crypto_box_publickey($pair);
    $key = $folder.'/fixture.key';
    file_put_contents($key, "CLINIQ BACKUP PRIVATE KEY v1\n".base64_encode($secret)."\n");
    BackupArchive::encrypt($plain, $archive, $public);
    $info = portableCommand($folder, [$archive, '--info'], info: true);
    expect($info->getExitCode())->toBe(0)->and($info->getOutput())->toContain('CLQB format version: 1', BackupArchive::fingerprint($public));
    $sodiumProbe = new Process([PHP_BINARY, '-n', '--ri', 'sodium']);
    if ($sodiumProbe->run() !== 0) {
        $missing = portableCommand($folder, [$archive, $key, '--out='.$folder.'/missing.zip'], info: true);
        expect($missing->getExitCode())->toBe(1)
            ->and($missing->getErrorOutput())->toContain('Encrypted backups need PHP sodium')
            ->and(file_exists($folder.'/missing.zip'))->toBeFalse();
    }
    $output = $folder.'/restored.zip';
    $missingKey = portableCommand($folder, [$archive, $folder.'/absent.key', '--out='.$output]);
    expect($missingKey->getExitCode())->toBe(1)
        ->and($missingKey->getErrorOutput())->toContain('private key file could not be opened')
        ->and(file_exists($output))->toBeFalse();

    $invalidKeyPath = $folder.'/invalid.key';
    file_put_contents($invalidKeyPath, 'not a CLINIQ key');
    $invalidKey = portableCommand($folder, [$archive, $invalidKeyPath, '--out='.$output]);
    expect($invalidKey->getExitCode())->toBe(1)
        ->and($invalidKey->getErrorOutput())->toContain('The file is not a valid CLINIQ backup private key.')
        ->and(file_exists($output))->toBeFalse();

    $decrypt = portableCommand($folder, [$archive, $key, '--out='.$output]);
    expect($decrypt->getExitCode())->toBe(0, $decrypt->getErrorOutput())->and(hash_file('sha256', $output))->toBe(hash_file('sha256', $plain));
    $existing = portableCommand($folder, [$archive, $key, '--out='.$output]);
    expect($existing->getExitCode())->toBe(1)->and($existing->getErrorOutput())->toContain('already exists');
    $extract = portableCommand($folder, [$archive, $key, '--extract', '--out='.$folder.'/cliniq.sql']);
    expect($extract->getExitCode())->toBe(0, $extract->getErrorOutput())->and(file_get_contents($folder.'/cliniq.sql'))->toBe($sql);
    mkdir($folder.'/.cliniq/backups', 0700, true);
    $protected = portableCommand($folder, [$archive, $key, '--out='.$folder.'/.cliniq/backups/plain.zip']);
    expect($protected->getExitCode())->toBe(1)->and($protected->getErrorOutput())->toContain('outside the backup locations');
    File::deleteDirectory($folder.'/.cliniq');
    $wrong = sodium_crypto_box_secretkey(sodium_crypto_box_keypair());
    file_put_contents($key, "CLINIQ BACKUP PRIVATE KEY v1\n".base64_encode($wrong)."\n");
    $rejected = portableCommand($folder, [$archive, $key, '--out='.$folder.'/bad.zip']);
    expect($rejected->getExitCode())->toBe(1)
        ->and($rejected->getErrorOutput())->toContain('does not match')
        ->not->toContain(base64_encode($wrong), base64_encode($secret))
        ->and(file_exists($folder.'/bad.zip'))->toBeFalse();
    sodium_memzero($secret);
    sodium_memzero($wrong);
    sodium_memzero($pair);
});

it('recognizes a hand-built CLQB v1 header and authenticates its final record in both readers', function (): void {
    $folder = $this->decryptTestFolder;
    $pair = sodium_crypto_box_keypair();
    $private = sodium_crypto_box_secretkey($pair);
    $public = sodium_crypto_box_publickey($pair);
    $key = sodium_crypto_secretstream_xchacha20poly1305_keygen();
    [$state, $stream] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
    $header = "CLQB\x01".substr(hash('sha256', $public, true), 0, 16).sodium_crypto_box_seal($key, $public).$stream;
    $payload = 'independent CLQB final record';
    $archive = $folder.'/cliniq-2026-12-16_at_08-00-2.zip.enc';
    file_put_contents($archive, $header.sodium_crypto_secretstream_xchacha20poly1305_push($state, $payload, $header, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL));
    file_put_contents($folder.'/private.key', "CLINIQ BACKUP PRIVATE KEY v1\n".base64_encode($private)."\n");
    $output = portableCommand($folder, [$archive, $folder.'/private.key', '--out='.$folder.'/portable.zip']);
    expect($output->getExitCode())->toBe(0, $output->getErrorOutput());
    BackupArchive::decrypt($archive, $folder.'/backend.zip', $private);
    expect(file_get_contents($folder.'/portable.zip'))->toBe($payload)->and(file_get_contents($folder.'/backend.zip'))->toBe($payload);
    sodium_memzero($private);
    sodium_memzero($key);
    sodium_memzero($state);
    sodium_memzero($pair);
});

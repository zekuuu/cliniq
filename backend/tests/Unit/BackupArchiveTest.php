<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->privatePath = prepareBackupKey();
    $this->fixture = dirname($this->privatePath);
    $this->secret = BackupKeys::readPrivate($this->privatePath);
    $this->public = sodium_crypto_box_publickey_from_secretkey($this->secret);
    $this->source = $this->fixture.'/source.zip';
    $this->archive = $this->fixture.'/source.zip.enc';
    $this->output = $this->fixture.'/output.zip';
});

it('round trips 32 MiB of data without a whole-file buffer', function () {
    $source = fopen($this->source, 'wb');
    $block = random_bytes(1048576);
    for ($i = 0; $i < 32; $i++) {
        fwrite($source, $block);
    }
    fclose($source);
    unset($block);
    memory_reset_peak_usage();
    $baseline = memory_get_usage();
    BackupArchive::encrypt($this->source, $this->archive, $this->public);
    BackupArchive::decrypt($this->archive, $this->output, $this->secret);
    expect(hash_file('sha256', $this->output))->toBe(hash_file('sha256', $this->source))
        ->and(BackupArchive::requiredFingerprint($this->archive))->toBe(BackupArchive::fingerprint($this->public))
        ->and(memory_get_peak_usage() - $baseline)->toBeLessThan(12 * 1048576);
});

it('refuses another key, damaged content, a missing final block, and a future version without leaving plaintext', function () {
    file_put_contents($this->source, str_repeat('zip test', 200_000));
    BackupArchive::encrypt($this->source, $this->archive, $this->public);
    $other = sodium_crypto_box_secretkey(sodium_crypto_box_keypair());
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $other))->toThrow(BackupFormatException::class, 'does not match');
    expect(is_file($this->output))->toBeFalse();

    $archive = file_get_contents($this->archive);
    expect($archive)->toBeString();
    $damaged = $archive;
    $damaged[512] = $damaged[512] ^ "\x01";
    file_put_contents($this->archive, $damaged);
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $this->secret))->toThrow(BackupFormatException::class, 'integrity check');
    expect(is_file($this->output))->toBeFalse();

    file_put_contents($this->archive, substr($archive, 0, 125 + 1048576 + 17));
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $this->secret))->toThrow(BackupFormatException::class, 'truncated');
    expect(is_file($this->output))->toBeFalse();

    file_put_contents($this->archive, $archive.'extra');
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $this->secret))->toThrow(BackupFormatException::class);
    expect(is_file($this->output))->toBeFalse();

    $archive[4] = "\x02";
    file_put_contents($this->archive, $archive);
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $this->secret))->toThrow(BackupFormatException::class, 'version is not supported');
    expect(is_file($this->output))->toBeFalse();

    file_put_contents($this->archive, "PK\x03\x04");
    expect(fn () => BackupArchive::decrypt($this->archive, $this->output, $this->secret))->toThrow(BackupFormatException::class, 'This backup is not encrypted');
    expect(is_file($this->output))->toBeFalse();
});

it('refuses unsafe or occupied key paths and requires typed confirmation to rotate a public key', function () {
    $keys = app(BackupKeys::class);
    $safe = $this->fixture.'/new-public.key';
    expect(fn () => $keys->generate(base_path('private.key'), $safe, []))->toThrow(BackupFormatException::class, 'outside the repository');
    expect(fn () => $keys->generate($this->fixture.'/rejected-private.key', $safe, [$this->fixture]))->toThrow(BackupFormatException::class, 'outside the repository');
    expect(fn () => $keys->generate($this->privatePath, $safe, []))->toThrow(BackupFormatException::class, 'Choose a new path');
    expect(fn () => $keys->generate($this->fixture.'/unpaired.key', $this->privatePath, []))->toThrow(BackupFormatException::class);
    expect(is_file($this->fixture.'/unpaired.key'))->toBeFalse();

    $this->artisan('cliniq:backup-key-install', ['public-key-file' => $this->privatePath])->assertExitCode(1);
    $fingerprint = $keys->generate($this->fixture.'/new-private.key', $safe, []);
    $this->artisan('cliniq:backup-key-install', ['public-key-file' => $safe])->assertExitCode(1);
    $prompt = 'Type REPLACE BACKUP KEY to install key '.$fingerprint;
    $this->artisan('cliniq:backup-key-install', ['public-key-file' => $safe, '--replace' => true])
        ->expectsQuestion($prompt, 'no')->assertExitCode(1);
    $this->artisan('cliniq:backup-key-install', ['public-key-file' => $safe, '--replace' => true])
        ->expectsQuestion($prompt, 'REPLACE BACKUP KEY')->expectsOutputToContain($fingerprint)->assertSuccessful();
    expect(File::get(dirname($keys->installedPath()).'/backup-key-rotation.log'))->toContain(BackupArchive::fingerprint($this->public));

    config(['app.key' => null]);
    $private = $this->fixture.'/offline private.key';
    $public = $this->fixture.'/new public.key';
    $this->artisan('cliniq:backup-key-generate')
        ->expectsQuestion('New private key file on offline storage', $private)
        ->expectsQuestion('New public key file', $public)
        ->expectsOutputToContain('Key fingerprint:')->assertSuccessful();
    expect(BackupKeys::readPublic($public))->toBe(sodium_crypto_box_publickey_from_secretkey(BackupKeys::readPrivate($private)));
});

it('sets up the public key from one guided command while writing the private key to the chosen path', function () {
    $locations = Mockery::mock(Builder::class);
    $locations->shouldReceive('pluck')->with('path')->twice()->andReturn(collect());
    DB::shouldReceive('table')->with('backup_locations')->twice()->andReturn($locations);

    $keys = app(BackupKeys::class);
    unlink($keys->installedPath());
    $private = $this->fixture.'/custody.key';
    config(['app.key' => null]);
    $this->artisan('cliniq:backup-key-setup')
        ->expectsQuestion('New private key file on the dedicated USB drive', $private)
        ->expectsOutputToContain('Backup key ready. Fingerprint:')
        ->assertSuccessful();
    expect($keys->installed())->toBe(sodium_crypto_box_publickey_from_secretkey(BackupKeys::readPrivate($private)));
    $this->artisan('cliniq:backup-key-setup')
        ->expectsQuestion('New private key file on the dedicated USB drive', $this->fixture.'/second.key')
        ->assertExitCode(1);
    expect(is_file($this->fixture.'/second.key'))->toBeFalse();
});

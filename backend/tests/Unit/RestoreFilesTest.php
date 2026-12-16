<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\RestoreFiles;

beforeEach(function (): void {
    $this->work = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-restore-fixture-'.bin2hex(random_bytes(8));
    mkdir($this->work, 0700);
});

afterEach(function (): void {
    foreach (glob($this->work.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($this->work);
});

function restoreFixtureZip(string $work, string $sql, string $name = 'cliniq.sql', ?string $hash = null): string
{
    $path = $work.DIRECTORY_SEPARATOR.'backup.zip';
    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE))->toBeTrue();
    $zip->addFromString($name, $sql);
    $zip->addFromString('manifest.json', json_encode([
        'app' => 'CLINIQ',
        'version' => '1',
        'createdAt' => '2026-12-16T08:00:00+08:00',
        'database' => ['file' => 'cliniq.sql', 'sha256' => $hash ?? hash('sha256', $sql)],
    ], JSON_THROW_ON_ERROR));
    $zip->close();

    return $path;
}

it('streams the SQL file and checks its manifest hash', function (): void {
    $sql = 'CREATE TABLE `test` (id INT);';
    $path = restoreFixtureZip($this->work, $sql);
    $dump = $this->work.DIRECTORY_SEPARATOR.'cliniq.sql';
    expect(RestoreFiles::extract($path, $dump, 1000))->toBe('2026-12-16T08:00:00+08:00')
        ->and(file_get_contents($dump))->toBe($sql);
});

it('rejects unsafe names, excess expansion and hash mismatches without leaving a dump', function (string $name, int $limit, ?string $hash, string $message): void {
    $path = restoreFixtureZip($this->work, str_repeat('a', 2000), $name, $hash);
    $dump = $this->work.DIRECTORY_SEPARATOR.'cliniq.sql';
    expect(fn () => RestoreFiles::extract($path, $dump, $limit))->toThrow(BackupFormatException::class, $message)
        ->and(file_exists($dump))->toBeFalse();
})->with([
    ['../cliniq.sql', 5000, null, 'unexpected filenames'],
    ['/cliniq.sql', 5000, null, 'unexpected filenames'],
    ['cliniq.sql', 1000, null, 'expanded size'],
    ['cliniq.sql', 5000, 'c'.str_repeat('0', 63), 'checksum'],
]);

it('bounds the expansion using available space and refuses a full work volume', function (): void {
    expect(RestoreFiles::expansionLimit(1000, 3000.0))->toBe(1000)
        ->and(fn () => RestoreFiles::expansionLimit(1000, 2999.0))->toThrow(BackupFormatException::class, 'not enough free disk space')
        ->and(fn () => RestoreFiles::expansionLimit(1000, false))->toThrow(BackupFormatException::class, 'not enough free disk space');
});

it('finds table declarations and nonempty tables without loading long SQL lines', function (): void {
    $dump = $this->work.DIRECTORY_SEPARATOR.'cliniq.sql';
    file_put_contents($dump, "CREATE TABLE `users` (\n);\nCREATE TABLE `students` (\n);\nINSERT INTO `users` VALUES ('"
        .str_repeat('a', 2_000_000)."');\n");

    expect(RestoreFiles::tables($dump))->toBe(['users' => true, 'students' => false]);
});

it('removes private work files without touching another run', function (): void {
    $work = RestoreFiles::workspace($this->work);
    $other = RestoreFiles::workspace($this->work);
    try {
        foreach (['cliniq.sql', 'backup.zip', 'client.cnf'] as $file) {
            file_put_contents($work.DIRECTORY_SEPARATOR.$file, 'synthetic backup fixture');
        }
        RestoreFiles::cleanup($work);
        expect(is_dir($work))->toBeFalse()->and(is_dir($other))->toBeTrue();
    } finally {
        RestoreFiles::cleanup($other);
    }
});

it('reads the required fingerprint before rejecting a misnamed or plain backup', function (): void {
    if (! extension_loaded('sodium')) {
        $this->markTestSkipped('The encrypted fixture needs sodium.');
    }
    $plain = restoreFixtureZip($this->work, 'fixture SQL');
    $encrypted = $this->work.DIRECTORY_SEPARATOR.'cliniq-2026-12-16_at_08-00-2.zip.enc';
    $misnamed = $this->work.DIRECTORY_SEPARATOR.'renamed.zip.enc';
    $pair = sodium_crypto_box_keypair();
    try {
        $publicKey = sodium_crypto_box_publickey($pair);
        BackupArchive::encrypt($plain, $encrypted, $publicKey);
        copy($encrypted, $misnamed);
        expect(RestoreFiles::fingerprint($encrypted))->toBe(BackupArchive::fingerprint($publicKey))
            ->and(fn () => RestoreFiles::fingerprint($misnamed))->toThrow(BackupFormatException::class, 'backup filename')
            ->and(fn () => RestoreFiles::fingerprint($plain))->toThrow(BackupFormatException::class, 'This backup is not encrypted');
    } finally {
        sodium_memzero($pair);
    }
});

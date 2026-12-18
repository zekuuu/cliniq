<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperInstallation;
use App\DeveloperConsole\DeveloperRestoreTransport;
use Illuminate\Support\Facades\File;

it('names each recent job by what it did, newest first', function (): void {
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cliniq-jobs-'.bin2hex(random_bytes(6));
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));
    app()->useStoragePath($folder);
    $runtime = app(DeveloperInstallation::class)->runtimeDirectory();
    File::ensureDirectoryExists($runtime);
    $old = str_repeat('a', 32);
    $new = str_repeat('b', 32);
    File::put("{$runtime}/restore-{$old}.json", '{"state":"succeeded"}');
    File::put("{$runtime}/restore-{$old}.label", 'Back up now');
    touch("{$runtime}/restore-{$old}.json", time() - 60);
    File::put("{$runtime}/restore-{$new}.json", '{"state":"failed"}');

    expect(app(DeveloperRestoreTransport::class)->recent())->toBe([
        ['job' => $new, 'updatedAt' => filemtime("{$runtime}/restore-{$new}.json"), 'state' => 'failed', 'label' => null],
        ['job' => $old, 'updatedAt' => time() - 60, 'state' => 'succeeded', 'label' => 'Back up now'],
    ]);
});

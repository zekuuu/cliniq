<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperActivityChain;
use App\DeveloperConsole\DeveloperActivityLog;
use Illuminate\Support\Facades\File;

it('detects changed, deleted and reordered activity records against the retained head', function (): void {
    $chain = new DeveloperActivityChain(random_bytes(32));
    $first = $chain->record(DeveloperActivityChain::GENESIS, '{"example":1}');
    $second = $chain->record($first['hash'], '{"example":2}');
    $third = $chain->record($second['hash'], '{"example":3}');
    $modified = array_replace($second, ['event' => '{"example":"changed"}']);

    expect($chain->verify([$first, $second, $third], $third['hash']))->toBeTrue()
        ->and($chain->verify([$first, $modified, $third], $third['hash']))->toBeFalse()
        ->and($chain->verify([$first, $third], $third['hash']))->toBeFalse()
        ->and($chain->verify([$first, $second], $third['hash']))->toBeFalse()
        ->and($chain->verify([], $third['hash']))->toBeFalse()
        ->and($chain->verify([$second, $first, $third], $third['hash']))->toBeFalse();
});

it('refuses to extend the journal after a logged action is deleted', function (): void {
    $directory = sys_get_temp_dir().'/cliniq-dev-journal-'.bin2hex(random_bytes(12));
    File::ensureDirectoryExists($directory, 0700);
    $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($directory));
    $path = $directory.'/activity.log';
    $log = new DeveloperActivityLog(new DeveloperActivityChain(random_bytes(32)), $path, $directory.'/checkpoint');

    $log->append('sign-in', 'signed-in');
    $first = File::get($path);
    $log->append('student-record', 'opened', 'student', '42');
    expect(File::get($path))->toStartWith($first)->not->toBe($first);
    expect(iterator_to_array($log->entries()))->toHaveCount(2);
    File::put($path, $first);

    expect(fn () => $log->append('sign-out', 'signed-out'))->toThrow(RuntimeException::class, 'Developer activity integrity check failed.')
        ->and(fn () => iterator_to_array($log->entries()))->toThrow(RuntimeException::class, 'Developer activity integrity check failed.')
        ->and(File::get($path))->toBe($first);
});

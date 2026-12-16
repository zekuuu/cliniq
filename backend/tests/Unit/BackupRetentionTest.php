<?php

declare(strict_types=1);

use App\Modules\BackupVerification\Services\BackupRetention;
use Carbon\CarbonImmutable;

// ADR-099: GFS rotation. Every backup of the last 2 days, then the newest of each day (30 days),
// of each week (12 weeks) and of each month (12 months).
it('keeps a GFS rotation, so sign-out backups no longer push out older history', function () {
    $now = CarbonImmutable::parse('2026-11-30 10:00', 'Asia/Manila');
    $files = ['cliniq-notes.zip'];
    for ($day = CarbonImmutable::parse('2025-09-01', 'Asia/Manila'); $day <= $now; $day = $day->addDay()) {
        $files[] = 'cliniq-'.$day->format('Y-m-d').'_at_16-00.zip';
        $files[] = 'cliniq-'.$day->format('Y-m-d').'_at_09-15.zip'; // a sign-out backup
    }
    $expired = BackupRetention::expired($files, $now);
    $kept = array_values(array_diff($files, $expired));

    expect($kept)->toContain('cliniq-2026-11-29_at_09-15.zip') // the last 2 days: everything
        ->and($expired)->toContain('cliniq-2026-11-28_at_09-15.zip') // older: one per day
        ->and($kept)->toContain('cliniq-2026-11-28_at_16-00.zip')
        ->and($kept)->toContain('cliniq-2026-11-01_at_16-00.zip') // 29 days ago: daily
        ->and($expired)->toContain('cliniq-2026-10-30_at_16-00.zip') // 31 days; its week keeps Nov 1
        ->and($kept)->toContain('cliniq-2026-09-20_at_16-00.zip') // the 12th week's newest
        ->and($expired)->toContain('cliniq-2026-09-13_at_16-00.zip') // 13 weeks back, not a month's newest
        ->and($kept)->toContain('cliniq-2025-12-31_at_16-00.zip') // the 12th month's newest
        ->and($expired)->toContain('cliniq-2025-11-30_at_16-00.zip') // 13 months back
        ->and($kept)->toContain('cliniq-notes.zip') // no date in the name: never deleted
        ->and(count($kept))->toBeLessThan(75);
});

it('rotates encrypted and legacy files together without deleting unrelated or partial files', function () {
    $old = 'cliniq-2025-09-01_at_16-00';
    $day = 'cliniq-2026-11-22_at_16-00';
    $files = [$old.'.zip', $old.'-2.zip.enc', $day.'.zip', $day.'.zip.enc', $day.'-2.zip.enc', $old.'.zip.enc.part', 'cliniq-notes.zip.enc'];
    $now = CarbonImmutable::parse('2026-11-30 16:00:00');
    $expired = BackupRetention::expired($files, $now);
    expect($expired)->toContain($old.'.zip', $old.'-2.zip.enc', $day.'.zip', $day.'.zip.enc')
        ->not->toContain($day.'-2.zip.enc', $old.'.zip.enc.part', 'cliniq-notes.zip.enc');
});

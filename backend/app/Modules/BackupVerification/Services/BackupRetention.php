<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use Carbon\CarbonImmutable;

/**
 * Which backup files a location keeps (ADR-099): GFS rotation. Every backup of the last 2 days,
 * then the newest of each day for 30 days, of each week for 12 weeks and of each month for 12
 * months. Sign-out backups therefore no longer push out older history. A file whose name carries
 * no date is never deleted.
 */
final class BackupRetention
{
    public const ALL_DAYS = 2;

    public const DAILY = 30;

    public const WEEKLY = 12;

    public const MONTHLY = 12;

    /**
     * @param  list<string>  $files  paths or names like `cliniq-2026-11-19_at_20-19.zip`
     * @return list<string> the files to delete
     */
    public static function expired(array $files, CarbonImmutable $now): array
    {
        $dated = [];
        foreach ($files as $file) {
            $name = basename(str_replace('\\', '/', $file));
            if (preg_match('/^cliniq-(\d{4}-\d{2}-\d{2})_(?:at_)?(\d{2})-?(\d{2})(?:-([0-9]+))?\.zip(\.enc)?$/D', $name, $m) === 1) {
                [$year, $month, $day] = array_map('intval', explode('-', $m[1]));
                if (checkdate($month, $day, $year) && (int) $m[2] < 24 && (int) $m[3] < 60) {
                    $dated[$file] = [CarbonImmutable::parse("{$m[1]} {$m[2]}:{$m[3]}", $now->getTimezone()), isset($m[5]), (int) (($m[4] ?? '') ?: 1)];
                }
            }
        }
        uasort($dated, fn (array $a, array $b): int => $b <=> $a); // newest first, with encrypted files first on a tie
        $today = $now->startOfDay();
        $weeksFrom = $today->startOfWeek()->subWeeks(self::WEEKLY - 1);
        $monthsFrom = $today->startOfMonth()->subMonths(self::MONTHLY - 1);
        $keep = [];
        $seen = [];
        foreach ($dated as $file => [$at]) {
            $days = (int) $at->startOfDay()->diffInDays($today, true);
            $buckets = [
                ['all', $file, $days < self::ALL_DAYS],
                ['day', $at->format('Y-m-d'), $days < self::DAILY],
                ['week', $at->format('o-W'), $at >= $weeksFrom],
                ['month', $at->format('Y-m'), $at >= $monthsFrom],
            ];
            foreach ($buckets as [$kind, $key, $inRange]) {
                if ($inRange && ! isset($seen[$kind][$key])) {
                    $seen[$kind][$key] = true;
                    $keep[$file] = true;
                }
            }
        }

        return array_keys(array_diff_key($dated, $keep));
    }
}

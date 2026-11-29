<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Services;

use App\Shared\Settings\SettingsService;
use App\Shared\Support\ClinicTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The automatic backup's timing (ADR-098). The scheduler checks every minute: a backup is due when
 * none has run (any result) since the latest nightly time that has passed, so a day the clinic PC
 * was off at 16:00 is caught up within a minute of it starting again. Each check is a heartbeat; a
 * day without one means Windows Task Scheduler is not running `schedule:run`.
 */
class BackupSchedule
{
    private const HEARTBEAT = 'cliniq.scheduler.last_tick';

    public function __construct(private readonly SettingsService $settings) {}

    public function isDue(?CarbonImmutable $now = null): bool
    {
        return ! DB::table('backup_logs')->where('ran_at', '>=', $this->lastSlot($now ?? CarbonImmutable::now()))->exists();
    }

    public function tick(): void
    {
        Cache::forever(self::HEARTBEAT, CarbonImmutable::now()->toIso8601String());
    }

    /** @return array{nextAt: string, missed: bool, schedulerRunning: bool, schedulerLastSeenAt: string|null} */
    public function summary(): array
    {
        $now = CarbonImmutable::now();
        $tick = Cache::get(self::HEARTBEAT);
        $seen = is_string($tick) ? CarbonImmutable::parse($tick) : null;
        $next = $this->lastSlot($now)->addDay();

        return [
            'nextAt' => ClinicTime::iso($next),
            'missed' => $this->isDue($now),
            'schedulerRunning' => $seen !== null && $seen->greaterThan($now->subDay()),
            'schedulerLastSeenAt' => $seen === null ? null : ClinicTime::iso($seen),
        ];
    }

    /** The latest daily backup time (`backup_time`, ADR-099) that has passed: today's if it is past, else yesterday's. */
    private function lastSlot(CarbonImmutable $now): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->settings->string('backup_time')));
        $today = $now->setTime($hour, $minute);

        return $today->lessThanOrEqualTo($now) ? $today : $today->subDay();
    }
}

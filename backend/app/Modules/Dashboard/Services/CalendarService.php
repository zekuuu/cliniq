<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\AuditLog\DatabaseAuditLogger;
use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Settings\SettingsService;
use App\Shared\Support\ClinicTime;
use App\Shared\Support\Row;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * The Dashboard calendar's two editable or synced layers: Staff and Admin events (ADR-019, ADR-042)
 * and read-only national holidays (ADR-020), synced monthly from a URL when online (Zean, November 13, 2026),
 * or on demand from Settings (ADR-102).
 */
final class CalendarService
{
    public const TITLE_MAX = 60;

    private const KINDS = ['regular', 'special-non-working', 'special-working', 'islamic'];

    /** One holiday sync at a time: the Settings button, the command and the hourly job (ADR-102). */
    public const SYNC_LOCK = 'cliniq:holiday-sync';

    /** The default source, our own repository's bundled list (config/cliniq.php). */
    private const PROJECT_SOURCE = 'https://raw.githubusercontent.com/zekuuu/cliniq/';

    private const OFF_MESSAGE = 'Automatic sync is off: no holiday source is set.';

    private const BUSY_MESSAGE = 'A holiday sync is already running. Try again in a minute.';

    public function __construct(private readonly AuditLogger $audit, private readonly SettingsService $settings, private readonly BackupSchedule $schedule) {}

    /** @return list<array{id: string, title: string, startDate: string, endDate: string|null}> events overlapping the period, earliest first */
    public function events(string $from, string $to): array
    {
        return array_values(DB::table('calendar_events')->whereNull('deleted_at')->where('start_date', '<=', $to)->where('last_date', '>=', $from)->orderBy('start_date')->orderBy('title')->get()
            ->map(fn (object $e): array => ['id' => (string) Row::int($e, 'id'), 'title' => (string) Row::str($e, 'title'), 'startDate' => (string) Row::str($e, 'start_date'), 'endDate' => Row::str($e, 'end_date')])->all());
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed> `CalendarEvent`
     */
    public function save(array $in, ?int $id, int $userId, string $role): array
    {
        $before = $id === null ? null : $this->find($id);
        $row = self::clean($in);

        return DB::transaction(function () use ($before, $id, $row, $userId, $role): array {
            if ($id === null) {
                $id = DB::table('calendar_events')->insertGetId($row + ['created_by_user_id' => $userId]);
            } else {
                DB::table('calendar_events')->where('id', $id)->update($row);
            }
            $after = $this->find($id);
            $changed = $before === null ? [] : array_values(array_filter(['title', 'startDate', 'endDate'], fn (string $f): bool => $before[$f] !== $after[$f]));
            $this->log($userId, $role, $before === null ? AuditAction::Create : AuditAction::Update, $id, $before === null ? null : DatabaseAuditLogger::changedSummary($changed));

            return $after;
        });
    }

    /** Keep a deleted event for the short Undo window and its audit history (ADR-089). */
    public function delete(int $id, int $userId, string $role): void
    {
        $this->find($id);
        DB::transaction(function () use ($id, $userId, $role): void {
            DB::table('calendar_events')->where('id', $id)->update(['deleted_at' => CarbonImmutable::now()]);
            $this->log($userId, $role, AuditAction::Delete, $id, null);
        });
    }

    /** @return array<string, mixed> */
    public function restore(int $id, int $userId, string $role): array
    {
        return DB::transaction(function () use ($id, $userId, $role): array {
            $row = DB::table('calendar_events')->where('id', $id)->lockForUpdate()->first();
            abort_if($row === null, 404);
            abort_if($row->deleted_at === null, 409, 'This event is already active.');
            DB::table('calendar_events')->where('id', $id)->update(['deleted_at' => null]);
            $this->log($userId, $role, AuditAction::Update, $id, 'Restored deleted event');

            return $this->find($id);
        });
    }

    /**
     * `staleAfterDays` is `holiday_stale_days`: the calendar warns when the last good sync is older (ADR-020, ADR-101).
     *
     * @return array{holidays: list<array{date: string, name: string, kind: string, confirmed: bool}>, years: list<int>, lastUpdated: string|null, source: string, staleAfterDays: int}
     */
    public function holidays(string $from, string $to): array
    {
        $last = DB::table('holiday_sync_runs')->where('status', 'ok')->orderByDesc('ran_at')->orderByDesc('id')->first();

        return [
            'holidays' => array_values(DB::table('holidays')->whereBetween('holiday_date', [$from, $to])->orderBy('holiday_date')->orderBy('name')->get()
                ->map(fn (object $h): array => ['date' => (string) Row::str($h, 'holiday_date'), 'name' => (string) Row::str($h, 'name'), 'kind' => (string) Row::str($h, 'kind'), 'confirmed' => Row::str($h, 'is_confirmed') === '1'])->all()),
            'years' => array_values(DB::table('holidays')->selectRaw('DISTINCT YEAR(holiday_date) AS y')->orderBy('y')->pluck('y')->map(fn (mixed $y): int => (int) Row::toInt($y))->all()),
            'lastUpdated' => $last === null ? null : substr((string) Row::str($last, 'ran_at'), 0, 10),
            'source' => $last === null ? '' : (string) Row::str($last, 'source'),
            'staleAfterDays' => $this->settings->int('holiday_stale_days'),
        ];
    }

    /**
     * Fetches the holidays when the last good sync is 30 or more days old (or `$force`), from a URL or
     * a local file in the bundled `holidays-ph.json` format. A failure keeps the last good data and is
     * logged; the hourly check (7:00 to 17:00) tries again within the hour. An empty source is "off":
     * nothing is fetched or recorded. One sync at a time across the button, the command and the
     * scheduler (`SYNC_LOCK`, ADR-102). `$onlyYears` limits the replace to those years (the Settings
     * button: this year and next, ADR-102); null replaces every year the source lists. Never throws.
     *
     * @param  list<int>|null  $onlyYears
     * @return array{status: 'ok'|'skipped'|'off'|'busy'|'failed', message: string, new?: int, changed?: int, runId?: int}
     */
    public function sync(bool $force, ?string $file, ?array $onlyYears = null): array
    {
        $lastOk = DB::table('holiday_sync_runs')->where('status', 'ok')->max('ran_at');
        if (! $force && $file === null && is_string($lastOk) && CarbonImmutable::parse($lastOk)->greaterThan(CarbonImmutable::now()->subDays(30))) {
            return ['status' => 'skipped', 'message' => 'Holidays are up to date.'];
        }
        $source = $file ?? config()->string('cliniq.holiday_source_url');
        if ($source === '') {
            return ['status' => 'off', 'message' => self::OFF_MESSAGE];
        }
        $lock = Cache::lock(self::SYNC_LOCK, 120);
        if (! $lock->get()) {
            return ['status' => 'busy', 'message' => self::BUSY_MESSAGE];
        }
        try {
            return $this->fetchAndReplace($source, $file !== null, $onlyYears);
        } finally {
            $lock->release();
        }
    }

    /**
     * The Settings button (ADR-102): a forced fetch of this year and next, an audit entry with counts only.
     *
     * @return array{new: int, changed: int, status: array<string, mixed>}
     */
    public function syncFromSettings(int $userId, string $role): array
    {
        $year = (int) substr(ClinicTime::today(), 0, 4);
        $result = $this->sync(true, null, [$year, $year + 1]);
        if ($result['status'] === 'off') {
            throw new BusinessRuleViolation('holiday_source_off', self::OFF_MESSAGE);
        }
        if ($result['status'] === 'busy') {
            throw new BusinessRuleViolation('holiday_sync_running', self::BUSY_MESSAGE);
        }
        $ok = $result['status'] === 'ok';
        $this->audit->record(new AuditEvent(
            actorId: (string) $userId, actorRole: $role, action: AuditAction::Update, targetType: AuditTarget::HolidaySync,
            targetId: (string) ($result['runId'] ?? 0), targetLabel: null, at: CarbonImmutable::now(),
            summary: $ok ? 'Synced holidays from Settings: '.($result['new'] ?? 0).' new, '.($result['changed'] ?? 0).' changed' : 'Holiday sync from Settings failed',
        ));
        if (! $ok) {
            $reason = self::reason(Row::text(DB::table('holiday_sync_runs')->where('id', $result['runId'] ?? 0)->value('error_message')));
            throw new BusinessRuleViolation('holiday_sync_failed', ucfirst($reason).'. The saved list is unchanged.');
        }

        return ['new' => $result['new'] ?? 0, 'changed' => $result['changed'] ?? 0, 'status' => $this->syncStatus()];
    }

    /**
     * What Settings shows about the list (ADR-102). Never the URL, a path or a raw error: a failure is
     * a plain reason. `nextAutomaticAt` is the first hourly check (7:00 to 17:00) on or after the last
     * good sync plus 30 days; `schedulerRunning` is the backup scheduler's heartbeat (ADR-098).
     *
     * @return array<string, mixed> `HolidaySyncStatus`
     */
    public function syncStatus(): array
    {
        $lastOk = DB::table('holiday_sync_runs')->where('status', 'ok')->orderByDesc('ran_at')->orderByDesc('id')->first();
        $latest = DB::table('holiday_sync_runs')->orderByDesc('ran_at')->orderByDesc('id')->first();
        $failed = $latest !== null && Row::str($latest, 'status') === 'failed' ? $latest : null;
        $url = config()->string('cliniq.holiday_source_url');
        $okAt = $lastOk === null ? null : CarbonImmutable::parse((string) Row::str($lastOk, 'ran_at'));

        return [
            'sourceSet' => $url !== '',
            'sourceName' => str_starts_with($url, self::PROJECT_SOURCE) ? 'Holiday list from the CLINIQ project (dates from the Official Gazette)' : null,
            'sourceLabel' => $lastOk === null ? '' : (string) Row::str($lastOk, 'source'),
            'lastSyncedAt' => $okAt === null ? null : ClinicTime::iso($okAt),
            'years' => array_values(DB::table('holidays')->selectRaw('DISTINCT YEAR(holiday_date) AS y')->orderBy('y')->pluck('y')->map(fn (mixed $y): int => (int) Row::toInt($y))->all()),
            'holidayCount' => DB::table('holidays')->count(),
            'lastFailure' => $failed === null ? null : ['at' => ClinicTime::iso(CarbonImmutable::parse((string) Row::str($failed, 'ran_at'))), 'reason' => self::reason((string) Row::str($failed, 'error_message'))],
            'nextAutomaticAt' => $url === '' ? null : ClinicTime::iso(self::nextCheck($okAt, CarbonImmutable::now())),
            'schedulerRunning' => $this->schedule->summary()['schedulerRunning'],
        ];
    }

    /** The first hourly check (on the hour, 7:00 to 17:00, `routes/console.php`) at or after the list turns 30 days old. */
    public static function nextCheck(?CarbonImmutable $lastOk, CarbonImmutable $now): CarbonImmutable
    {
        $due = $lastOk === null ? $now : $lastOk->addDays(30)->max($now);
        $at = $due->format('i:s.u') === '00:00.000000' ? $due : $due->startOfHour()->addHour();
        if ($at->hour < 7) {
            return $at->setTime(7, 0);
        }

        return $at->hour > 17 ? $at->addDay()->setTime(7, 0) : $at;
    }

    /** A stored failure as plain words (ADR-102): never the raw exception, the URL or a path. */
    private static function reason(string $error): string
    {
        return match (true) {
            str_starts_with($error, 'No holiday source') => 'no holiday source is set',
            str_starts_with($error, 'The holiday source') => 'the holiday source had no usable holidays',
            default => 'could not reach the holiday source',
        };
    }

    /**
     * @param  list<int>|null  $onlyYears
     * @return array{status: 'ok'|'failed', message: string, new?: int, changed?: int, runId: int}
     */
    private function fetchAndReplace(string $source, bool $isFile, ?array $onlyYears): array
    {
        $year = (int) substr(ClinicTime::today(), 0, 4);
        $years = $year.','.($year + 1);
        try {
            $body = $isFile ? (string) @file_get_contents($source) : Http::timeout(15)->get($source)->throw()->body();
            $data = json_decode($body, true);
            $list = is_array($data) && is_array($data['holidays'] ?? null) ? $data['holidays'] : null;
            if ($list === null || $list === []) {
                throw new \RuntimeException('The holiday source returned no holidays.');
            }
            $rows = [];
            foreach ($list as $h) {
                $h = is_array($h) ? $h : [];
                $date = Row::text($h['date'] ?? '');
                $name = mb_substr(trim(Row::text($h['name'] ?? '')), 0, 120);
                $kind = Row::text($h['kind'] ?? '');
                if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) === 1 && $name !== '' && in_array($kind, self::KINDS, true)
                    && ($onlyYears === null || in_array((int) substr($date, 0, 4), $onlyYears, true))) {
                    $rows[$date.'|'.mb_strtolower($name)] = ['holiday_date' => $date, 'name' => $name, 'kind' => $kind, 'is_confirmed' => ($h['confirmed'] ?? true) === false ? 0 : 1];
                }
            }
            if ($rows === []) {
                throw new \RuntimeException('The holiday source had no usable entries.');
            }
            $label = mb_substr(Row::text(is_array($data['meta'] ?? null) ? ($data['meta']['source'] ?? 'Holiday list') : 'Holiday list'), 0, 60);

            return DB::transaction(function () use ($rows, $label, $years): array {
                $now = CarbonImmutable::now();
                $listed = array_values(array_unique(array_map(fn (array $r): string => substr($r['holiday_date'], 0, 4), $rows)));
                $old = [];
                foreach (DB::table('holidays')->whereIn(DB::raw('YEAR(holiday_date)'), $listed)->get() as $o) {
                    $old[Row::str($o, 'holiday_date').'|'.mb_strtolower((string) Row::str($o, 'name'))] = [(string) Row::str($o, 'kind'), (int) Row::int($o, 'is_confirmed')];
                }
                // "Changed" counts a different kind or confirmed flag, and a holiday the source no longer lists (ADR-102).
                $new = count(array_diff_key($rows, $old));
                $changed = count(array_diff_key($old, $rows));
                foreach (array_intersect_key($rows, $old) as $k => $r) {
                    $changed += $old[$k] !== [$r['kind'], $r['is_confirmed']] ? 1 : 0;
                }
                // The years the source lists are replaced as a whole; other years keep their last good data.
                DB::table('holidays')->whereIn(DB::raw('YEAR(holiday_date)'), $listed)->delete();
                foreach (array_chunk(array_values($rows), 200) as $chunk) {
                    DB::table('holidays')->insert(array_map(fn (array $r): array => $r + ['source' => $label, 'synced_at' => $now], $chunk));
                }
                $runId = DB::table('holiday_sync_runs')->insertGetId(['ran_at' => $now, 'source' => $label, 'years_requested' => $years, 'status' => 'ok', 'records_upserted' => count($rows)]);

                return ['status' => 'ok', 'message' => count($rows).' holidays loaded.', 'new' => $new, 'changed' => $changed, 'runId' => $runId];
            });
        } catch (\Throwable $e) {
            $runId = DB::table('holiday_sync_runs')->insertGetId(['ran_at' => CarbonImmutable::now(), 'source' => $isFile ? 'local file' : 'url', 'years_requested' => $years, 'status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 500)]);

            return ['status' => 'failed', 'message' => 'Holiday sync failed; the last good list stays. It tries again at the next hourly check (7:00 to 17:00).', 'runId' => $runId];
        }
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        $e = DB::table('calendar_events')->where('id', $id)->whereNull('deleted_at')->first();
        abort_if($e === null, 404);
        $at = fn (string $c): string => ClinicTime::iso(CarbonImmutable::parse((string) Row::str($e, $c)));

        return [
            'id' => (string) $id, 'title' => (string) Row::str($e, 'title'), 'startDate' => (string) Row::str($e, 'start_date'), 'endDate' => Row::str($e, 'end_date'),
            'createdByUserId' => (string) Row::int($e, 'created_by_user_id'), 'createdAt' => $at('created_at'), 'updatedAt' => $at('updated_at'),
        ];
    }

    /**
     * `validateCalendarEvent`: field messages, all at once.
     *
     * @param  array<string, mixed>  $in
     * @return array{title: string, start_date: string, end_date: string|null}
     */
    private static function clean(array $in): array
    {
        $title = trim(Row::text($in['title'] ?? ''));
        $start = Row::text($in['startDate'] ?? '');
        $end = Row::text($in['endDate'] ?? '');
        $real = fn (string $d): bool => ($x = \DateTimeImmutable::createFromFormat('!Y-m-d', $d)) !== false && $x->format('Y-m-d') === $d;
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Enter a title for the event.';
        } elseif (mb_strlen($title) > self::TITLE_MAX) {
            $errors['title'] = 'Keep the title to '.self::TITLE_MAX.' characters or fewer.';
        }
        if ($start === '') {
            $errors['startDate'] = 'Choose the date the event starts.';
        } elseif (! $real($start)) {
            $errors['startDate'] = 'Enter a valid start date.';
        }
        if ($end !== '') {
            if (! $real($end)) {
                $errors['endDate'] = 'Enter a valid end date.';
            } elseif (! isset($errors['startDate']) && $end < $start) {
                $errors['endDate'] = "The end date can't be before the start date.";
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return ['title' => $title, 'start_date' => $start, 'end_date' => $end !== '' && $end !== $start ? $end : null];
    }

    private function log(int $userId, string $role, AuditAction $action, int $id, ?string $summary): void
    {
        $this->audit->record(new AuditEvent(
            actorId: (string) $userId, actorRole: $role, action: $action, targetType: AuditTarget::CalendarEvent,
            targetId: (string) $id, targetLabel: null, at: CarbonImmutable::now(), summary: $summary,
        ));
    }
}

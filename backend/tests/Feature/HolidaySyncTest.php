<?php

declare(strict_types=1);

use App\Modules\Dashboard\Services\CalendarService;
use App\Modules\UserManagement\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/* "Sync holidays now" in Settings (ADR-102). The fetch is always faked: no test reaches the network. */

beforeEach(function () {
    $this->travelTo('2026-11-10 09:00:00');
    $this->staff = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $row = fn (string $date, string $name, string $kind = 'regular') => ['holiday_date' => $date, 'name' => $name, 'kind' => $kind, 'is_confirmed' => 1, 'source' => 'Before', 'synced_at' => '2026-10-01 09:00:00'];
    DB::table('holidays')->insert([
        $row('2025-12-25', 'Christmas Day'),
        $row('2026-11-30', 'Bonifacio Day'),
        $row('2026-12-24', 'Christmas Eve', 'regular'),
        $row('2026-12-31', 'Dropped Day', 'special-non-working'),
    ]);
    DB::table('holiday_sync_runs')->insert(['ran_at' => '2026-10-01 09:00:00', 'source' => 'Before', 'years_requested' => '2026,2027', 'status' => 'ok', 'records_upserted' => 4]);
    $this->source = ['meta' => ['source' => 'Official Gazette (test)'], 'holidays' => [
        ['date' => '2025-12-30', 'name' => 'Rizal Day', 'kind' => 'regular'],
        ['date' => '2026-11-30', 'name' => 'Bonifacio Day', 'kind' => 'regular'],
        ['date' => '2026-12-24', 'name' => 'Christmas Eve', 'kind' => 'special-non-working'],
        ['date' => '2027-01-01', 'name' => "New Year's Day", 'kind' => 'regular'],
        ['date' => '2028-01-01', 'name' => "New Year's Day", 'kind' => 'regular'],
    ]];
});

it('syncs this year and next for Staff, counts new and changed, and audits counts only', function () {
    Http::fake(['*' => Http::response($this->source)]);
    signIn($this->staff);
    $data = $this->postJson('/api/calendar/holidays/sync')->assertOk()->json('data');

    // New: 2027 New Year. Changed: Christmas Eve's kind, and Dropped Day (no longer listed).
    expect($data['new'])->toBe(1)->and($data['changed'])->toBe(2)
        ->and($data['status']['years'])->toBe([2025, 2026, 2027])->and($data['status']['holidayCount'])->toBe(4)
        ->and($data['status']['sourceLabel'])->toBe('Official Gazette (test)')
        // Other years in the file are ignored by the button; 2025 keeps its last good data.
        ->and(DB::table('holidays')->whereYear('holiday_date', 2025)->pluck('name')->all())->toBe(['Christmas Day'])
        ->and(DB::table('holidays')->whereYear('holiday_date', 2028)->count())->toBe(0)
        ->and(DB::table('holiday_sync_runs')->orderByDesc('id')->value('years_requested'))->toBe('2026,2027');
    $audit = DB::table('audit_logs')->where('target_type', 'holiday-sync')->first();
    expect($audit->action_type)->toBe('update')->and($audit->summary)->toBe('Synced holidays from Settings: 1 new, 2 changed')
        ->and($audit->actor_user_id)->toBe($this->staff->id);

    // The calendar reads the same last good sync.
    $this->getJson('/api/calendar/holidays?from=2027-01-01&to=2027-01-31')->assertJsonPath('data.lastUpdated', '2026-11-10')
        ->assertJsonPath('data.source', 'Official Gazette (test)');
});

it('says nothing changed when the list is the same', function () {
    Http::fake(['*' => Http::response($this->source)]);
    signIn($this->admin); // both roles sync, like running a backup
    $this->postJson('/api/calendar/holidays/sync')->assertOk();
    $this->travel(31)->seconds();
    $this->postJson('/api/calendar/holidays/sync')->assertOk()->assertJsonPath('data.new', 0)->assertJsonPath('data.changed', 0);
});

it('keeps the list on a failed fetch, records the failed run, and shows a plain reason', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 6: Could not resolve host raw.githubusercontent.com'));
    signIn($this->staff);
    $this->postJson('/api/calendar/holidays/sync')->assertStatus(409)
        ->assertJsonPath('rule', 'holiday_sync_failed')
        ->assertJsonPath('message', 'Could not reach the holiday source. The saved list is unchanged.');

    expect(DB::table('holidays')->count())->toBe(4)
        ->and(DB::table('holiday_sync_runs')->orderByDesc('id')->value('status'))->toBe('failed')
        ->and(DB::table('audit_logs')->where('target_type', 'holiday-sync')->value('summary'))->toBe('Holiday sync from Settings failed');
    $status = $this->getJson('/api/calendar/holidays/sync')->assertOk();
    expect($status->json('data.lastFailure'))->toBe(['at' => '2026-11-10T09:00:00+08:00', 'reason' => 'could not reach the holiday source'])
        ->and($status->json('data.lastSyncedAt'))->toBe('2026-10-01T09:00:00+08:00')
        ->and($status->content())->not->toContain('githubusercontent')->not->toContain('cURL');
});

it('limits each person to one click per 30 seconds, with a plain message', function () {
    Http::fake(['*' => Http::response($this->source)]);
    signIn($this->staff);
    $this->postJson('/api/calendar/holidays/sync')->assertOk();
    $this->postJson('/api/calendar/holidays/sync')->assertStatus(429)->assertJsonPath('message', 'Wait 30 seconds before syncing the holidays again.');
    $this->travel(31)->seconds();
    $this->postJson('/api/calendar/holidays/sync')->assertOk();
});

it('runs one sync at a time across the button, the command and the hourly job', function () {
    Http::fake(['*' => Http::response($this->source)]);
    $lock = Cache::lock(CalendarService::SYNC_LOCK, 120);
    expect($lock->get())->toBeTrue();
    signIn($this->staff);
    $this->postJson('/api/calendar/holidays/sync')->assertStatus(409)->assertJsonPath('rule', 'holiday_sync_running')
        ->assertJsonPath('message', 'A holiday sync is already running. Try again in a minute.');
    $this->artisan('cliniq:sync-holidays --force')->expectsOutput('A holiday sync is already running. Try again in a minute.')->assertSuccessful();
    expect(DB::table('holiday_sync_runs')->count())->toBe(1);
    $lock->release();
    $this->artisan('cliniq:sync-holidays --force')->expectsOutput('5 holidays loaded.')->assertSuccessful();
});

it('refuses the button and records nothing when no source is set', function () {
    config(['cliniq.holiday_source_url' => '']);
    signIn($this->staff);
    $this->getJson('/api/calendar/holidays/sync')->assertJsonPath('data.sourceSet', false)->assertJsonPath('data.nextAutomaticAt', null)
        ->assertJsonPath('data.sourceName', null);
    $this->postJson('/api/calendar/holidays/sync')->assertStatus(409)->assertJsonPath('rule', 'holiday_source_off')
        ->assertJsonPath('message', 'Automatic sync is off: no holiday source is set.');
    expect(DB::table('holiday_sync_runs')->count())->toBe(1)->and(DB::table('audit_logs')->where('target_type', 'holiday-sync')->count())->toBe(0);
});

it('shows the status: the source in plain words, the next automatic fetch, and the scheduler heartbeat', function () {
    signIn($this->staff);
    $this->getJson('/api/calendar/holidays/sync')->assertOk()
        ->assertJsonPath('data.sourceSet', true)
        ->assertJsonPath('data.sourceName', 'Holiday list from the CLINIQ project (dates from the Official Gazette)')
        ->assertJsonPath('data.sourceLabel', 'Before')
        ->assertJsonPath('data.lastFailure', null)
        // Last good sync October 1, 09:00; 30 days later is October 31, 09:00, already past: the next hourly check.
        ->assertJsonPath('data.nextAutomaticAt', '2026-11-10T09:00:00+08:00')
        ->assertJsonPath('data.schedulerRunning', false);
});

it('finds the first hourly check at or after the list turns 30 days old', function () {
    $at = fn (string $t) => CarbonImmutable::parse($t);
    $next = fn (?string $last, string $now) => CalendarService::nextCheck($last === null ? null : $at($last), $at($now))->format('Y-m-d H:i');
    expect($next(null, '2026-11-10 09:20'))->toBe('2026-11-10 10:00')
        ->and($next('2026-11-01 10:15', '2026-11-10 09:20'))->toBe('2026-12-01 11:00')
        ->and($next('2026-11-01 17:30', '2026-11-10 09:20'))->toBe('2026-12-02 07:00')
        ->and($next('2026-11-01 18:30', '2026-11-10 09:20'))->toBe('2026-12-02 07:00')
        ->and($next('2026-11-01 05:00', '2026-11-10 09:20'))->toBe('2026-12-01 07:00')
        ->and($next('2026-11-01 17:00', '2026-11-10 09:20'))->toBe('2026-12-01 17:00')
        ->and($next('2026-11-01 18:00', '2026-11-10 09:20'))->toBe('2026-12-02 07:00');
});

it('checks on the hour from 7:00 to 17:00, school time, with a 10-minute overlap lock', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'cliniq:sync-holidays'));
    expect($event->expression)->toBe('0 7-17 * * *')->and($event->withoutOverlapping)->toBeTrue()->and($event->expiresAt)->toBe(10);
});

it('refuses a signed-out request', function () {
    $this->postJson('/api/calendar/holidays/sync')->assertUnauthorized();
    $this->getJson('/api/calendar/holidays/sync')->assertUnauthorized();
});

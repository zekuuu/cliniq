# ADR-102: Sync the holidays from Settings

**Date:** Tuesday, December 01, 2026 — 01:30 PHT; follow-up answers Tuesday, December 01, 2026 — 09:59 PHT, see "Follow-up answers" below.
**Status:** Accepted by Zean in the request "Can we add like to sync holidays in settings." (Monday, November 30, 2026), through the answers quoted below.
**Amends:** [ADR-020](ADR-020-Calendar-Holiday-Layer.md) item 8 (the sync can also be started by hand, and an empty source is "off"). The calendar's warning rules (ADR-020, ADR-101) are unchanged.
**Related:** [ADR-089](ADR-089-Undo-For-Reversible-Mutations.md) (Undo), [ADR-099](ADR-099-Backup-Settings-And-GFS-Retention.md) and [ADR-101](ADR-101-Defense-Readiness-Decisions.md) (both roles run backups), [ADR-098](ADR-098-Catch-Up-And-Visible-Nightly-Backup.md) (the scheduler heartbeat), [ADR-017](ADR-017-Audit-Entry-Summary-And-Role.md) (audit summaries). ADR-103 (Windows Task Scheduler install script) is a separate decision made the same day.

## Context

Zean asked for "a button in Settings so the clinician can refresh the Philippine holiday list on demand, instead of waiting for the automatic job or running a command."

Checked in the code before deciding:

- No API route started a sync. `CalendarService::sync` ran only from `php artisan cliniq:sync-holidays` and the scheduler, and only when the last good sync was 30 or more days old (or with `--force`).
- The source (`CLINIQ_HOLIDAY_SOURCE_URL`) defaults to the bundled list in our own public repository, `https://raw.githubusercontent.com/zekuuu/cliniq/main/frontend/src/lib/mock-db/holidays-ph.json`, which is updated by hand through commits. The sync downloads the whole file and replaces every year it lists.
- A failed attempt is retried at the next hourly check, not "tomorrow" as the code comments and message said, because only successful runs count.
- `between('7:00', '18:00')` skips the 18:00 check, because its end is 18:00:00 sharp and `schedule:run` starts a moment later.
- An empty source recorded a failed run at every hourly check.
- `withoutOverlapping()` keeps the scheduler from running two copies at once, but it does not stop a run started by hand.
- Only synced rows live in `holidays`. Local no-class days are calendar events, and no stored count reads holidays, so a sync cannot change past numbers.

## Decision (Zean's answers)

1. **Placement:** a new "Holidays" section at the end of Settings, after "Automatic backup", in the same card style.
2. **Roles:** Staff and Admin, the same rule as running a backup (ADR-099, ADR-101). The Admin's intro line on Settings says so.
3. **Status:** the last successful sync (the app's date and time format), the source (the file's label, never a URL), the years covered and the holiday count ("2026–2027 · 40 holidays"), and, when the latest attempt failed, that attempt with a plain reason: "could not reach the holiday source", "the holiday source had no usable holidays" or "no holiday source is set". The raw error, the URL and any file path never reach the browser.
4. **Button:** "Sync holidays now", with the busy state on the button ("Syncing…", disabled while it runs) and "Synced" briefly after success.
   - Success toast: "Holidays updated. N new, M changed." When nothing changed: "Holidays are already up to date."
   - Error toast: "Could not reach the holiday source. The saved list is unchanged."
5. **Force, this year and next year only** (not the recommendation). A click always fetches, ignoring the 30-day rule, and replaces only this year and next year from the file. Other years in the file are ignored by the button. **The automatic job is unchanged:** it still replaces every year the file lists.
   - Checked for consistency: the run record's `years_requested` ("2026,2027") now describes exactly what the button replaced. The "N new, M changed" comparison covers the same two years. The calendar's "last good sync" (the latest `ok` run) moves with a button sync just as with the job.
   - One side effect: a button sync also resets the 30-day clock, so a year beyond next that appears in the file waits for the job's next fetch.
6. **Undo:** exempt, like backup runs (ADR-089). Holidays are read-only reference data (ADR-020), a sync only replaces them with the source's list, and the toast has no Undo.
7. **Offline:** no file import in the screen. `php artisan cliniq:sync-holidays --file=...` stays for the IT person. Offline, the clinician sees the error toast and the failed attempt in the section, and the saved list stays.
8. **Safety:** each person may click once every 30 seconds (named limiter `holiday-sync`, `Limit::perSecond(1, 30)` per user, message "Wait 30 seconds before syncing the holidays again."). A shared lock inside `CalendarService::sync` (`Cache::lock('cliniq:holiday-sync', 120)`) covers the button, the command and the hourly job, so only one sync runs at a time. While it is held, the button answers "A holiday sync is already running. Try again in a minute." and the command prints the same.
   - **How it meets the schedule's `withoutOverlapping()`:** that mutex only stops a second scheduled copy of `cliniq:sync-holidays`, and it is not changed here. The new lock is taken inside `sync()` and released when the fetch ends (at most 120 seconds if PHP dies), so a stale scheduler mutex never blocks the button, and the button never blocks the scheduler beyond one fetch.
9. **Audit:** manual syncs only. Action `update`, target type `holiday-sync` (its own "Holiday sync" module in the Audit Log), counts only: "Synced holidays from Settings: 2 new, 1 changed" or "Holiday sync from Settings failed". No holiday names, no URL.
10. **Automatic sync shown in the section:**
    - "Automatic sync: checks every hour from 7:00 to 17:00 and fetches when the list is 30 days old." (Originally "7:00 to 18:00"; changed by follow-up answer 1.)
    - The next automatic fetch: the first hourly check at or after the last good sync plus 30 days.
    - When the scheduler heartbeat (ADR-098) is older than a day: "Automatic sync is not running on this computer. Ask whoever set up CLINIQ to check the scheduler."
    - No count of unconfirmed holidays.
11. **Source:** keep the current GitHub source. Name it in plain words: "Holiday list from the CLINIQ project (dates from the Official Gazette)", followed by the file's label. The plain words are shown only while the URL is that repository; a different source shows its label alone.
12. **No source:** "Automatic sync is off: no holiday source is set." The button is disabled with that sentence as its accessible description. The hourly check, and any sync with no source, returns without fetching or writing a run row.
13. **Retry wording:** keep the hourly retry. The comments and the command's message now say it tries again at the next hourly check (7:00 to 17:00 since follow-up answer 1).

Implementation choices made in this build:

- **What "changed" counts:** a holiday whose kind or confirmed flag differs, and a holiday the source no longer lists. A holiday is matched by its date and name, so a holiday whose date moved counts as one new and one changed.
- **The schedule:** first `cron('0 7-18 * * *')`, so the 18:00 check that `between('7:00', '18:00')` skipped really ran. Superseded by follow-up answer 1: `cron('0 7-17 * * *')`.
- **A failure that is not a connection problem** uses its own plain reason in the toast: "The holiday source had no usable holidays. The saved list is unchanged." Approved by Zean (follow-up answer 3).

## Follow-up answers (Tuesday, December 01, 2026 — 09:59 PHT)

Zean's answers to the build's "Needs your call" items, relayed by the coordinating agent:

1. **School time, 7:00 to 17:00.** Zean: "make any 7-18 time to 7-17 so it will be on school time". The job is `cron('0 7-17 * * *')`. The last hourly check is 17:00, so the next automatic fetch moves to 7:00 the next morning after 17:00 (`nextCheck`, the mock, the Settings line, the docs).
2. **Stale lock: "Fix now: 10-minute lock".** `cliniq:sync-holidays` uses `withoutOverlapping(10)`, so a lock left by a power-off expires after 10 minutes, not 24 hours. That is safe for this job: a fetch times out after 15 seconds, and the shared sync lock (120 seconds, released at the end of each fetch) still allows only one sync at a time. Applying the same 10 minutes to `cliniq:backup --if-due` is **held for a question**: a backup can run longer than 10 minutes (the dump alone may take up to 600 seconds, then the zip and the copies), and `backup_logs` is written only at the end, so the every-minute `--if-due` would start a second backup once the lock expired.
   - **Backup half answered (Tuesday, December 01, 2026 — 10:05 PHT).** Zean chose "10-min lock + backup's own lock". `cliniq:backup --if-due` uses `withoutOverlapping(10)`. `BackupService::run` takes its own lock, `cliniq:backup-run`, with a 60-minute expiry, released in `finally` after success or failure. The nightly run, Back up now and the sign-out backup all share it. While it is held:
     - the scheduled `--if-due` check skips quietly;
     - Back up now answers 409 `rule_violated`, `backup_running`, "A backup is already running. Try again in a few minutes.";
     - the sign-out backup's process or deferred run stops without blocking the sign-out.
     A power-off now frees the schedule within 10 minutes and the backup lock within 60.
3. **The extra toast stays.** "The holiday source had no usable holidays. The saved list is unchanged." is approved.

## API

- `GET /api/calendar/holidays/sync` (Staff, Admin): `HolidaySyncStatus`.
- `POST /api/calendar/holidays/sync` (Staff, Admin; `throttle:holiday-sync`): `{ new, changed, status }`, or 409 `rule_violated` with `rule` `holiday_sync_failed`, `holiday_sync_running` or `holiday_source_off`, or 429 with the plain message.

## Alternatives considered

- **Force, every year in the file (the recommendation).** Not chosen: Zean limited the button to this year and next.
- **Undo restoring the replaced rows.** Not chosen: holidays are reference data no one edits, and a snapshot and stale check would be work for no clinic need.
- **Import a holidays file from the screen.** Not chosen: it keeps the screen simple, and the command already does it.

## Consequences

- The Settings page has four sections; Screen-Inventory, Reference-Screens, Role-Permission-Matrix, API-Contract and COMMANDS.md describe the button.
- Every Pest test now refuses a real outgoing request (`Http::preventStrayRequests()` in `tests/Pest.php`), so a test can never reach the network.
- **Canonical documents need updating** (not edited here, per Source of Truth rules): Modules & Features (Module 9 and the Settings list: a manual holiday sync for both roles) and the Frontend Context Brief (the Settings screen's Holidays section). The SRS's Settings list belongs to the groupmate.

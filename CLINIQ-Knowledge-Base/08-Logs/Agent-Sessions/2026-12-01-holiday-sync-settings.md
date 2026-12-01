Date/Day/Time: Tuesday, December 01, 2026 — 01:30 PHT (PowerShell `Get-Date`; started Tuesday, December 01, 2026 — about 01:00 PHT)
Agent: Claude Code (Opus 5.5), main working tree, branch `feat/holiday-sync-settings` from `main` `10bf69a0`, uncommitted. A second agent worked in parallel in a separate worktree on the Windows Task Scheduler install script (ADR-103).
Task: Add "Sync holidays now" to Settings, backend and frontend, mock and API.
Status: Completed

Prompt/Request: Zean, Monday, November 30, 2026: "Can we add like to sync holidays in settings." A button in Settings so the clinician can refresh the Philippine holiday list on demand, instead of waiting for the automatic job or running a command. The prompt asked: verify what he found, investigate what he might have forgotten, ask before deciding, write one ADR, and build backend, frontend, mock, API, docs and tests together.

Answers (relayed through the coordinating agent, quoted in ADR-102):

- Q1: a new "Holidays" section at the end.
- Q2: Staff and Admin.
- Q3: all four status lines.
- Q4: "Sync holidays now" with the counts.
- Q5: force, but **this year and next year only** (not the recommendation); the job is unchanged.
- Q6: exempt from Undo.
- Q7: no file import.
- Q8: one click per 30 seconds per user, plus a shared lock.
- Q9: audit manual syncs only, `update` on `holiday-sync`, counts only.
- Q10: the automatic sync line, the next fetch and the scheduler warning; no unconfirmed count.
- Q11: keep the GitHub source and name it in plain words.
- Q12: an empty source is off, with nothing recorded.
- Q13: fix the "tomorrow" wording and keep the hourly retry.

Files Modified:
- Backend:
  - `backend/app/Modules/Dashboard/Services/CalendarService.php`
  - `backend/app/Modules/Dashboard/Controllers/DashboardController.php`
  - `backend/routes/api.php`
  - `backend/routes/console.php`
  - `backend/app/Providers/AppServiceProvider.php`
  - `backend/app/Shared/AuditLog/AuditTarget.php`
  - `backend/app/Shared/AuditLog/AuditLogController.php`
  - `backend/tests/Pest.php`
  - `backend/tests/Feature/HolidaySyncTest.php` (new)
  - `backend/tests/Feature/DashboardReportsTest.php`
  - `backend/tests/Feature/HealthAndRoutesTest.php`
  - `backend/tests/Feature/Audit/AccessAndRecordsTest.php`
  - `backend/tests/Unit/AuditLogTest.php`
  - `backend/README.md`
- Frontend:
  - `frontend/src/features/settings/SettingsPage.tsx`
  - `frontend/src/features/settings/HolidaySync.test.tsx` (new)
  - `frontend/src/features/settings/README.md`
  - `frontend/src/types/dashboard.ts`
  - `frontend/src/lib/mock-db/api.ts`
  - `frontend/src/lib/mock-db/selectors.ts`
  - `frontend/src/lib/api/http/dashboard.ts`
  - `frontend/src/lib/data/index.ts`
  - `frontend/src/components/ui/buttonClassName.ts`
  - `frontend/src/features/audit-log/AuditLogPage.tsx`
- Docs:
  - `CLINIQ-Knowledge-Base/06-Decisions/ADR-102-Sync-Holidays-From-Settings.md` (new), `ADR-Index.md`, `Decisions-Summary.md`
  - `04-Development/API-Contract.md`
  - `02-Architecture/Role-Permission-Matrix.md`
  - `03-Design/Screen-Inventory.md`
  - `COMMANDS.md` (a "Sync holidays now" note under `cliniq:sync-holidays`; the Scheduler section untouched)
  - the four `08-Logs` files and this log
  - `Facts-Sheet` via `npm run docs:facts`

Changes Made:
- **Backend, `POST /api/calendar/holidays/sync`** (Staff and Admin, `throttle:holiday-sync` = one per 30 s per user, with a plain 429 message):
  - It calls `CalendarService::syncFromSettings`, which forces `sync()` for this year and next only.
  - It compares the result with the saved rows ("new"; "changed" = a different kind or confirmed flag, or a holiday no longer listed).
  - It audits `update` on `holiday-sync` with counts only.
  - It answers 409 `holiday_sync_failed`, `holiday_sync_running` or `holiday_source_off` with plain messages.
- **Backend, `GET /api/calendar/holidays/sync`:** `HolidaySyncStatus`, with no URL, path or raw error. The reasons are plain categories; the next automatic fetch comes from `nextCheck`; `schedulerRunning` is the ADR-098 heartbeat.
- **Backend, `sync()`:**
  - It now takes a shared `Cache::lock('cliniq:holiday-sync', 120)`.
  - It returns `off` without fetching or writing a row when there is no source.
  - Its failure message says it retries at the next hourly check.
- **Backend, schedule:** `cron('0 7-18 * * *')` first replaced `hourly()->between('7:00', '18:00')`, which skipped 18:00. Follow-up below: now `cron('0 7-17 * * *')->withoutOverlapping(10)`.
- **Backend, Audit Log:** a new "Holiday sync" module.
- **Backend, tests:** `tests/Pest.php` now calls `Http::preventStrayRequests()` for every test.
- **Frontend:** a "Holidays" card at the end of Settings, on the shared Card, Button (`loading`, `done`; "Syncing…"/"Synced" verbs added), Skeleton, ErrorState and `useSaveFeedback` toast. The status is read again after each run. The button is disabled with an `aria-describedby` reason when off. The Admin intro line mentions the sync.
- **Mock:** `getHolidaySyncStatus` and `syncHolidaysNow`. A sync succeeds with "already up to date", moves the mock's last-synced time (which the calendar's `getHolidays` reads too) and audits.

Reason: The clinician can refresh the list right after a new proclamation without the command line, and can see whether the automatic sync works.

Testing Performed:
- Pest on `cliniq_testing` (checked with `tinker --env=testing`): 285 passed, including the new `HolidaySyncTest` (10 tests) and the updated holiday, route-scan and audit tests.
- `pint --test` passed; `phpstan` reported no errors.
- Vitest from `D:\`: 165 files, 1,337 tests passed, including the new `HolidaySync.test.tsx` (8 tests).
- `tsc -b` clean; `npm run lint`: 0 errors (3 old warnings in other files); Prettier clean on the changed files (`--end-of-line auto`, since the working tree is CRLF).
- `npm run docs:facts`, `npm run docs:adrs` and `npm run docs:check` all pass. `--mermaid` could not render: no Chrome for the renderer on this machine.
- Playwright/Chromium on a temporary Vite server forced to mock mode (`VITE_API_MODE=mock`, port 5199), as Staff at 1366 and 375 px wide: the card reads correctly and the click synced. The local `.env` is in API mode, so the mock was forced to avoid a real request against a database. Screenshots were kept outside the repository and the server was stopped.

Known Issues:
- A live click on the 8081 demo database fetches the real file from GitHub. It replaces 2026 and 2027 with identical data and keeps 2022 to 2025, but the source label changes from "Demo school holiday list" to "Official Gazette (bundled list)" (backend issues NOTE).
- Offline, each hourly check still records one failed run (up to 12 a day), as before.

Follow-up (Tuesday, December 01, 2026 — 09:59 PHT): Zean's answers to "Needs your call":
- (1) "make any 7-18 time to 7-17 so it will be on school time". The job, `nextCheck`, the mock, the Settings line, the tests, the API Contract, COMMANDS.md, `backend/README.md`, Development-Phases and ADR-102 now say 7:00 to 17:00.
- (2) "Fix now: 10-minute lock". The holiday job has `withoutOverlapping(10)`, with a Pest assertion. The backup job is held for a question: a backup can outlast 10 minutes (the dump allows 600 s) and `backup_logs` is written only at the end, so `--if-due` could start a second backup.
- (3) The "no usable holidays" toast is approved.
- Left alone: ADR-101 and older dated entries, `Environment-Setup.md` (the other agent's section), the groupmate's SRS (`10-data-requirements.md` DR-050 says 7:00 to 18:00) and `WHAT-CHANGED.md`.

Follow-up (Tuesday, December 01, 2026 — 10:05 PHT): for the backup job Zean chose "10-min lock + backup's own lock".
- `routes/console.php`: `cliniq:backup --if-due` uses `withoutOverlapping(10)`, and `--if-due` exits 0 quietly on `backup_running`.
- `BackupService::run` takes `Cache::lock('cliniq:backup-run', 3600)` after the location and zip checks, runs `runLocked()`, and releases the lock in `finally`.
- Back up now answers 409 `backup_running`. The frontend already shows the server's message through `notify.apiError`; the mock has no concurrent runs, so nothing changed there.
- The sign-out backup's child process exits with the message and the deferred path catches `BusinessRuleViolation`, so the sign-out never waits.
- Pest (`BackupScheduleTest`): the 10-minute expiry, no second backup while the lock is held, the lock released after a failed backup, the 409.
- ADR-102 follow-up, an ADR-098 note, API-Contract, Backend-Changelog; the backend FIX is resolved into the Done section.

Next Steps: Zean reviews, commits and pushes. The canonical documents need ADR-102 (frontend issues DOC).

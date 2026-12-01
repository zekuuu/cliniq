# ADR-103: One command installs the Windows scheduled task for CLINIQ's scheduler

**Date:** Tuesday, December 01, 2026 — 09:49 PHT
**Status:** Accepted by Zean in the request "One command that installs the Windows scheduled task for CLINIQ's scheduler" (Monday, November 30, 2026), through the twelve questions quoted below.
**Amends:** [ADR-098](ADR-098-Catch-Up-And-Visible-Nightly-Backup.md) item 3 (the Task Scheduler task it relies on is now installed by a command, not by hand). The account recommendation in Environment-Setup.md, "Scheduler on Windows" (a stored password, written Monday, November 30, 2026 at Zean's request, not an ADR), is replaced. Nothing is reversed.

## Context

Zean: "The scheduler (nightly backup catch-up, holiday sync, closing missed follow-ups) only runs when something calls `php artisan schedule:run` every minute. … I chose: one setup command that installs that Windows scheduled task, simple, no clicking through Task Scheduler."

What was checked first (session log):

- `backend/routes/console.php` schedules `cliniq:backup --if-due` every minute, `cliniq:close-missed-follow-ups` at 00:15 and `cliniq:sync-holidays` hourly from 7:00 to 18:00 (7:00 to 17:00 since ADR-102, on the holiday-sync branch). All three need `schedule:run` every minute.
- Environment-Setup.md already had a hand-typed `schtasks /Create` step, using a stored password (`/RP *`). `schtasks` cannot set Task Scheduler's battery options. Their defaults stop the task on battery: `DisallowStartIfOnBatteries` is True, per Microsoft's TaskSettings reference.
- The heartbeat of ADR-098 (`BackupSchedule::summary()`) already tells whether the scheduler ran in the last day.
- Laravel's `schedule:run` already writes any scheduled command that fails to `backend/storage/logs/laravel.log`. Each job's own output goes nowhere by default.
- `withoutOverlapping()` holds its lock for 24 hours. If the PC is switched off during a run, the lock stays and the backup is skipped until it expires. The fix is `php artisan schedule:clear-cache`.

## Decision

1. **One script, three commands.** `scripts/scheduler.ps1`, run as `npm run scheduler:install`, `npm run scheduler:status` and `npm run scheduler:remove`. Add `-- -WhatIf` for a dry run that prints the exact task and changes nothing. `scripts/scheduler.bat` runs the same script by double-click. It shows a menu (1 install, 2 status, 3 remove), or takes the command as an argument, and asks Windows for administrator rights through the normal UAC prompt. Zean: "PowerShell script plus a .bat". Install and remove need an administrator terminal.
2. **The account is the clinician's, with no stored password.** The task runs in Windows' "do not store password" mode (S4U): whether or not anyone is signed in, local drives only, unaffected by a password change. By default it runs as the person signed in at the screen, even when IT elevates with another account; `-User` overrides this. Zean: "clinician's account, no stored password", and `status` must "show plainly if S4U fails (e.g. Microsoft-account login)".
3. **No window, no launcher.** A background task never shows a window. Zean: "background mode, no launcher".
4. **Timing and settings.** One trigger repeats every minute, forever. A missed start runs as soon as possible. A second instance never starts while one runs. The task starts on battery and keeps running on battery. It never wakes the PC. A run is stopped after 1 hour. Zean: "1-hour limit".
5. **PHP: a default, then a question.** `-PhpPath`, default `C:\xampp\php\php.exe`. If the default is missing and no `-PhpPath` was given, install asks for the path. The path must exist and be `php.exe`, or install refuses with a plain message. With `-WhatIf`, or when nobody can answer, install fails plainly instead of waiting. Zean chose "default plus prompt" over the recommended "parameter with default".
6. **No log of its own.** Zean: "no extra log". Errors are already in `laravel.log`. `status` shows the task's last result in plain words, and the heartbeat covers a stopped task.
7. **Tested on the development PC only as a temporary task.** Zean approved a temporary "CLINIQ Scheduler Test" task: install it, run it once, read status, then remove it. "CLINIQ Scheduler" itself is never created on the development PC. The real install is a deployment step on the clinic PC.
8. **`status` reports and changes nothing.** It shows:
   - the task (installed or not, the account and mode, the paths, the last and next run with the result in plain words);
   - the app's heartbeat and next backup, read through `php artisan tinker` and the existing `BackupSchedule::summary()`, with no backend change;
   - what the scheduler relies on, each marked OK or Check with one fix line: the XAMPP services' start type (`Apache2.4` and `mysql`, names read from `xampp-control.ini`), the Windows time zone (UTC+08:00), the `php.ini` time zone, and `QUEUE_CONNECTION` (through `php artisan config:show queue.default`; `.env` is never opened by hand).
9. **Implicit items, all accepted:**
   - The name is "CLINIQ Scheduler". Running install twice updates the one task (`Register-ScheduledTask -Force`).
   - `remove` asks first and deletes no files.
   - A moved project or XAMPP folder is reported by `status`; install again fixes it.
   - A failing run is quiet.
   - The app's "Automatic backups are not running" warning keeps its wording, with no technical words; the command is in the deployment checklist.
   - `npm run prod`, the 8081 vhost and the demo data are untouched.
   - The docs get a troubleshooting table.
10. **The stale lock is logged, not fixed in code.** Zean: "log it in Backend-Issues-and-TODOs and add a troubleshooting row with `php artisan schedule:clear-cache`. No backend change." *Update (Tuesday, December 01, 2026 — 09:58 PHT):* Zean then had it fixed on the holiday-sync branch (`feat/holiday-sync-settings`, ADR-102): `withoutOverlapping(10)` on the backup and holiday jobs, so a lock left by a power-off clears itself after 10 minutes. `schedule:clear-cache` still clears it at once. The same update moved the holiday sync to 7:00 to 17:00 (ADR-102).
11. **The checklist lives in Environment-Setup.md.** "Scheduler on Windows" is rewritten as the checklist around the command, and `setup-step.md` points to it.

## Alternatives Considered

- **`.bat` only, with `schtasks`.** Rejected: `schtasks` cannot set the battery options, so the task would not run on battery.
- **A stored password,** the old Environment-Setup.md recommendation. Rejected: the task stops silently when the password changes.
- **SYSTEM.** Rejected: far more rights than a backup needs, and the files it writes would be owned by SYSTEM.
- **Only while the user is signed in.** Rejected: a window flashes every minute, and the task stops when nobody is signed in.
- **A rotated log file.** Rejected (Q6): it needs a wrapper process every minute and repeats what `laravel.log` and `status` already show.
- **No time limit.** Rejected (Q4): with "no second instance", one hung run would block every later run until a reboot.

## Consequences

Environment-Setup.md ("Scheduler on Windows"), COMMANDS.md ("Scheduler"), setup-step.md and Backend-Issues-and-TODOs.md (the stale lock) are updated. The S4U mode is untested on a Microsoft-account sign-in. If Windows refuses it, `status` says so and the troubleshooting table gives the fallback. `scripts/scheduler.test.ps1` (`npm run scheduler:test`) checks the testable parts. Known limit: `scheduler.bat` cannot ask for administrator rights from a folder whose path contains an apostrophe (`'`); the npm commands in an administrator terminal work there. No canonical document describes the installation, so none needs a change.

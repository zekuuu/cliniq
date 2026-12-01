Date/Day/Time: Tuesday, December 01, 2026 — 09:49 PHT (system clock, PowerShell Get-Date; Phase A checks started Tuesday, December 01, 2026 — 01:09 PHT)
Agent: Claude Code (Claude Opus 5.5), working in the git worktree `D:\zeank\Desktop\Projects\cliniq-scheduler`, beside a second agent on the holiday-sync work (ADR-102) in the main tree
Task: One command that installs the Windows scheduled task for CLINIQ's scheduler (ADR-103)
Status: Completed, except the temporary-task test, which needs an administrator terminal (not committed; branch `feat/scheduler-install` from `main` `10bf69a0`)

Prompt/Request: Zean, "Prompt — One command that installs the Windows scheduled task for CLINIQ's scheduler" (Monday, November 30, 2026): "The scheduler (nightly backup catch-up, holiday sync, closing missed follow-ups) only runs when something calls `php artisan schedule:run` every minute. `COMMANDS.md` says 'On the clinic PC, Windows Task Scheduler calls `php artisan schedule:run` every minute', but nobody has to set it up by hand today. I chose: one setup command that installs that Windows scheduled task, simple, no clicking through Task Scheduler." The prompt asked the agent to verify his findings, ask about everything not decided, never install a task on his development PC without a yes, and write one ADR.

Answers (relayed from the question pop-ups):
- Q1 Command: "PowerShell script plus a .bat": npm run scheduler:install / status / remove (plus `-- -WhatIf`), and a double-click .bat that asks for admin (UAC).
- Q2 Account: "clinician's account, no stored password (S4U)". Status must show plainly if S4U fails. The Environment-Setup account table must match.
- Q3 Hidden: "background mode, no launcher".
- Q4 Triggers: "1-hour limit": every minute forever, run as soon as possible after a missed start, no second instance, start and keep running on battery, no wake from sleep, stop a run after 1 hour.
- Q5 PHP path: "default plus prompt" (not the recommendation): `-PhpPath`, default `C:\xampp\php\php.exe`. Ask when the default is missing; refuse plainly if the path is still invalid; with `-WhatIf` or when nobody can answer, fail plainly instead of hanging.
- Q6 Log: "no extra log".
- Q7 This PC: "dry run plus temp task". Only "CLINIQ Scheduler Test", never "CLINIQ Scheduler". No bypassing UAC: without elevation, give Zean the commands.
- Q8 Status checks: report all (Apache and MariaDB service start type, Windows time zone, `php.ini` time zone, `QUEUE_CONNECTION` via `php artisan config:show`), each OK or Check with one fix line, read-only; confirm the XAMPP service names.
- Q9 and Q10: all ticked (the name, the status contents, remove asks first, a moved folder reported; quiet on failure, no IT words in the app, the demo untouched, docs with a troubleshooting table including the stale lock).
- Q11 Stale lock: log it in Backend-Issues-and-TODOs and add a troubleshooting row with `php artisan schedule:clear-cache`. No backend change.
- Q12 Checklist: rewrite Environment-Setup "Scheduler on Windows" as the checklist around the command; one line in setup-step.md.

Corrections to the request, found in Phase A:
- Environment-Setup.md did have a Task Scheduler step ("Scheduler on Windows": a `schtasks` command with a stored password, written Monday, November 30, 2026).
- `schtasks` cannot set the battery options, and Task Scheduler's default refuses to start on battery.
- Windows has no "Asia/Manila" zone ID; the check is UTC+08:00.
- Laravel's zone is fixed in `config/app.php`, so `php.ini` only affects plain PHP.
- The app queues nothing.
- Removing an administrator's task needs administrator rights.
- A stale `withoutOverlapping()` lock lasts 24 hours.

Files Modified:
- New: `scripts/scheduler.ps1`, `scripts/scheduler.bat`, `scripts/scheduler.test.ps1`
- `package.json` (scripts `scheduler:install`, `scheduler:status`, `scheduler:remove`, `scheduler:test`)
- `COMMANDS.md` ("Scheduler"; heading kept, so the `#scheduler` anchor still works); `setup-step.md` (one line)
- `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md` ("Scheduler on Windows")
- `CLINIQ-Knowledge-Base/06-Decisions/ADR-103-One-Command-Installs-The-Scheduler-Task.md` (new), `Decisions-Summary.md`, `ADR-Index.md` (one row)
- `CLINIQ-Knowledge-Base/00-Project-Core/Facts-Sheet.md` (`npm run docs:facts`: the ADR count and the header. The routes row was put back as committed, because the worktree has no `vendor` and the tool wrote "did not run here".)
- `CLINIQ-Knowledge-Base/08-Logs/Backend-Issues-and-TODOs.md`, `Backend-Changelog.md`, this file

Changes Made:
- `scripts/scheduler.ps1`:
  - `install` builds the task with `New-ScheduledTaskAction` (`php.exe "<repo>\backend\artisan" schedule:run`, start in `backend`) and `New-ScheduledTaskTrigger -Once` repeating every minute with no duration (forever).
  - It runs as `New-ScheduledTaskPrincipal -LogonType S4U -RunLevel Limited`, as the person signed in at the screen (`Win32_ComputerSystem.UserName`), or `-User`.
  - Settings: `New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit 1h`.
  - It registers with `Register-ScheduledTask -Force` (idempotent). It refuses without an administrator terminal, without `backend\artisan`, or without `backend\vendor`; the last one is only a warning in a dry run.
  - `-WhatIf` prints the exact task and changes nothing.
  - `status` is read-only. It shows the task, the account and mode, the paths (moved folder detection), the last result in plain words (S4U refusals 0x8007052E and 0x80070569 are named), and the next run. It shows the app heartbeat and next backup through `php artisan tinker` and `BackupSchedule::summary()`.
  - `status` also checks the Apache and MariaDB services, with their names read from `xampp-control.ini` `[ServiceNames]`: `Apache2.4` and `mysql`, confirmed on this PC. It checks the Windows zone (UTC+08:00, no daylight saving), `php.ini` `date.timezone`, and `QUEUE_CONNECTION` (`php artisan config:show queue.default`).
  - `remove` asks Y/N (or `-Yes`), removes only the task, and deletes no files.
  - Failures print one plain red line and exit 1.
- `scripts/scheduler.bat`: with no argument it shows a menu (1 install, 2 status, 3 remove). It takes `install|status|remove` as an argument. It asks Windows for administrator rights with the normal UAC prompt (`Start-Process -Verb RunAs`), runs the script, and pauses so the result stays on screen.
- `scripts/scheduler.test.ps1`: 31 checks:
  - PHP discovery: spaces, quotes, wrong file name, missing default with and without someone to ask;
  - the task definition, checked on the built objects;
  - stale paths;
  - the plain result messages.
- Docs:
  - Environment-Setup "Scheduler on Windows" is now a checklist: install, `status`, restart, `status` again, Backup page. It has the new account table (S4U first; the stored password kept as the fallback; SYSTEM not offered) and a troubleshooting table (not installed, moved folder, S4U refused, PHP error, stale lock, window shows, wrong account, not elevated).
  - COMMANDS.md lists the commands with examples. setup-step.md points to the checklist.

Reason: Zean wants the clinic PC's scheduler set up by one command instead of by hand; the old hand step also missed the battery settings.

Testing Performed (all on the development PC, no task created):
- PowerShell parser (`[System.Management.Automation.Language.Parser]::ParseFile`): 0 errors in `scheduler.ps1` and `scheduler.test.ps1`.
- `npm run scheduler:test`: 31 ok, "All scheduler checks passed."
- `npm run scheduler:install -- -WhatIf`: printed the task (in the final report) and changed nothing. It warns that the worktree's `backend\vendor` is missing.
- `npm run scheduler:status` with nothing installed: "Not installed …" plus the checks; exit 0. Run read-only against the main tree's backend (`-ProjectPath`), it read the real heartbeat: last check 2026-11-30T06:25:03+08:00, the November 30 `schedule:work` test, not running since. It also read `QUEUE_CONNECTION` 'sync'.
- Refusals: install without elevation printed the administrator message and exited 1. A wrong `-PhpPath` in a dry run printed the plain PHP message and exited 1. Remove with nothing installed said so and exited 0.
- Found on this PC by `status`: `php.ini` `date.timezone` is still `Europe/Berlin`, and Apache and MariaDB are not Windows services. This was reported, not changed.
- Bugs found by these runs and fixed:
  - capturing the command output hid it;
  - PowerShell 5.1 reads hex literals above 0x7FFFFFFF as negative numbers (the result codes are now compared as text);
  - `$PSScriptRoot` is empty in `param()` defaults in 5.1;
  - the CIM module printed "What if: Set Alias" lines in a dry run;
  - the XAMPP ini parse read `[ServicePorts]`.
- The temporary-task test was not run: the shell is not elevated, and UAC was not bypassed. `Get-ScheduledTask -TaskName "CLINIQ*"` returns nothing, so no task exists.

Temporary-task test for Zean (an administrator PowerShell, in the worktree). The worktree has no `vendor` or `.env`, so each run stops at once with a PHP error and touches no database. That is still enough to show that Windows accepts the no-password mode: a refusal reads "Windows refused …" instead. No window should appear.
```powershell
cd D:\zeank\Desktop\Projects\cliniq-scheduler
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\scheduler.ps1 install -TaskName "CLINIQ Scheduler Test"
Start-ScheduledTask -TaskName "CLINIQ Scheduler Test"
Start-Sleep -Seconds 20
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\scheduler.ps1 status -TaskName "CLINIQ Scheduler Test"
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\scheduler.ps1 remove -TaskName "CLINIQ Scheduler Test" -Yes
schtasks /Query /TN "CLINIQ Scheduler Test"
```
Expected: `status` shows "Installed, Ready" and Last run "PHP stopped with an error (code 255)". The last line says the task does not exist.

Known Issues:
- S4U is untested on a Microsoft-account Windows sign-in; `status` names the refusal and the troubleshooting table gives the fallback.
- The stale lock (Backend-Issues, LATER).
- `scheduler.bat` passes its own path to PowerShell in single quotes, so a folder name containing an apostrophe would break the elevation step.

Next Steps: Zean runs the temporary-task test above, reviews, and commits. The real install on the clinic PC follows the checklist in Environment-Setup.md at deployment (Backend-Issues, LATER).

Follow-up, Tuesday, December 01, 2026 — 09:58 PHT
Prompt/Request: Zean, relayed: "make any 7-18 time to 7-17 so it will be on school time"; the stale lock is fixed now on the holiday branch with `withoutOverlapping(10)`; he will run the six admin commands for the temporary-task test himself; keep the .bat apostrophe limit documented.
Changes Made: The holiday-job hours in this branch's docs now read 7:00 to 17:00 (Environment-Setup.md; ADR-103 keeps what was checked and notes the change). The scripts and COMMANDS.md named no hours. The stale-lock LATER is now DONE and moved to Done (fixed by `withoutOverlapping(10)` on `feat/holiday-sync-settings`, ADR-102, in effect once merged); "at a glance" is recounted (LATER 21, Done 49). The troubleshooting row says the lock clears itself within 10 minutes, and `schedule:clear-cache` clears it at once. A new row documents the .bat apostrophe limit. ADR-103 has a dated update and the limit note.
Testing Performed: parser 0 errors in both scripts; `npm run scheduler:test` 31 passed; `npm run docs:check` as before (only the Facts-Sheet routes row, which needs `vendor`).


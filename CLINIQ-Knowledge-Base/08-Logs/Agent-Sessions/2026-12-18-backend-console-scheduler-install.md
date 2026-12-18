Date/Day/Time: Friday, December 18, 2026 — 21:43 PHT
Agent: Claude Code (Opus 5.5)
Task: Let the Developer Console install the Windows scheduler (ADR-109)
Status: Completed on `main`.

Prompt/Request: "also this should also let dev run it. The Windows scheduler is installed from a terminal, not here ... add to dev console". When told this reversed ADR-108, Zean replied "yes add scheduler install to dev console with ADR". While the work was in progress Zean added: "remove the outer outline" (screenshot of the six code boxes on sign-in) and "show me samples or screenshots of the changes, I'm on my phone".

Files Modified:
- `backend/app/DeveloperConsole/DeveloperOperationsController.php`, `DeveloperMaintenanceOperations.php`
- `scripts/scheduler.ps1`
- `backend/resources/views/developer-login.blade.php`
- `backend/tests/Feature/DeveloperAccountsTest.php`
- Frontend: `DeveloperMaintenancePanels.tsx`, `developerSetup.ts`, `developerMock.ts`
- Docs: ADR-109 (new), ADR-Index (regenerated), Decisions-Summary, API-Contract, INSTALL-COMMANDS, both changelogs

Changes Made:
- New console command `install-scheduler` (phrase `INSTALL SCHEDULER`). The background worker runs `scripts/scheduler.ps1 install -PhpPath <php.exe>`, adding `-User <DOMAIN\name>` when an account is given, and copies the script's output into the job.
- The account is validated as `DOMAIN\name`. While writing it, two bugs were caught before shipping:
  - The first regex used `/` delimiters, so the `/` inside it ended the pattern early.
  - The controller validated only a fixed list of fields, and `account` was missing from it.
- `scheduler.ps1`: when it runs as SYSTEM and nobody is signed in at the screen, it now stops with a message. Before, it would have created the task for the computer account.
- Console:
  - A Commands card shows Running or Not running.
  - The dialog has an optional Windows account field and states that Apache must run as a Windows service.
  - The Setup scheduler step has an "Install it" button and keeps the terminal command as the fallback.
- Sign-in: removed the outline around the six code boxes. The active box already shows focus.

Testing Performed: Backend `DeveloperAccountsTest`: 11 passed. It covers the account validation, the account being refused on other commands, and the exact installer arguments (Process fake). Frontend typecheck and lint are clean. The full suites and screenshots are recorded in the final summary.

Known Issues: Not yet run for real on the clinic PC. On this PC Apache runs as SYSTEM, so it should work here. The SRS and Project Plan wording for the console should mention the command (flagged in ADR-109).

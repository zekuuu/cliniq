Date/Day/Time: Friday, December 18, 2026 — 12:26 PHT
Agent: Claude Code (Opus 5.5)
Task: Write a separate command sheet for first installation only
Status: Completed

Prompt/Request: "Then produce me another commands md for the initial installations only like the dev-setup, etc. Those commands only not in dev console and be only used in the initial installation of the system, also include those like replace etc." This followed an explanation of why `cliniq:dev-readers` stays out of the Developer Console: the readers oversee the developer, so the developer must not choose them.

Files Modified:
- `INSTALL-COMMANDS.md` (new, repository root)
- `COMMANDS.md` (a one-line pointer to the new sheet)
- `CLINIQ-Knowledge-Base/08-Logs/Backend-Changelog.md`

Changes Made: The new sheet lists the terminal-only installation commands in order. The steps are: PHP and MariaDB checks, `composer install`, the one-time `key:generate`, the first `migrate --force`, `npm run prod`, `optimize`, the scheduler install, `cliniq:dev-setup`, and `cliniq:dev-readers`. A "Replace or recover" table covers `cliniq:dev-setup --replace`, changing readers, `cliniq:reset-admin-password`, and reinstalling or removing the scheduler. Operations that the Developer Console performs are left out and named in one line: first Admin, backup key setup and rotation, backup readiness, later migrations, restore, backup now, holidays and caches. The sheet also notes that the low-level `cliniq:dev-key-generate` and `cliniq:dev-key-install` are run by the wizard. Every command was taken from Environment-Setup, COMMANDS.md, backend/README.md, or `artisan list cliniq` on this branch.

Reason: The person installing CLINIQ on the clinic PC needs one short, ordered list of terminal commands, separate from the daily and development commands in COMMANDS.md.

Testing Performed: Checked the command names against `artisan list cliniq` and the Developer Console's operation list (`DeveloperOperationsController::PHRASES` and `routes/developer.php`). It is a documentation-only change, so no tests were run.

Known Issues: None.

Next Steps: Use the sheet during the clinic-PC acceptance rehearsal and correct it if the real run differs. Nothing was committed.

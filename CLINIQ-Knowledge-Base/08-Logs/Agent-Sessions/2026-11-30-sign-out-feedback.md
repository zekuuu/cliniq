Date/Day/Time: Monday, November 30, 2026 — 04:34 PHT
Agent: Claude Code (Opus 5.5)
Task: Visible feedback while signing out
Status: Completed (frontend); the server-side delay is logged as an open backend FIX
Prompt/Request: Zean: "Now add a logout feedback, because when I click logout the drop down closes then deem like nothing happens then few seconds after successful logout"
Files Modified:
- `frontend/src/layouts/AppShell.tsx`
- `frontend/src/layouts/AccountMenu.test.tsx`
- Logs: this file, `Frontend-Changelog.md`, `Backend-Issues-and-TODOs.md`
Changes Made:
- Cause on the screen: `handleLogout` closed the "Sign out of CLINIQ?" dialog before waiting for the server, and the only busy text was the account menu's "Signing out" item, which was already closed. Nothing on screen changed during the wait.
- The dialog now stays open until the server answers. Its Sign Out button takes the shared Button's `loading` state with `loadingText="Signing out…"` (the shared busy table maps "Sign" to "Signing in"). Cancel is disabled and Escape, the backdrop and X do nothing while it runs. Success leaves the shell as before, with the "Signed out" toast. A failure keeps the dialog with the button reset and shows the existing error toast, so the person can try again.
- Cause of the wait: `POST /api/auth/logout` takes about 5.4 s on the 8081 Apache demo (login takes 0.29 s). `AuthController::logout` runs the sign-out backup (ADR-037) in `defer()`. That runs after the response only under PHP-FPM or FastCGI; XAMPP runs PHP as `mod_php`, so the response waits for the backup. Logged as a backend FIX; not changed here.
Reason: the sign-out looked broken for several seconds.
Testing Performed:
- New test in `AccountMenu.test.tsx`: while sign-out is pending the dialog stays open, the button reads "Signing out…" and is disabled, Cancel is disabled, and `onLogout` runs only once it finishes. `npx vitest run src/layouts src/features/review-round-2.test.tsx`: 69 passed. ESLint and `tsc -b`: clean.
- `curl` timing on 8081 (`demo.nurse`): login 0.29 s, logout 5.45 s (204).
- Playwright (Chromium): this branch built into the scratchpad and served in place of `backend/public` (the API stayed on 8081, nothing deployed). Sign Out kept the dialog open with "Signing out…" and Cancel disabled, then reached Login after 4.4 s with the "Signed out" toast.
Known Issues: the 4 to 5 second wait itself remains until the backend FIX is done.
Next Steps: Zean decides how the sign-out backup should run without holding the response (Backend-Issues-and-TODOs). Review and commit are Zean's.

Follow-up, Monday, November 30, 2026 — 04:43 PHT (backend)
Prompt/Request: Asked how the backend should handle the slow sign-out, Zean chose "Background process (Recommended)": logout starts the backup as a separate process and replies at once; the backup still runs at every sign-out.
Files Modified:
- `backend/app/Modules/BackupVerification/Services/SignOutBackup.php` (new)
- `backend/app/Modules/UserManagement/Controllers/AuthController.php`, `backend/routes/console.php`, `backend/config/cliniq.php`
- `backend/tests/Feature/UsersBackupTest.php`
- `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md` (Backups paragraph), `Backend-Changelog.md`, `Backend-Issues-and-TODOs.md` (FIX moved to Done)
Changes Made:
- `cliniq:backup` takes `--user` and `--role`, so a backup started at sign-out is audited as that account, as before; the nightly run keeps `system`.
- `SignOutBackup::start` runs `php artisan cliniq:backup --user= --role=` with `proc_open`: input and output go to NUL, it is never `proc_close`d (that would wait), and the request's database is passed as `DB_DATABASE`, because the child does not see the vhost's `SetEnv`. Under Apache the PHP binary is `cliniq.php_path` (`CLINIQ_PHP_PATH`, default `C:\xampp\php\php.exe`), since `mod_php`'s `PHP_BINARY` is Apache itself; under the CLI it is `PHP_BINARY`. If the file is missing or the process cannot start, the backup runs in `defer()` as before, so it is never skipped. Tests keep that in-request path (`runningUnitTests()`), so they never start real processes.
- No ADR: the backup still runs at every sign-out (ADR-037); only how it is started changed.
Testing Performed:
- `UsersBackupTest` rewritten: logout calls `SignOutBackup::start` with the account's id and role. `cliniq:backup --user --role` exits 1 with no location, and with one it logs `ok` with the audit actor set to that account. 10 passed. Pint and PHPStan on the changed files: clean.
- Live on 8081 (`demo.nurse`): logout 0.24 s, down from 5.45 s. About one second later `cliniq_dev` had a new `ok` backup (`cliniq-2026-11-30_at_04-42.zip`), with the audit entry for user 2 (staff). No `php` process was left running.
Known Issues: the backup's audit summary still reads "Backup started from the Backup page" for a sign-out backup; the wording was like this before the change. Whether a console window flashes on the clinic PC was not observed; PHP starts the process with `CREATE_NO_WINDOW` under Apache.
- Full suites: backend `composer test` 266 passed. Frontend `npx vitest run`: 1320 passed on the third run. The first run had 4 failures and the second had 1 (`VisitLogListPage` "keeps the custom-range popover dismissable…", timed out at 5000 ms), and that file passed 17/17 on its own. These are timeouts under load, in screens this change does not touch.

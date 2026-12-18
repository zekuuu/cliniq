Date/Day/Time: Friday, December 18, 2026 — 12:42 PHT
Agent: Claude Code (Opus 5.5)
Task: One command for the first-installation database setup
Status: Completed for the feature branch. Not yet run on the clinic PC.

Prompt/Request: Zean noticed that `mysql.exe -u root` in INSTALL-COMMANDS.md only opens a prompt and does not create the databases. They then asked: "there should be a simpler command that does everything for that be included in install-commands".

Files Modified:
- `backend/app/Shared/Database/DatabaseSetupCommand.php` (new, `cliniq:db-setup`)
- `backend/bootstrap/app.php` (registration)
- `backend/tests/Feature/DatabaseSetupTest.php` (new)
- `INSTALL-COMMANDS.md`, `COMMANDS.md`, `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md`, `CLINIQ-Knowledge-Base/08-Logs/Backend-Changelog.md`

Changes Made:
- `cliniq:db-setup` is interactive and runs only on a first installation. It needs `.env` with `APP_KEY` and an uncached configuration. It asks for the database name and the MariaDB administrator login.
- If the root password is blank, it sets a new one for `root` on `localhost`, `127.0.0.1` and `::1`.
- It refuses a database that already has tables. If `cliniq_app` or `cliniq_migrate` already exists, it asks before replacing their passwords.
- It creates the database (utf8mb4) and both accounts. The operator chooses the `cliniq_migrate` password; the `cliniq_app` password is a random 48-character hex string.
- It grants `cliniq_migrate` ALL on the database and runs the migrations through a temporary connection as `cliniq_migrate`. It then grants `cliniq_app` SELECT and INSERT on the database, and UPDATE and DELETE on every table except `audit_logs` and `migrations`, as `tools/load/app-grants.php` does.
- Finally it writes `DB_DATABASE`, `DB_USERNAME=cliniq_app` and `DB_PASSWORD` into `.env`.
- INSTALL-COMMANDS.md steps 1 and 2 now use this command instead of the hand-typed SQL. `bind-address` in `my.ini` is still a manual step.

Reason: The installer should not have to type SQL or work out the per-table grants by hand. Environment-Setup noted that the grant generator accepted only suffixed database names, so the clinic database's grants had no tool.

Testing Performed:
- Pint and PHPStan passed.
- Ran `DatabaseSetupTest` on a disposable MariaDB instance started for this session (port 3399, data folder under Temp). That instance was stopped and its data deleted afterwards. The test checked the whole flow from a blank root:
  - The root password is set, and both accounts exist.
  - The tables are created, and `.env` is rewritten.
  - `cliniq_app` can read and delete in `users`, but is refused `DELETE FROM audit_logs` and `CREATE TABLE`.
  - `cliniq_migrate` can sign in.
  - A second run is refused with "already has tables".
- Afterwards, `BackupRestoreTest` passed on the same instance (13 passed together, 192 assertions), so resetting root did not disturb it.
- Full backend suite without the disposable instance: 331 passed, 12 skipped, 2,380 assertions.
- The XAMPP databases on port 3306 were not touched.

Known Issues: If the migration fails partway, the database keeps some tables, and the command refuses to run again until IT drops it. Its error message says so. The new `root` password is not written to phpMyAdmin's config; the command prints a reminder instead.

Next Steps: Run it on the clinic PC as step 2 of INSTALL-COMMANDS.md. Nothing was committed.

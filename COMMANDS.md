# CLINIQ Commands

The commands worth remembering in this repository: the ones that delete or overwrite data, need a special setup, or are easy to get wrong. Every `npm` and `composer` script is also listed once, with what it does, under [All scripts](#all-scripts) (added Saturday, November 28, 2026); `npm install` and Git are left out.

Commands used only to install CLINIQ on the clinic PC, or to replace or recover what installation set up, are also gathered in order in [INSTALL-COMMANDS.md](INSTALL-COMMANDS.md).

Where to run them:
- **Frontend** commands: from `frontend/`.
- **Backend** commands (`php`, `composer`, `vendor/bin/...`): from `backend/`, with XAMPP's PHP (`C:\xampp\php\php.exe`) on PATH.
- **Root** commands: from the repository root.

Databases:
- `cliniq` is the development database. Treat it as real data.
- `cliniq_testing` is for tests and the demo (load-test) school. It may be emptied at any time; reseed it with the demo seeder.
- `cliniq_dev` is the database for a running demo on this machine (the 8081 vhost and `backend/.env`; added Saturday, November 28, 2026 — 17:23 PHT). Never point tests at it. To add new migrations, run `$env:DB_DATABASE="cliniq_dev"; php artisan migrate --env=testing --force; Remove-Item Env:DB_DATABASE` (the `Remove-Item` stops a later `composer test` in the same window from emptying it). To wipe and reseed it: `$env:DB_DATABASE="cliniq_dev"; php artisan migrate:fresh --seed --env=testing --force; Remove-Item Env:DB_DATABASE` (or `--seeder="App\Shared\Database\DemoSchoolSeeder"` in place of `--seed`). The seeders accept it since Saturday, November 28, 2026 — 18:57 PHT. Plain `migrate:fresh --seed` without `--env=testing` connects as `cliniq_app`, which cannot drop `audit_logs`, and fails at its first step. Create it once with `backend/storage/load/setup-cliniq_dev.cmd` (asks the MariaDB root password).
- `cliniq_check_*` are scratch databases (Pest with `DB_DATABASE=cliniq_check_pest`, `db-checks.php`, trials of the demo seeder).

⚠ = deletes or overwrites data.

## Quick reference

| Command | Folder | What it does |
|---|---|---|
| `$env:VITE_API_MODE="api"; $env:VITE_API_URL="http://localhost:8000/api"; npm run dev` | frontend | Dev server against the real API (PowerShell) |
| `npm run test` | frontend | All Vitest tests; run from `D:\` with a capital D |
| `npm run docs:facts` | root | Regenerate the Facts sheet |
| `npm run docs:check` | root | Check docs: numbers, links, dates, stale features |
| `npm run docs:adrs` | root | Regenerate the ADR index after an ADR change |
| `npm run docs:trace` | root | Regenerate the requirements traceability table without database access |
| `npm run docs:diagrams` | root | Regenerate Mermaid diagram exports |
| `npm run docs:documents` | root | Rebuild the combined Project Plan and SRS copies (markers stripped) |
| `npm run docs:clear-markers` | root | Clear the reviewed change markers from the Project Plan and SRS section files |
| `set DB_DATABASE=cliniq_check_pest` then `composer check` | backend | Pint + PHPStan + Pest on a scratch database |
| `composer test` / `composer check` | backend | ⚠ Without the line above, empties `cliniq_testing` |
| `npm run prod` (builds with `VITE_API_URL=/api`, clears `backend/public/assets/`, copies `frontend/dist/*` into `backend/public/`) | root | Deploy the built frontend for Apache (8081 or the clinic PC); keep `index.php` and `.htaccess` |
| `php artisan migrate:fresh --seeder="App\Shared\Database\DemoSchoolSeeder" --env=testing --force` | backend | ⚠ Wipe `cliniq_testing` and seed the demo school (five years, to February 28, 2027) |
| `php artisan migrate:fresh --seed --env=testing --force` | backend | ⚠ Wipe `cliniq_testing` with the migration account, then seed five linked fictional records per daily-use list |
| `php artisan migrate:fresh` | backend | ⚠ Drop every table and migrate again |
| `php artisan migrate:rollback` | backend | ⚠ Undo the last migration batch |
| `C:\xampp\php\php.exe artisan cliniq:db-setup` | backend | First installation only: set the root password if blank, create the database, `cliniq_migrate` and `cliniq_app`, create the tables and write `.env`. Refuses a database that already has tables. |
| `php artisan cliniq:create-admin <username> --name="Full Name"` | backend | Create the first Admin with a one-time password |
| `php artisan cliniq:reset-admin-password` | backend | Break-glass Admin password reset |
| `C:\xampp\php\php.exe artisan cliniq:dev-setup` | backend | Guided Developer Console setup (elevated PowerShell): choose the Windows accounts and USB folder, generate the key, enroll the authenticator. Add `--replace` to recover or rotate the key. |
| `C:\xampp\php\php.exe artisan cliniq:dev-readers` | backend | Choose the Principal and privacy officer who can review Developer activity (elevated PowerShell, after both enroll authenticators) |
| `C:\xampp\php\php.exe artisan cliniq:backup` | backend | Back up to every enabled location now |
| `php artisan cliniq:sync-holidays --force` | backend | Sync PH holidays now |
| `php artisan cache:clear` | backend | Clear app cache and rate limits ("Too many requests") |
| `php artisan config:clear` | backend | Clear cached config after `.env` edits |
| `php artisan optimize` | backend | Clinic PC only: cache config, routes, events, views (ADR-082) |
| `php tools/db-checks.php` | backend | Compare migrations with the reference schema |
| `php tools/load/build.php --students=900 --staff=60 --years=1` | backend | ⚠ Build the test school in `cliniq_testing` (runs `migrate:fresh`) |
| `php tools/load/bench.php journey --runs=5` | backend | Time one nurse's journey (Apache on 8081) |
| `php tools/load/bench.php crowd --people=5 --minutes=10 --pause=3` | backend | Simulate several users at once |
| `node capture.mjs` | `screenshots/_capture/` | Retake all 34 screenshots (01–15, 17–35) |
| `C:\xampp\mysql\bin\mysqldump.exe -u root -p cliniq > cliniq-backup.sql` | any | Export `cliniq` to SQL |
| `C:\xampp\mysql\bin\mysql.exe -u root -p cliniq < cliniq-backup.sql` | any | ⚠ Import SQL into `cliniq` |

**After every `npm run prod`** (ADR-097): the rebuild deletes the old screen files, so a CLINIQ tab opened before it is out of date. Close old CLINIQ tabs, or press Ctrl+Shift+R in each. For a demo or the defense, open one fresh window. An old tab reloads itself once when it needs a deleted file; if that fails, it says "CLINIQ was updated. Reload to continue." After editing `httpd-vhosts.conf`, restart Apache from the XAMPP Control Panel, or the change does nothing.

## All scripts

Every script in `package.json` (root), `frontend/package.json` and `backend/composer.json`. `npm run docs:check` does not check this list; `/update-docs` does.

| Script | Folder | Runs | What it does |
|---|---|---|---|
| `npm run dev` | root | `cd frontend && npm run dev` | The frontend dev server, from the root |
| `npm run prod` | root | `node scripts/prod.mjs` | Build the frontend with `VITE_API_URL=/api`, clear `backend/public/assets/`, copy `frontend/dist/` into `backend/public/` |
| `npm run scheduler:install` | root | `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/scheduler.ps1 install` | Install or update the clinic PC's one-minute Windows scheduler task (ADR-103) |
| `npm run scheduler:status` | root | `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/scheduler.ps1 status` | Read the task, app heartbeat, services, time zones and queue setting without changing them |
| `npm run scheduler:remove` | root | `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/scheduler.ps1 remove` | Ask before removing only the Windows scheduler task |
| `npm run xampp:config` | root | `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/xampp-config.ps1` | Clinic PC only: back up and apply the CLINIQ settings to `php.ini`, `my.ini`, `httpd.conf` and the CLINIQ vhost, then check them (`-- -WhatIf` for a dry run) |
| `npm run scheduler:test` | root | `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/scheduler.test.ps1` | Check the scheduler scripts without installing a task |
| `npm run docs:facts` | root | `docs-facts.mjs` | Regenerate the Facts sheet (`-- --tests` also runs both suites and `db-checks.php`: ⚠ database) |
| `npm run docs:check` | root | `docs-check.mjs` | Check numbers, links, Mermaid, "Last checked" dates, removed features, AGENTS = CLAUDE |
| `npm run docs:trace` | root | `docs-trace.mjs` | Regenerate the traceability table in `Functional-Requirements.md` |
| `npm run docs:diagrams` | root | `docs-diagrams.mjs` | Export the Mermaid diagrams (needs Chrome) |
| `npm run docs:adrs` | root | `docs-adr-index.mjs` | Regenerate `ADR-Index.md` |
| `npm run docs:documents` | root | `docs-documents-build.mjs` | Rebuild the combined Project Plan and SRS copies (`-- --check` verifies, `-- --diagrams` redraws figures) |
| `npm run docs:clear-markers` | root | `docs-clear-markers.mjs` | Clear the reviewed change markers in the Project Plan and SRS section files |
| `npm run dev` | frontend | `vite --host localhost --port 5173` | Dev server at `http://localhost:5173` |
| `npm run build` | frontend | `tsc -b && vite build` | Type-check and build into `dist/` (for Apache use `npm run prod` from the root) |
| `npm run build:developer` | frontend | `vite build --config vite.developer.config.ts` | Build the private console into `dist-developer/`; the production script installs it outside the web root |
| `npm run preview` | frontend | `vite preview` | Serve the last build locally |
| `npm run test` | frontend | `vitest run` | All Vitest tests once; run from `D:\` with a capital D |
| `npm run test:watch` | frontend | `vitest` | Vitest in watch mode |
| `npm run typecheck` | frontend | `tsc -b` | Type-check only |
| `npm run lint` | frontend | `eslint .` | ESLint |
| `npm run format` | frontend | `prettier --write .` | Format every file with Prettier |
| `npm run format:check` | frontend | `prettier --check .` | Report files Prettier would change |
| `composer test` | backend | `vendor/bin/pest` | ⚠ Every Pest test; empties the database it runs on (`set DB_DATABASE=cliniq_check_pest` first) |
| `composer lint` | backend | `vendor/bin/pint --test` | Code style check (no changes) |
| `composer analyse` | backend | `vendor/bin/phpstan analyse --memory-limit=1G` | Larastan static analysis |
| `composer check` | backend | `lint`, `analyse`, `test` | All three; ⚠ same database warning as `composer test` |
| `post-autoload-dump`, `pre-package-uninstall` | backend | Laravel's package hooks | Run by Composer itself; never called by hand |

---

## Frontend

### Run against the real API
```powershell
$env:VITE_API_MODE = "api"; $env:VITE_API_URL = "http://localhost:8000/api"; npm run dev
```
The API must be running (`php artisan serve`), and its CORS and Sanctum settings must allow the frontend's address. Without these variables the app runs on mock data.

### `npm run test`
On Windows, run it from `D:\` with a capital D (PowerShell `Set-Location "D:\zeank\Desktop\Projects\cliniq\frontend"`). From a lowercase `d:\` working directory every file fails at `src/test/setup.ts` with "Vitest failed to find the current suite" (found Thursday, November 19, 2026).
- One file: `npm run test -- src/path/to/File.test.tsx`
- By name: `npm run test -- -t "student list"`

---

## Docs (root)

### `npm run docs:facts`
Regenerates `CLINIQ-Knowledge-Base/00-Project-Core/Facts-Sheet.md` from the repository.
- `node CLINIQ-Knowledge-Base/04-Development/tools/docs-facts.mjs --tests` also runs both test suites and `backend/tools/db-checks.php`. **It runs `composer test`, which empties `cliniq_testing`.**

### `npm run docs:check`
Checks the README numbers against a fresh Facts sheet, every Markdown link and anchor, stale "Last checked" dates, removed features still described as current, and that `AGENTS.md` and `CLAUDE.md` match. Exits 1 on any failure.
- `-- --mermaid` also renders every Mermaid diagram. It needs Chrome or Chromium (`PUPPETEER_EXECUTABLE_PATH`), never Microsoft Edge.

### `npm run docs:adrs`
Regenerates `06-Decisions/ADR-Index.md`. Run it after adding or changing an ADR.

### `npm run docs:documents`
Rebuilds `00-Combined-Project-Plan.md` and `00-Combined-SRS.md` from the section files in `CLINIQ-Knowledge-Base/10-Project-Documents/`, without the red/green change markers. `-- --check` fails if a combined copy is out of date; `-- --diagrams` redraws the Mermaid figures.

### `npm run docs:clear-markers`
Removes the red/green change markers from the Project Plan and SRS section files (red words deleted, green words kept). Run it only after the groupmate has reviewed them; the `/clear-doc-markers` command runs it with its checks and logs. `-- --check` fails if any marker is left.

---

## Backend tests

### `composer test` and `composer check`
The Pest tests use `RefreshDatabase` on `cliniq_testing`, so they **empty that database**, including a loaded test school. Run them on the scratch database instead:
```bat
set DB_DATABASE=cliniq_check_pest
composer check
```
`composer check` runs Pint, then PHPStan, then Pest, and stops at the first failure. One file: `vendor/bin/pest tests/Feature/SomeTest.php`; by name: `vendor/bin/pest --filter="creates a visit"` (same warning).

### `php tools/db-checks.php`
Loads `Reference-Schema.sql` into `cliniq_check_ref`, migrates into `cliniq_check_mig`, compares tables, columns, indexes and CHECK constraints (expects 46 tables, 446 columns), and runs the constraint tests. Uses `.env.testing` and drops both scratch databases at the end.

---

## Database

### `php artisan migrate:fresh --seeder="App\Shared\Database\DemoSchoolSeeder" --env=testing --force`
Wipes the database and seeds the fictional demo school: 900+ students this year, 60 staff, five school years from June 15, 2022 up to Sunday, February 28, 2027 (since Saturday, November 21, 2026). Rows after the real date are demo data.
- **It replaces everything in `cliniq_testing`.** Use it after `composer test`.
- Same options, same rows; a later `DEMO_SCHOOL_UNTIL` only adds days (same ids before it).
- About 5.5 min. It refuses production, `cliniq`, other databases, and a database that is not empty.
- `set DB_DATABASE=cliniq_check_demo` first to try it on a scratch database.
- Options (`DEMO_SCHOOL_YEARS`, `DEMO_SCHOOL_UNTIL` and the rest) and the accounts are in `backend/tools/load/README.md`.

### `php artisan migrate:fresh` / `migrate:rollback`
`migrate:fresh` **drops every table** in the database `.env` points to, then migrates from the start. `migrate:rollback` undoes the last batch (`--step=1` for one migration). Never run either on real clinic data. Check with `php artisan db:show` which database is connected first.

### `php artisan migrate:fresh --seed --env=testing --force`
Run from `backend/`. With `--env=testing`, Laravel loads the migration account from the testing environment; the normal local environment uses `cliniq_app`, which has no `DROP` privilege on `audit_logs` and fails at the first step. On the disposable `cliniq_testing` database, the command wipes tables and calls `SimulationSeeder` by default (ADR-092): three fictional development accounts, five linked records for each daily-use list with varied stock and workflow states, and the bundled Philippine holidays for the Activity Calendar. For `cliniq_load` or `cliniq_check_*`, set `DB_DATABASE` explicitly. Before running, check the selected database and account with `php artisan tinker --env=testing --execute="dump(DB::getDatabaseName(), DB::connection()->getConfig('username'));"`; use the result only if it names the intended disposable database and `cliniq_migrate`. The seeder refuses production, but Laravel drops tables **before** the seeder guard runs. Never point this command at clinic data.

### `php artisan tinker`
Anything you write in it changes the real database.

### MariaDB export and import
```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p cliniq > cliniq-backup.sql
C:\xampp\mysql\bin\mysql.exe -u root -p cliniq < cliniq-backup.sql
```
The import **overwrites the tables in that file.** Check the database name twice before running it.

---

## CLINIQ commands

### `php artisan cliniq:create-admin <username> --name="Full Name"`
Creates the first Admin/Principal account (ADR-079). Prints a generated **one-time password once**; it is never stored in a log. The Admin must change it at the first sign-in.

### `php artisan cliniq:reset-admin-password`
Break-glass reset for a locked-out Administrator. Asks for the username and a temporary password at the console (never on the command line). Record each use on paper with the Principal.

### `C:\xampp\php\php.exe artisan cliniq:backup`
Backs up to every enabled location now (ADR-037). The scheduler runs `cliniq:backup --if-due` every minute: it backs up once after the daily backup time (the `backup_time` setting, 16:00 by default, ADR-099), and within a minute of the PC starting if that time was missed (ADR-098). Sign-out starts it with `--user` and `--role` so the audit entry names who signed out. The command needs an installed public key and writes `.zip.enc`. A missing key fails before the database dump. Only local development and tests can use `--allow-unencrypted` when no key is installed.

### Backup key commands

Run these from the existing `backend/` folder on the clinic PC using PHP with sodium enabled. See [Encrypted backup handover](CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md#encrypted-backup-handover).

- `C:\xampp\php\php.exe artisan cliniq:security-check` reports Windows system and app storage disk protection, public key presence, and the CLINIQ Scheduler task state. When NTFS enforcement is enabled, it also checks the backup and restore work folders. Exit 0 means all enabled checks passed. Exit 1 means at least one needs attention or could not be verified.
- `C:\xampp\php\php.exe artisan cliniq:backup` starts a manual backup and records the Windows process account and SID when available. `--if-due` is for the scheduler. Sign-out starts its own worker and links the resulting backup to the authenticated logout entry.

- `C:\xampp\php\php.exe artisan cliniq:backup-key-setup` is the one-command first-time setup. Enter a new private key filename on the dedicated USB drive when prompted. It installs the public key automatically and prints the fingerprint.
- `C:\xampp\php\php.exe artisan cliniq:backup-key-generate` and `C:\xampp\php\php.exe artisan cliniq:backup-key-install "C:\Users\Installer\Downloads\backup-public.key"` remain available for key rotation. Add `--replace` and type the displayed confirmation when rotating the key.
- `C:\xampp\php\php.exe artisan cliniq:backup-key-check --private-key=E:\backup-private.key` verifies the first block of the newest successful encrypted backup using the key from offline custody.
- `C:\xampp\php\php.exe artisan cliniq:backup-restore "D:\.cliniq\backups\2026\12\cliniq-2026-12-14_at_16-00.zip.enc" --private-key="E:\backup-private.key"` creates a new database for inspection. Add `--drill` to verify it and remove the temporary database. For live replacement and rollback, use the [clinic recovery procedure](CLINIQ-Knowledge-Base/02-Architecture/Backup-And-Recovery-Flow.md).
- From the repository root, use `C:\xampp\php\php.exe scripts/decrypt-backup.php <encrypted-file> --info` to identify the required key. The [portable script instructions](scripts/README.md) cover decrypting the ZIP and extracting the SQL offline.

### `php artisan cliniq:sync-holidays`
Syncs the Philippine holidays only when the last good sync is 30+ days old (ADR-020). `--force` syncs now; `--file=holidays-ph.json` imports a local file when there is no internet.

**Sync holidays now (no command needed):** Settings → Holidays → **Sync holidays now** (Staff and Admin, ADR-102) fetches this year and next at once and shows the last sync and the next automatic fetch. The automatic check runs on the hour from 7:00 to 17:00 (school time) only while the scheduler runs (see [Scheduler](#scheduler)); a failed try is retried within the hour. With no `CLINIQ_HOLIDAY_SOURCE_URL`, sync is off and nothing is recorded. Only one sync runs at a time: if the command prints "A holiday sync is already running", wait a minute.

### `php artisan cliniq:close-missed-follow-ups`
Marks overdue pending follow-ups **Missed** (ADR-051). The scheduler runs it daily at 00:15.

### Scheduler
On the clinic PC, Windows Task Scheduler calls `php artisan schedule:run` every minute. In development use `php artisan schedule:work` instead. Three commands from the repository root set up the clinic PC's task, "CLINIQ Scheduler" (ADR-103). Run them in a terminal opened with **Run as administrator**, or double-click `scripts\scheduler.bat`, which shows a menu (1 install, 2 status, 3 remove) and asks Windows for administrator rights.

```powershell
npm run scheduler:install              # create or update the task (running it twice never makes a second one)
npm run scheduler:install -- -WhatIf   # dry run: print the exact task, change nothing
npm run scheduler:install -- -PhpPath "D:\xampp\php\php.exe"   # when XAMPP is not in C:\xampp
npm run scheduler:status               # read-only report; works without an administrator terminal
npm run scheduler:remove               # asks first, deletes only the task, no files
```

The task runs as the clinician's Windows account, whether or not anyone is signed in, with no stored password and no window. It runs every minute, on battery too, never two at once, and stops a run after an hour. If `C:\xampp\php\php.exe` is missing, install asks for the path. `status` shows the task's last run in plain words, the app's last scheduler check (the heartbeat behind "Automatic backups are not running", ADR-098), and, each as OK or Check, the Apache and MariaDB services, the time zones and `QUEUE_CONNECTION`. `npm run scheduler:test` checks the script without creating a task. Troubleshooting: [Environment Setup](CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md#scheduler-on-windows), "Scheduler on Windows".

---

## Caches

### `php artisan cache:clear`
Clears the application cache, including the rate-limit counters (120 requests a minute per user, 10 sign-ins a minute per address). Use it when testing hits "Too many requests".

### `php artisan config:clear`
Run it after editing `.env` if the change does not take effect.

### `php artisan optimize`
Clinic PC only (ADR-082): caches the configuration, routes, events and views. Run it after every update and after any `.env` change (`optimize:clear` first, edit, then `optimize` again). Never on a development machine: the cached configuration ignores the load-test vhost's `SetEnv DB_DATABASE`. Details: Environment-Setup.md, "Speed and reliability settings for the clinic PC".

The [November 25 four-size check](CLINIQ-Knowledge-Base/08-Logs/Load-Test-Nov25/NOTES.md) found that Vite dev's cold Login took 2,412 ms to first paint versus 272 ms in a production preview on this computer. For clinic speed checks, build the frontend with `npm run prod` and use the documented Apache setup. Those numbers are local measurements, not a clinic PC guarantee.

---

## Load testing (`backend/`)

### `php tools/load/build.php --students=900 --staff=60 --years=1`
Builds a fictional, repeatable school in `cliniq_testing`.
- **It runs `migrate:fresh` first**, so everything in `cliniq_testing` is replaced. It never touches `cliniq`.
- `--years=5` five school years; `--staff=150` larger staff; `--audit=100000` a big audit log; `--seed=<n>` another fixed seed; `--until=YYYY-MM-DD` stop at that day.
- `DB_DATABASE=cliniq_load` (or a `cliniq_check_*` name) builds there instead.
- Afterwards, `php tools/load/checks.php` runs read-only soundness checks.
- Accounts and passwords: `backend/tools/load/README.md`.

### `php tools/load/app-grants.php cliniq_testing > storage/load/grants-cliniq_testing.sql`
Writes the SQL that gives `cliniq_app` the same rights on that database as on `cliniq`. Apply it with `C:\xampp\mysql\bin\mysql.exe -u root -p < storage/load/grants-cliniq_testing.sql`. Needed once per database.

### `php tools/load/bench.php journey --runs=5`
Times one nurse's journey 5 times, including the paged lists of ADR-082. Needs the API served from Apache on `127.0.0.1:8081`, not `php artisan serve`. Results go to `storage/load/results.jsonl`.

### `php tools/load/bench.php crowd --people=5 --minutes=10 --pause=3`
Simulates several people at once, under the sign-in and request limits. `--base=http://localhost` targets another server. It stops at its first failure, so `first_failure` shows when the server gave way.

To measure on the five-year school and then restore the demo:
```bat
php tools/load/build.php --students=900 --staff=60 --years=5 --audit=100000
php tools/load/bench.php journey --runs=5
php artisan migrate:fresh --seeder="App\Shared\Database\DemoSchoolSeeder" --env=testing --force
```

---

## Screenshots (`screenshots/_capture/`)

### `node capture.mjs`
Retakes all 34 Project Plan screenshots, numbered 01–15 and 17–35 (`node capture.mjs 07 13` retakes only those). Set the two passwords first; they are never stored in a file:
```bat
set CLINIQ_CAPTURE_PASSWORD_STAFF=...
set CLINIQ_CAPTURE_PASSWORD_ADMIN=...
```
Uses the DemoSchoolSeeder data in `cliniq_check_shots`, with the capture clock frozen at December 2, 2026, 13:00. `screenshots/INDEX.md` has the exact isolated server settings and demo account names.

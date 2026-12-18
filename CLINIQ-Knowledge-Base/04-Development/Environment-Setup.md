# Environment Setup

**The frontend steps are done, and the backend foundation is scaffolded in `backend/`** (Sunday, November 1, 2026 — 02:44 PHT). Versions checked Saturday, October 31, 2026 on the development machine's XAMPP (`C:\xampp`).

| Step | Command | Purpose | State |
|---|---|---|---|
| Laravel init | see "Scaffold" below | Scaffolds the backend | Done |
| React init | `npm create vite@latest frontend -- --template react-ts` | Scaffolds frontend with TypeScript, via Vite | Done |
| Tailwind | `npm install tailwindcss` + config | Styling | Done |
| Sanctum | see "Scaffold" below | SPA authentication | Done |
| Charts | `npm install chart.js react-chartjs-2` | Dashboard charts | Done |
| MariaDB | Configure Laravel `.env` against XAMPP's MariaDB (`DB_CONNECTION=mariadb`) | Database connection | Done |
| Git | `git init` at the repo root | Version control from day one | Done |

Standardize all dev machines on **XAMPP**, not Laravel Herd: it matches the client's production environment. Node.js must be 22.22.2 or a later 22.x, 24.15 or a later 24.x, or 26 or later (`setup-step.md`).

## Pinned versions

| Component | Version | Note |
|---|---|---|
| XAMPP | 8.5.12-0 (`properties.ini`) | Windows x64 |
| PHP | 8.5.12, thread safe, x64 | Runs inside Apache as `php8apache2_4.dll` |
| Apache | 2.4.65 | `mod_rewrite` loaded, `httpd-vhosts.conf` included, listens on port 80 |
| MariaDB | 10.11.16 | Port 3306 |
| Composer | 2.9.8 | Run it with XAMPP's PHP, see below |
| Laravel | framework 13.42.0 (13.39.0 at the scaffold), skeleton 13.11.0 | Needs PHP 8.3 or newer. Has the `mariadb` driver |
| Laravel Sanctum | 4.3.3 | |
| Pest | 5.3.4, with `pest-plugin-laravel` 5.0.1 | Needs PHP 8.4 or newer |
| Laravel Pint | 1.32.1 | |
| Larastan | 3.13.2, with PHPStan 2.3.4 | |

**These versions are the development machine's.** Development and testing stay there for now (ADR-057). The clinic computer's check waits for deployment: run `C:\xampp\php\php.exe -v` and `SELECT VERSION();` there then (`LATER`). PHP older than 8.4 stops Pest on that machine, but Pest is a development tool; PHP older than 8.3 stops Laravel 13 itself.

## Set up a machine

Do these steps in order. They only change XAMPP's own configuration files.

1. Install XAMPP 8.5.12 to `C:\xampp`, and Composer 2.9.8.
2. Edit `C:\xampp\php\php.ini`, which both Apache and the command line read:
   - Set `date.timezone=Asia/Manila`. XAMPP ships `Europe/Berlin` (line 1902 of the file as installed).
   - Remove the `;` from `;extension=zip` and `;extension=intl`. Backups write zip files (ADR-052). `intl` backs Laravel's number and locale helpers.
   - Leave `memory_limit=512M`, `post_max_size=40M`, `upload_max_filesize=40M` and `max_execution_time=120` as they are. No large upload exists yet.
3. Harden MariaDB, once: see "MariaDB hardening" below.
4. Restart Apache and MySQL from the XAMPP Control Panel. Check with `C:\xampp\php\php.exe -m`: the list must include `intl`, `zip`, `pdo_mysql`, `openssl`, `mbstring`, `fileinfo` and `bcmath`.

## Run the frontend on the API (development)

Added Sunday, November 15, 2026 — 23:26 PHT for ADR-080. Two servers: the API from `backend/` with `php artisan serve` (port 8000), the frontend from `frontend/` with `npm run dev` (port 5173). The backend `.env` needs `CORS_ALLOWED_ORIGINS=http://localhost:5173` and `SANCTUM_STATEFUL_DOMAINS=localhost:5173`; the frontend reads `VITE_API_URL=http://localhost:8000/api` and the mode from `VITE_API_MODE` (all modules) or `VITE_API_MODE_<MODULE>` (one module; see `frontend/README.md`). With nothing set, the frontend runs on the mock. Run Vitest from a `D:` path, not `d:` (a lowercase drive letter makes it load its setup twice and fail).

**The clinic-PC build.** Build the frontend with `VITE_API_MODE=api` and no `VITE_API_URL`: it then calls the relative `/api`, served beside it at `http://localhost` (see "Clinic PC only" below), with no CORS needed.

**Small local Simulation data (ADR-092).** On a disposable `cliniq_testing`, `cliniq_load`, `cliniq_dev` (since Saturday, November 28, 2026 — 18:57 PHT) or `cliniq_check_*` database only, `php artisan migrate:fresh --seed --env=testing --force` builds five linked fictional records per daily-use list and the three fictional development accounts. The testing environment selects `cliniq_migrate`; the default local environment selects `cliniq_app`, which cannot drop `audit_logs`. Verify both the database and account before running (see `COMMANDS.md`). `migrate:fresh` drops tables before the seeder's production/database guard can run, so never use this command on the clinic database. A second `php artisan db:seed --env=testing` skips a database that already has users or patient records.

The small seed shows realistic fictional labels and varied cases across grades, visits, incidents, supplies, calendar events and reports. Its internal class and console output still say “Simulation.” Existing seeded rows are not rewritten by a code update; use a verified disposable database for a fresh seed.

## MariaDB hardening

**On the clinic PC, use `C:\xampp\php\php.exe artisan cliniq:db-setup` instead of steps 1, 3 and 4** (added Friday, December 18, 2026 — 12:42 PHT). It sets the root password if it is blank, creates the database, `cliniq_migrate` and `cliniq_app`, creates the tables, grants `cliniq_app` its rights and writes `.env`. Step 2, `bind-address`, is still done by hand. The command refuses a database that already has tables. See [INSTALL-COMMANDS.md](../../INSTALL-COMMANDS.md).

Do this once on Zean's own machine. XAMPP's MariaDB ships listening on the network, with a blank `root` password. Run the SQL with `C:\xampp\mysql\bin\mysql.exe -u root`.

1. Set a root password. Keep it out of the repository.
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY '<a real password>';
   ALTER USER 'root'@'127.0.0.1' IDENTIFIED BY '<a real password>';
   ALTER USER 'root'@'::1' IDENTIFIED BY '<a real password>';
   ```
   phpMyAdmin then needs the same password in `C:\xampp\phpMyAdmin\config.inc.php`.
2. Stop it listening on the network. In `C:\xampp\mysql\bin\my.ini`, under `[mysqld]`, uncomment `bind-address="127.0.0.1"`, then restart MySQL. Check with `netstat -an | findstr 3306`: it must show `127.0.0.1:3306`, not `0.0.0.0:3306`.
3. Create the database and a dedicated application user with only what the application needs.
   ```sql
   CREATE DATABASE IF NOT EXISTS cliniq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'cliniq_app'@'localhost' IDENTIFIED BY '<a real password>';
   ```
   Migrate with the separate schema account first. Give `cliniq_app` `SELECT` and `INSERT` on the schema, and grant `UPDATE` and `DELETE` only per application table that needs them. Exclude `audit_logs` and `migrations` from the write grants. Review `SHOW GRANTS FOR 'cliniq_app'@'localhost';` for any broader grants from an older setup. The checked-in grant generator currently accepts suffixed database names only, so the administrator must review and apply the clinic database grants.
4. Stop using `root` in `.env`: set `DB_USERNAME=cliniq_app` and its password.

The clinic computer repeats these steps. Real data never crosses a network: CLINIQ runs on the clinic PC only (see "Clinic PC only" below).

### Encrypted backup handover

Run the backup commands with `C:\xampp\php\php.exe` so the terminal uses the same PHP installation that IT configured for the clinic.

Before the first scheduled clinic backup, IT enables `extension=sodium` in XAMPP's PHP configuration and restarts Apache. Verify it with `C:\xampp\php\php.exe --ri sodium`. The Principal is the primary offline key holder and IT is the alternate, as recorded in [ADR-105](../06-Decisions/ADR-105-Encrypted-Backups-And-Command-Line-Restore.md).

1. After the database setup, plug in the dedicated key USB drive and check its drive letter in File Explorer. Open PowerShell in the clinic PC's existing CLINIQ `backend` folder, which contains `artisan`. Run one setup command: `C:\xampp\php\php.exe artisan cliniq:backup-key-setup`. When asked, enter a new filename directly on that USB drive, for example `F:\backup-private.key` if Windows assigned it `F:`. The command installs the public key automatically at `storage/app/keys/backup-public.key` and prints its fingerprint. Write down that fingerprint. No PowerShell variables or separate public-key file are needed. The private key has no passphrase and relies on offline custody. Restrict write access to `storage/app/keys` to the installer and allow read access to Apache and the scheduled task account.
2. On the Backup page, choose **Back up now** and verify an encrypted `.zip.enc` on the external backup drive. A missing public key fails the backup, including the first scheduled run.
3. With the key USB drive still connected, run `C:\xampp\php\php.exe artisan cliniq:backup-key-check --private-key=F:\backup-private.key` using its actual letter. Complete the [restore drill](../02-Architecture/Backup-And-Recovery-Flow.md#monthly-drill-and-deployment-acceptance). Then eject the drive and hand it to the Principal for offline custody. Keep an offline copy with IT as alternate.
4. Run `C:\xampp\php\php.exe artisan cliniq:security-check` in `backend`. It reads Windows volume protection for the system and app storage drives, checks the installed public key, and reports the registered Windows task state. Ask IT to verify any `UNKNOWN` result with an account that can inspect that Windows setting. If MariaDB stores data on another volume, verify that drive separately. Check the Backup page for evidence that the scheduler has actually run.

To rotate, install the new public key with `--replace` and type the displayed confirmation. The old fingerprint is recorded locally and the old private key is still needed to open those copies.

The restore importer reads `CLINIQ_MYSQL_PATH` (default `C:\xampp\mysql\bin\mysql.exe`). Enable PHP sodium and ZIP. IT enters a privileged MariaDB username and a hidden password during restore. That account creates the target database and a temporary account with access limited to that database. Live replacement also needs the privileges to inspect MariaDB connections (`PROCESS`), inspect schema objects and move tables between databases. The restore log is `backend\storage\logs\restore.log`. Include the [standalone decrypt script](../../scripts/README.md) in the deployment kit. See the full [backup and recovery procedure](../02-Architecture/Backup-And-Recovery-Flow.md).

For manual verification, an administrator can run `manage-bde -status %SystemDrive%` in an elevated Command Prompt. On eligible Windows Home devices, check **Settings → Privacy & security → Device encryption**. Verify active protection on the volume holding the database and app storage.

#### Check Windows permissions at handover

Before using real data, IT checks **Properties → Security → Advanced → Effective Access** on the clinic PC and the custody USB. Check permissions inherited from parent folders as well as permissions assigned directly to each folder. Test the accounts that actually run Apache, the Windows scheduled task and interactive restore.

| Location | Accounts that need access |
|---|---|
| `backend\storage\app\keys` | IT’s key installer can write. Apache, the scheduled-task account and IT restore operators can read the installed public key. |
| `backend\storage\app\backup-work` | Apache and the scheduled-task account can create, read and remove their backup work files. IT’s restore operator also needs this access for the safety backup during live replacement. |
| `backend\storage\app\restore-work` | Authorized IT restore operators can create, read and remove restore work files. These files can contain decrypted SQL and temporary database credentials. |
| `backend\storage\logs\restore.log` | Authorized IT restore operators can append. IT and approved reviewers can read. Check effective access on the parent logs directory as well. |
| Configured backup destinations | Apache, the scheduled-task account and IT restore operators can write the encrypted backups they create. |
| Private key on the custody USB | The Principal and designated IT custodian have access. Eject the USB after the drill and return it to offline custody. |

Verify that ordinary users outside these roles lack access to the protected folders. If IT cannot verify an account’s permissions, resolve that before running the real handover drill.

To enforce the work-folder and private-key creation checks, first create `backend\storage\app\backup-work`, `backend\storage\app\restore-work`, and a dedicated directory on the NTFS custody USB. Run `whoami /user` under each approved Windows account to obtain its SID. Set `CLINIQ_WINDOWS_BACKUP_TRUSTED_SIDS` to the approved account SIDs separated by commas, then set `CLINIQ_ENFORCE_WINDOWS_BACKUP_PERMISSIONS=true` in the deployment configuration. Apply the same settings to Apache, the scheduler and the restore operator's CLI. Enforcement is off by default.

The check requires a local NTFS folder with an approved owner and approved allow entries, including inherited entries. Windows SYSTEM and local Administrators are included automatically. Check the membership of any group before approving its SID. Verify that ordinary users cannot replace or modify the folders through their parents. The commands refuse an unverified folder before writing plaintext backup or restore files, MariaDB client options, or a newly generated private key. Run `cliniq:security-check` to check the two work folders without writing files. Use the handover permissions check for the public-key directory, the restore log, encrypted backup destinations, and output created by the standalone script.

## Scaffold

On this machine `composer` on the PATH runs a different PHP (the WinGet 8.5.6), so call Composer through XAMPP's PHP. The project was created in a scratch folder outside the repository and copied into `backend/` without the skeleton's migrations, factory, seeder, `User` model and web assets. It is recorded here for a rebuild; on any other machine run `composer install` in `backend/`. The `-d` flags stand in for `php.ini` steps not yet done.

```bat
set PHP=C:\xampp\php\php.exe -d extension=zip -d extension=intl -d memory_limit=-1
set COMPOSER=C:\ProgramData\ComposerSetup\bin\composer.phar
%PHP% %COMPOSER% create-project laravel/laravel:13.11.0 cliniq-scaffold --no-scripts
cd cliniq-scaffold
%PHP% %COMPOSER% require laravel/sanctum:^4.3 --no-scripts
%PHP% %COMPOSER% remove --dev phpunit/phpunit laravel/pao laravel/pail --no-scripts
%PHP% %COMPOSER% require --dev pestphp/pest:^5.3 pestphp/pest-plugin-laravel:^5.0 laravel/pint:^1.32 larastan/larastan:^3.13 --no-scripts -W
```

`composer.lock` is committed, so `composer install` gives every machine the same versions.

## Serve `backend/public` from Apache

Point Apache at Laravel's `public` folder only, never at `backend/` itself: `.env` sits there. CLINIQ is reached at `http://localhost` on the clinic PC only (ADR-079). Add this to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, with the real folder:

```apache
<VirtualHost 127.0.0.1:80>
    ServerName localhost
    DocumentRoot "C:/CLINIQ/backend/public"
    DirectoryIndex index.html index.php
    <Directory "C:/CLINIQ/backend/public">
        AllowOverride None
        Options -Indexes +FollowSymLinks -MultiViews
        Require local
        RewriteEngine On
        RewriteCond %{HTTP:Authorization} .
        RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
        RewriteCond %{HTTP:x-xsrf-token} .
        RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]
        # The API goes to Laravel.
        RewriteCond %{REQUEST_URI} ^/(api|sanctum|cliniq-dev)(/|$)
        RewriteRule ^ index.php [L]
        # Real files (the built frontend) are served as they are.
        RewriteCond %{REQUEST_FILENAME} -f
        RewriteRule ^ - [L]
        # A missing hashed file (a tab opened before an update) is a 404, not the page.
        RewriteRule ^assets/ - [R=404,L]
        # Every other address is a screen: the frontend's router handles it.
        RewriteRule ^ index.html [L]
    </Directory>
    <Files "index.html">
        Header set Cache-Control "no-store"
    </Files>
</VirtualHost>
```

In `C:\xampp\apache\conf\httpd.conf`, change `Listen 80` to `Listen 127.0.0.1:80`, so Apache does not answer on the network at all. MariaDB is already bound to `127.0.0.1` (above). No hosts-file entry is needed.

**How the built frontend is served** (settled Sunday, November 29, 2026 — 08:08 PHT; it was `LATER`). Apache serves the built frontend and the API from the same `http://localhost`. Build it from the repo root with `npm run prod`, which builds with `VITE_API_URL=/api` and copies `frontend/dist` into `backend/public` (`index.php`, `.htaccess`, `favicon.ico` and `robots.txt` stay). `/api` and `/sanctum` go to Laravel; any other address that is not a file gets `index.html`, so a refresh on `/students` opens that screen. `AllowOverride None` means `backend/public/.htaccess` is not read: those rules would send screen addresses to Laravel, which has no web routes. The same rules run on the local demo vhost at `http://localhost:8081` (`backend/storage/load/vhost-8081.conf`). After an update, `index.html` is fetched fresh: it is sent with `no-store`, because a browser that restores its old tabs at start-up reuses a cached page even when it is marked `no-cache` (ADR-097). A tab left open across the update reloads once when it asks for a screen file the update removed (`frontend/src/lib/staleBuild.ts`, `vite:preloadError`); if the file is still missing, it shows "CLINIQ was updated. Reload to continue." instead of an error. Restart Apache after any change to `httpd-vhosts.conf`: the rules take effect only then.

## Clinic PC only

Rewritten Sunday, November 08, 2026 — 18:35 PHT for ADR-079, which reinforces ADR-029: CLINIQ is deployed on the clinic PC only. Nobody reaches it from another computer, and the Principal receives a monthly PDF. This replaces the earlier note that another device on the LAN could reach it (ADR-029 note of October 31, 2026).

**Address and network**

- The address is `http://localhost`, typed on the clinic PC.
- No fixed IP, no hostname, no router entries, no certificate.
- Windows Firewall blocks inbound connections to Apache (port 80) and MariaDB (port 3306). Nothing is forwarded from the router.
- HTTPS is not needed: no request leaves the PC, so nothing travels over a network to be read. This closes the "HTTPS on the LAN" item of ADR-057.

**Environment values for the clinic PC** (all in `backend/.env`, so a later network decision needs no code change):

| Key | Clinic PC | Why |
|---|---|---|
| `APP_URL` | `http://localhost` | The one address |
| `CORS_ALLOWED_ORIGINS` | `http://localhost` | The frontend is served from the same origin |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost` | Port 80, so no port is added (Sanctum needs the port only when the address has one) |
| `SESSION_DOMAIN` | empty (null) | A host-only cookie for `localhost`; no `Domain` attribute is needed |
| `SESSION_SECURE_COOKIE` | `false` | Plain HTTP; see below |

`backend/.env.example` keeps the development values (`http://localhost:5173`, `localhost:5173`).

**The `secure` cookie flag on `http://localhost` (checked Sunday, November 08, 2026 — 18:35 PHT).** MDN's `Set-Cookie` reference says a `Secure` cookie is sent only over `https:` "except on localhost", that insecure (`http:`) sites cannot set `Secure` cookies, and that the HTTPS requirement is ignored when localhost sets one. So a `Secure` cookie could work on `http://localhost` in current browsers, but only through that browser exception. CLINIQ does not rely on it: `SESSION_SECURE_COOKIE=false` while the address is plain `http://localhost`, and `true` the day HTTPS is added. The real backend must check this at start-up (B2): if `APP_URL` starts with `https://` and the flag is off, or the flag is on and `APP_URL` is `http://` on any host other than `localhost`, it refuses to start with a clear message. The second case would otherwise fail silently: the browser drops the cookie and nobody can sign in. Sources: [MDN Set-Cookie](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Set-Cookie), [Laravel Sanctum, SPA authentication](https://laravel.com/docs/12.x/sanctum#spa-authentication).

**The room is shared and unlocked.** The clinic PC therefore needs:

- a Windows sign-in password, and the screen locked after 5 to 10 minutes idle (a Windows setting, separate from CLINIQ's idle sign-out);
- BitLocker on the drive if the PC runs Windows Pro;
- one Staff account per person, including whoever covers for the nurse; no shared account;
- backups kept away from the room (below).

**Backups.** A backup stored only on the clinic PC's own disk is not enough: a theft, a fire or a failed disk takes the data and the backup together. At least one enabled backup location (ADR-052) must be a drive that is taken out of the room after the backup. The backup at sign-out (ADR-037; on by default, a setting since ADR-099) runs as its own `php.exe artisan cliniq:backup` process, so signing out does not wait for it. It uses `C:\xampp\php\php.exe` (set `CLINIQ_PHP_PATH` if PHP is elsewhere) and runs inside the sign-out request if that file is missing (Monday, November 30, 2026 — 04:43 PHT).

**If the school later joins the PC to the main school network.** That needs a new decision. What would change: a hostname for the PC; a Windows Firewall rule that allows only approved addresses; HTTPS with a local certificate; and the environment values above (`APP_URL`, the CORS origin, the Sanctum stateful domain, `SESSION_SECURE_COOKIE=true`). Apache's `Listen` and `Require` lines change with them. No code changes.

## Speed and reliability settings for the clinic PC (ADR-082)

**On the clinic PC, `npm run xampp:config` applies items 2 to 4 below, the `php.ini` and `my.ini` settings of "Set up a machine" and "MariaDB hardening", and the vhost of "Serve `backend/public` from Apache"** (added Friday, December 18, 2026 — 13:00 PHT). It backs up each file first and checks the result with `httpd -t`. See [INSTALL-COMMANDS.md](../../INSTALL-COMMANDS.md), step 1.

Added Thursday, November 19, 2026 — 12:18 PHT. Apply these on the clinic PC, **not** on a development machine. They were measured against the five-year load-test school (`backend/tools/load/`, 63 MB of data, about 100,000 audit entries) on Zean's machine. None of them changes what the system does.

Follow-up measurement (Wednesday, November 25, 2026 — 22:54 PHT): the cold Login painted in 2,412 ms through Vite dev and 272 ms through a production preview on this computer, without loading student data. Use the built frontend and the Apache/PHP settings below for the clinic PC; do not judge its page speed from `npm run dev` or `php artisan serve`. The four-size API and browser numbers, with their limits, are in [November 25 performance notes](../08-Logs/Load-Test-Nov25/NOTES.md).

**1. Cache Laravel's configuration, routes, events and views.** Run this from `backend\` after every update and after any change to `.env`:

```bat
C:\xampp\php\php.exe artisan optimize
```

Before editing `.env`, run `C:\xampp\php\php.exe artisan optimize:clear`, then edit `.env`, then run `optimize` again. This is a reliability fix as well as a speed one. Without it, Laravel reads `.env` on every request, and under parallel requests Apache's threaded PHP sometimes saw no `.env` at all. The browser sends several requests at once for each screen. On Thursday, November 19, 2026 the load test recorded 16 requests answered 500 because `APP_ENV` read as `production` and 3 because `APP_KEY` was missing, all under parallel requests. A cached configuration is read once and does not have this problem.

Never cache on a development machine. The load-test vhost's `SetEnv DB_DATABASE` would be ignored, and the cached `.env` points at `cliniq`.

**Update Saturday, November 28, 2026 — 17:23 PHT:** the cause is now fixed in code on every machine: `Env::disablePutenv()` in `backend/bootstrap/app.php`. Apache's threads share one process environment, and `putenv` let one request's shutdown remove another request's `.env` values. Under 10 parallel requests, 29% failed before the fix and 0% after ([numbers](../08-Logs/Load-Test-Nov28/NOTES.md)). `optimize` is now a speed step only.

**2. OPcache.** XAMPP's PHP 8.5 has OPcache built in, and it is on by default. In `C:\xampp\php\php.ini`, under `[opcache]`, set:

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=60
```

With `validate_timestamps=1`, an update is picked up within a minute. Restart Apache after an update to pick it up at once.

**3. Compression and caching of the built frontend.** In `C:\xampp\apache\conf\httpd.conf`, uncomment `LoadModule filter_module modules/mod_filter.so` and `LoadModule deflate_module modules/mod_deflate.so` (`mod_headers` is already loaded). `AddOutputFilterByType` comes from `mod_filter`; without it Apache refuses to start (found Friday, December 18, 2026 — 13:00 PHT, with `httpd -t`). Then add the following inside CLINIQ's `<VirtualHost>`. The `assets/` files carry a content hash in their names, so the browser may keep them for a year. `index.html` is never stored (`no-store`), so an update is seen at once, even in a tab the browser restores at start-up (ADR-097).

```apache
AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml
<LocationMatch "^/assets/">
    Header set Cache-Control "public, max-age=31536000, immutable"
</LocationMatch>
<Files "index.html">
    Header set Cache-Control "no-store"
</Files>
```

The API's JSON is compressed too. A screen now receives one page of a list, a few kilobytes, so this mostly helps the first load of the frontend: about 1 MB of JavaScript, about 300 KB compressed.

**4. MariaDB's buffer pool.** XAMPP ships `innodb_buffer_pool_size=16M`, but the five-year school is 63 MB. In `C:\xampp\mysql\bin\my.ini`, under `[mysqld]`, set:

```ini
innodb_buffer_pool_size=256M
```

Then restart MySQL from the XAMPP Control Panel. 256 MB holds the whole database with room to grow on a 4 GB PC. Check it with `SELECT @@innodb_buffer_pool_size/1048576;`.

**5. PHP memory.** Keep `memory_limit=512M` in `php.ini`. The screens never read a whole list any more, and the Audit Log printout is streamed from the server in bounded chunks (ADR-093), so it no longer holds the whole list (about 29 MB for 100,000 entries) at once.

## Checklist so sign-outs and load errors do not come back

Added Saturday, November 28, 2026 — 17:23 PHT, after the defense on Friday, November 27, 2026 ([session](../08-Logs/Agent-Sessions/2026-11-28-backend-signouts-load-errors-env-race.md)). Check each line on the clinic PC and on any machine used for a demo.

1. **One address, matching settings.** The page and the API come from the same origin: `http://localhost` on the clinic PC (ADR-079), or `http://localhost:8081` for the local Apache demo vhost. `SANCTUM_STATEFUL_DOMAINS` names that host and port (`localhost`, or `localhost:8081`); the 8081 vhost sets it with `SetEnv`. A page served from a different origin than the one listed is not stateful, and every call answers 401, which signs the person out.
2. **The app's database is never a test database.** The clinic PC uses `cliniq`. A demo machine uses `cliniq_dev`, not `cliniq_testing`: `composer test`, `migrate:fresh` and the load builder empty `cliniq_testing`, which signs everyone out and removes the records being shown. Run Pest with `DB_DATABASE=cliniq_check_pest` (COMMANDS.md).
3. **`backend/bootstrap/app.php` keeps `Env::disablePutenv()`.** Without it, Apache's threaded PHP gives random 500s and false sign-outs under parallel requests.
4. **The frontend is the production build**, built with `$env:VITE_API_URL="/api"` (PowerShell; `frontend/.env` points at `:8000`) and copied into `backend/public`, so it calls `/api` on the same origin. `npm run dev` is about 9 times slower to paint (Load-Test-Nov25).
5. **Apache, not `php artisan serve`.** The built-in server handles one request at a time.
6. **The clinic-PC speed settings above** (`optimize` after each update, OPcache, compression, `innodb_buffer_pool_size`).
7. **After a change of origin or cookie settings, clear the `localhost` cookies once** in the clinic browser. A stale `cliniq-session` or `XSRF-TOKEN` from another port or setup is sent with every call; cookies on `localhost` are shared by every port.
8. **When a sign-out looks wrong,** check the audit log for "Signed out (idle)". Only the idle sign-out writes that entry; a 401 for any other reason writes nothing. Apache's `access.log` shows the status code of each call.

## Developer Console on the clinic PC

Run the migrations and package the frontend with the normal production build. The production script places the developer UI in `backend/storage/app/developer-ui`, outside Apache's public directory. The authenticated developer API serves it.

Setup is one guided command. Start Apache in XAMPP, plug in the developer's NTFS USB, open PowerShell **as administrator**, and from `backend` run:

```
C:\xampp\php\php.exe artisan cliniq:dev-setup
```

The wizard:

1. Shows the current Windows account and asks whether it is the developer's account. Answer No to pick another local account from a list. CLINIQ then prepares the clinic PC only; sign into that account and run the command again.
2. Detects the Windows account running Apache and asks you to confirm it.
3. Lists the connected NTFS USB drives and asks for the key folder on the chosen drive (default `<drive>:\DeveloperKeys`). Use a new or empty folder.
4. Asks for the typed phrase `PROVISION DEVELOPER`. It then creates and protects the server folders (`backend/storage/app/keys/developer`, `developer-machine`, `developer-runtime`, `developer-deployment`, and `backend/storage/logs/developer`). It saves the two Windows account IDs in `developer-deployment/settings.json`.
5. Generates the key pair on the USB and runs authenticator enrollment.
6. Prints the console address, `http://localhost/cliniq-dev`. Choose `developer-private.pk8` from the USB and enter the authenticator code.

If enrollment fails, the USB keys are kept. Run the command again and choose the same folder; the wizard offers to reuse the matching pair.

Choose the activity readers after the Principal and the privacy officer have accounts, have changed their temporary passwords and have enrolled authenticators. In elevated PowerShell, from `backend`, run `C:\xampp\php\php.exe artisan cliniq:dev-readers`. Pick both accounts from the list and type `SET ACTIVITY READERS`.

To recover a lost key or rotate it, run `C:\xampp\php\php.exe artisan cliniq:dev-setup --replace` from the designated Windows account. Choose a new USB folder and type `PREPARE DEV KEY`, then `REPLACE DEV KEY` at enrollment. Rotation invalidates existing developer sessions.

The environment variables `CLINIQ_DEVELOPER_OPERATOR_SID`, `CLINIQ_DEVELOPER_APACHE_SID` and `CLINIQ_DEVELOPER_ACTIVITY_READERS` are optional. When set, they override the wizard's saved files. Use them only when school IT manages the deployment configuration. Preserve the machine secret, journal and checkpoint under the school's recovery procedure.

The first Admin form is independent of backup and scheduler setup. Cancel it before submission to leave accounts untouched. The new Admin changes the temporary password and enrolls an authenticator on first sign-in. Check the scheduler status in the console and follow the existing elevated installer below.

For Apply pending migrations, review the listed migration names, enter the separate MariaDB migration account login, and type `MIGRATE DATABASE`. The worker uses the login for that run only. If the list changes, review it again before retrying. Leave the restricted application database account in place. For a restore when backup history cannot be read, select Local encrypted archive path and enter the absolute path to an existing CLINIQ `.zip.enc` archive on the clinic PC or a connected local drive. Enter the distinct offline backup key path and the usual typed restore confirmation. A missing live database can be recovered into a new schema; the live-replacement workflow still requires a successful safety backup of the current live database.

## Scheduler on Windows

Rewritten Tuesday, December 01, 2026 — 09:49 PHT for [ADR-103](../06-Decisions/ADR-103-One-Command-Installs-The-Scheduler-Task.md). It replaces the hand-typed `schtasks` command and its stored-password recommendation of Monday, November 30, 2026.

Laravel's scheduler needs one Windows task, "CLINIQ Scheduler", that runs `php artisan schedule:run` every minute. One command installs it: `npm run scheduler:install` from the repository root, or a double-click on `scripts\scheduler.bat` (all commands: COMMANDS.md, "Scheduler"). Without the task, automatic backups and the daily jobs do not run, and the Backup page and Dashboard say "Automatic backups are not running" (ADR-098). On a development machine, `php artisan schedule:work` in `backend/` does the same while its window stays open. Do not install the task on a development machine: it would back up whatever database `backend/.env` names, every day.

**Checklist on the clinic PC.** Do it after "Clinic PC only" and the speed settings above, once `composer install` has run in `backend` and the CLINIQ folder is where it will stay.

1. Sign in to Windows as the clinician: by default the task runs as the person signed in at the screen.
2. Open Terminal with **Run as administrator** in the CLINIQ folder, or double-click `scripts\scheduler.bat` and choose 1. If IT's administrator account answers the Windows prompt, the task still runs as the person signed in at the screen. To choose another account, add `-- -User <PC>\<name>`.
3. Run `npm run scheduler:install -- -WhatIf`. Check the account, the program (`php.exe`) and the `artisan` path it prints. Nothing is changed.
4. Run `npm run scheduler:install`. If XAMPP is not in `C:\xampp`, it asks for the path to `php.exe` (or pass `-- -PhpPath "<path>"`).
5. Wait two minutes, then run `npm run scheduler:status`. It must show "Installed, Ready", a last run with "OK", and an app heartbeat that is "running". Fix every line marked **Check**: Apache and MariaDB as Windows services that start automatically (XAMPP Control Panel as administrator, tick **Svc**), the Windows time zone (UTC+08:00), `date.timezone=Asia/Manila` in `php.ini`, and `QUEUE_CONNECTION=sync`.
6. Restart the PC and leave it at the sign-in screen for two minutes. Sign in and run `npm run scheduler:status` again: the last run must be earlier than the sign-in, which shows the task runs with nobody signed in.
7. Open the Backup page: "Automatic backups are not running" must not show.
8. After moving the CLINIQ folder or XAMPP, run `npm run scheduler:install` again. `status` reports the stale path until then.

**The account.** The task runs as the clinician's Windows account in Windows' "do not store password" mode (S4U). It runs whether or not anyone is signed in, keeps working after a password change, shows no window, and reaches only drives on the PC or plugged into it. That is enough, because every backup location is such a drive (ADR-039, ADR-052). The account must be able to write to every backup location, to `backend\storage` (logs, cache, the heartbeat of ADR-098), and to run `php.exe`. The clinician's own account already can. The choices:

| Account | Good | Watch out |
|---|---|---|
| The clinician's Windows account, no stored password (what install does; ADR-103) | Nothing to keep in step; no password stored; no window | Local drives only, no network share. Not yet tried with a Microsoft-account sign-in: if Windows refuses it, `status` says so (see below) |
| The same account with a stored password (the recommendation before ADR-103) | Works where Windows refuses the no-password mode | Set by hand (below). It stops silently whenever the password changes until the new one is entered in the task |
| A dedicated local account such as `cliniq`, not an administrator | Separate from any person | Install with `-- -User <PC>\cliniq`; give it write access to the CLINIQ folder and each backup folder |
| `SYSTEM` | No password | Not offered by the script: full rights on the computer, more than a backup needs, and the files it writes in `backend\storage` belong to SYSTEM |

**Troubleshooting.**

| What you see | Why | Fix |
|---|---|---|
| `status`: "Not installed", or the Backup page says "Automatic backups are not running" | The task is missing, or `status` ran without administrator rights and cannot see a task installed by an administrator | Run `status` from an administrator terminal; if it is still missing, run install |
| `status`, Paths: "Check: … no longer exists" or "another copy of CLINIQ" | The CLINIQ or XAMPP folder moved, or install ran from another copy | Run install again from the folder the clinic uses (with `-PhpPath` if XAMPP moved) |
| `status`, Last run: "Windows refused to start it as this account without a stored password" | Windows refuses the no-password mode for this account (for example a Microsoft-account sign-in, or an account that may not run background tasks) | Install for a dedicated local account (`-- -User <PC>\cliniq`), or in Task Scheduler open CLINIQ Scheduler → Properties, untick "Do not store password" and enter the password (then re-enter it after every password change) |
| `status`, Last run: "PHP stopped with an error (code N)" | A job failed, or Laravel could not start (`vendor` missing, MariaDB stopped) | Read `backend\storage\logs\laravel.log`; run `C:\xampp\php\php.exe artisan schedule:run` in `backend` by hand to see the error |
| Last run "OK", but the heartbeat says "not running" and no backup is made | A stale overlap lock: the PC was switched off while a job ran, and Laravel skips that job until the lock expires. Since ADR-102 the backup and holiday locks expire after 10 minutes; before that, 24 hours | Wait 10 minutes, or clear it at once: in `backend`, run `C:\xampp\php\php.exe artisan schedule:clear-cache` |
| Double-clicking `scheduler.bat` fails at the administrator prompt | The CLINIQ folder's path contains an apostrophe (`'`), which the `.bat` cannot pass to Windows | Run the npm commands from a terminal opened with Run as administrator instead |
| A black window flashes every minute | The task was changed by hand to "Run only when user is logged on" | Run install again: it restores the background mode |
| `status`, "Runs as" names the wrong account | Install ran while another person was signed in, or with the wrong `-User` | Run install again with `-- -User <PC>\<name>` |
| Install or remove says "needs an administrator terminal" | The terminal is not elevated | Open Terminal with Run as administrator, or double-click `scripts\scheduler.bat` |

The task runs the three scheduled jobs described above. A computer that is off misses scheduled minutes; the backup checks for a missed run when the computer starts again (ADR-098).

*Update (Sunday, November 15, 2026 — 08:38 PHT, code at `397e000`):* the backend now schedules three jobs in `backend/routes/console.php`, so the task is needed on the clinic PC: `cliniq:close-missed-follow-ups` (daily, 00:15), `cliniq:backup` (daily, 18:00; since Monday, November 30, 2026 — 05:25 PHT, ADR-098, `cliniq:backup --if-due` every minute, which backs up once after 16:00 (moved from 18:00, school closes at 5 PM; since ADR-099 the `backup_time` setting on the Settings page) and catches up a missed 16:00 within a minute of the PC starting; each check is the heartbeat behind the "Automatic backups are not running" warning) and `cliniq:sync-holidays` (hourly from 7:00 to 17:00 (ADR-102); it fetches only when the last good sync is 30 or more days old).

## Authenticator recovery: the encryption key and the Administrator's break-glass

Added Saturday, November 07, 2026 — 13:24 PHT for [ADR-073](../06-Decisions/ADR-073-Password-Recovery-With-An-Authenticator-App.md). Nothing here is built before phase B2. *Update (Sunday, November 15, 2026 — 08:38 PHT): built; `cliniq:reset-admin-password` is in `backend/routes/console.php` and behaves as described below.*

**The key.** `users.totp_secret` is encrypted with Laravel `Crypt`, which uses `APP_KEY` in `backend/.env`. The key lives in the environment, never in the database or the repository. If it is lost, every authenticator stops working and has to be set up again. If it leaks with a database copy, the secrets can be read. So:

- Keep `APP_KEY` out of the database backups. A copy is kept in a password-protected file, never on the backup drives in plain text; the file's password is kept apart from the file, with the handover documents (Zean, Saturday, November 14, 2026 — 23:00 PHT).
- Never run `php artisan key:generate` on the clinic computer once accounts exist: it would break every authenticator and every session. To rotate the key, use Laravel's `APP_PREVIOUS_KEYS`.

**Break-glass for the Administrator.** Nobody in the app can reset the Administrator's password (ADR-033, ADR-073). The Administrator sets up the authenticator at handover and keeps the 8 recovery codes. If the password, the phone and the codes are all lost, someone at the clinic computer with Windows access to `C:\CLINIQ\backend` runs this offline:

```bat
"C:\xampp\php\php.exe" "C:\CLINIQ\backend\artisan" cliniq:reset-admin-password
```

The command (built in B10; planned for B2):

- asks for the Administrator's username and a temporary password at the console, never as an argument;
- sets `must_change_password = 1`, so the Admin chooses a new one at the next sign-in;
- clears the lock and writes an audit entry, "Reset password with the break-glass command", by action only.

It works only on the clinic computer, since it needs the files and the database account. Record each use on paper with the Principal.

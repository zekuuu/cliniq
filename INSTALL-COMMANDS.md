# CLINIQ Installation Commands

Written Friday, December 18, 2026 — 12:26 PHT. Put into one strict order at 13:02 PHT.

This sheet installs CLINIQ on the clinic PC. Do the steps from top to bottom: each one assumes the ones before it are done. Replacing or recovering something later is at the end. Daily operations, and everything the Developer Console does, are in [COMMANDS.md](COMMANDS.md). The reasons behind the steps are in [Environment Setup](CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md).

Each step says where to do it:
- **root**: a terminal in the CLINIQ folder.
- **backend** / **frontend**: a terminal in that subfolder of the CLINIQ folder.
- **Admin**: PowerShell opened with **Run as administrator**. To open one in the folder you are already in, run this in PowerShell and click **Yes** at the Windows prompt:
  ```powershell
  Start-Process powershell -Verb RunAs -ArgumentList '-NoExit', '-Command', "Set-Location -LiteralPath '$PWD'"
  ```
  A folder name that contains an apostrophe (`'`) breaks this command; open the window from the Start menu instead.

⚠ marks a step that can break existing data or sign-ins if it is repeated later.

## A. Prepare the PC

1. **Install the software.** XAMPP 8.5.12 into `C:\xampp`, Composer 2.9.8, and Node.js with npm.
2. **Place the CLINIQ folder where it will stay**, for example `C:\CLINIQ`. Steps 7 and 23 record this path. If you move the folder later, see "Replace or recover".
3. **Sign in to Windows as the clinician.** The scheduler task (step 23) runs as the account that installs it.
4. **Set the time zone to UTC+08:00** (Admin).
   ```powershell
   Set-TimeZone -Id "Singapore Standard Time"
   ```
   `Get-TimeZone` must show `BaseUtcOffset 08:00:00`. Singapore time is the same as Philippine time.
5. **Protect the Windows account** in Windows Settings:
   - Set a sign-in password.
   - Lock the screen after 5 to 10 minutes idle.
   - Turn on BitLocker (Windows Pro) or Device encryption (Windows Home).

## B. Configure XAMPP

6. **Preview the configuration changes** (root, Admin). This changes nothing.
   ```powershell
   npm run xampp:config -- -WhatIf
   ```
7. **Apply them** (root, Admin).
   ```powershell
   npm run xampp:config
   ```
   If XAMPP is not in `C:\xampp`, add `-- -XamppPath "D:\xampp"`. Each file is first copied to `<file>.cliniq-backup-<time>`. The command then checks the result with `httpd -t` and `php -m`, and puts the Apache files back if Apache rejects them. It sets:

   | File | Settings |
   |---|---|
   | `php\php.ini` | `date.timezone=Asia/Manila`; `extension=intl`, `sodium`, `zip`; under `[opcache]`: `opcache.enable=1`, `memory_consumption=128`, `interned_strings_buffer=16`, `max_accelerated_files=20000`, `validate_timestamps=1`, `revalidate_freq=60` |
   | `mysql\bin\my.ini` | Under `[mysqld]`: `bind-address="127.0.0.1"`, `innodb_buffer_pool_size=256M` |
   | `apache\conf\httpd.conf` | `Listen 127.0.0.1:80`; loads `mod_filter`, `mod_deflate`, `mod_headers`, `mod_rewrite`; includes `conf/extra/httpd-vhosts.conf` |
   | `apache\conf\extra\httpd-xampp.conf` | `LoadFile "C:/xampp/php/libsodium.dll"` before PHP loads. Without it, Apache's PHP cannot load `sodium`, and the Developer Console answers 404. |
   | `apache\conf\extra\httpd-vhosts.conf` | A `# BEGIN CLINIQ` … `# END CLINIQ` block that serves `<CLINIQ folder>\backend\public` at `http://localhost`, with compression and cache headers (ADR-082, ADR-097) |

8. **Run Apache and MySQL as Windows services.** Open the XAMPP Control Panel **as administrator**, tick **Svc** next to Apache and MySQL, then start both. They now start with the PC.
9. **Check the services** (any terminal). Both must show `Running`.
   ```powershell
   Get-Service Apache2.4, mysql
   ```
10. **Check PHP.** The list must include `intl`, `sodium`, `zip`, `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `bcmath` and `Zend OPcache`.
    ```powershell
    C:\xampp\php\php.exe -m
    ```
11. **Check that only this PC can connect.** It must show `127.0.0.1:80` and `127.0.0.1:3306`, never `0.0.0.0`.
    ```powershell
    netstat -an | findstr ":80 :3306"
    ```
12. **Block both ports from other computers** (Admin). `http://localhost` keeps working.
    ```powershell
    New-NetFirewallRule -DisplayName "CLINIQ block Apache" -Direction Inbound -Protocol TCP -LocalPort 80 -Action Block
    New-NetFirewallRule -DisplayName "CLINIQ block MariaDB" -Direction Inbound -Protocol TCP -LocalPort 3306 -Action Block
    ```

## C. Install CLINIQ

13. **Install the PHP packages** (backend).
    ```powershell
    composer install
    ```
14. **Create the settings file** (backend).
    ```powershell
    copy .env.example .env
    ```
15. **Edit `backend\.env`.** Set these lines and leave `DB_PASSWORD` as it is; step 17 fills it in. CLINIQ refuses to start if `APP_DEBUG` is on or `DB_USERNAME` is `root`.
    ```ini
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=http://localhost
    CORS_ALLOWED_ORIGINS=http://localhost
    SANCTUM_STATEFUL_DOMAINS=localhost
    SESSION_DOMAIN=
    SESSION_SECURE_COOKIE=false
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=cliniq
    DB_USERNAME=cliniq_app
    ```
    If XAMPP is not in `C:\xampp`, also set `CLINIQ_PHP_PATH` and `CLINIQ_MYSQL_PATH` to the full paths of `php.exe` and `mysql.exe`.
16. ⚠ **Create the encryption key** (backend). Answer `yes` when it warns that the environment is `production`. Never run it again once accounts exist: it breaks every authenticator and every session.
    ```powershell
    C:\xampp\php\php.exe artisan key:generate
    ```
17. **Create the database** (backend).
    ```powershell
    C:\xampp\php\php.exe artisan cliniq:db-setup
    ```
    It asks for the database name (Enter for `cliniq`) and the MariaDB `root` password (Enter if XAMPP still has none). It then:
    1. sets a new `root` password if there was none;
    2. creates the database and the accounts `cliniq_migrate` and `cliniq_app`;
    3. creates the tables as `cliniq_migrate`;
    4. gives `cliniq_app` `SELECT` and `INSERT` everywhere, and `UPDATE` and `DELETE` on every table except `audit_logs` and `migrations`;
    5. writes `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` into `.env`.

    You choose the `cliniq_migrate` password. Keep it with the handover documents: the Developer Console asks for it to apply updates. The `cliniq_app` password is generated, and nobody needs it. The command refuses a database that already has tables. If you use phpMyAdmin, put the new `root` password in `C:\xampp\phpMyAdmin\config.inc.php`.
18. **Install the frontend packages** (frontend).
    ```powershell
    npm install
    ```
19. **Build the screens** (root). The clinic app goes into `backend\public`. The Developer Console goes into `backend\storage\app\developer-ui`, outside the web root.
    ```powershell
    npm run prod
    ```
20. **Cache Laravel's configuration** (backend). From now on, run `optimize:clear` before editing `.env` and `optimize` after it.
    ```powershell
    C:\xampp\php\php.exe artisan optimize
    ```
21. **Open `http://localhost` in the browser.** The CLINIQ sign-in page must appear.

## D. Turn on automatic jobs

You can skip steps 22 and 23 and install the scheduler later from the Developer Console: after step 28, open Commands → **Install the Windows scheduler** (ADR-109). That works because Apache runs as a service (step 8). Steps 24 and 25 still apply.

22. **Preview the scheduler task** (root, Admin). It prints the account, `php.exe` and `artisan` paths, and changes nothing.
    ```powershell
    npm run scheduler:install -- -WhatIf
    ```
23. **Install it** (root, Admin). Add `-- -PhpPath "<path to php.exe>"` if XAMPP is elsewhere, or `-- -User <PC>\<name>` for another Windows account. You can also double-click `scripts\scheduler.bat` and choose 1.
    ```powershell
    npm run scheduler:install
    ```
24. **Check it after two minutes** (root, Admin). It must show "Installed, Ready", a last run of "OK", and no line marked **Check**.
    ```powershell
    npm run scheduler:status
    ```
25. **Check that it runs with nobody signed in.** Restart the PC and wait two minutes at the sign-in screen. Sign in and repeat step 24: the last run must be earlier than your sign-in.

## E. Set up the Developer Console and the first accounts

26. **Plug in the developer's NTFS USB.**
27. **Run the guided setup** (backend, Admin). Choose the developer's Windows account, the Apache account and the USB key folder, then type `PROVISION DEVELOPER`. It protects the server folders and creates the key on the USB. For the authenticator it shows a QR code to scan with an authenticator app, such as Google Authenticator or Microsoft Authenticator, and the setup key to type if scanning does not work. Then it prints the console address. It does not exit on a mistake: if no NTFS USB or running Apache is found it offers **Scan again**, an unusable folder offers **Choose another folder**, and a wrong authenticator code offers **Try another code** or **Show the QR code and setup key again**. **Cancel** is always one of the choices.
    ```powershell
    C:\xampp\php\php.exe artisan cliniq:dev-setup
    ```
28. **Sign in to the Developer Console** at `http://localhost/cliniq-dev`. Choose `developer-private.pk8` from the USB and enter the authenticator code.
29. **Create the first Admin (the Principal)** in the console. At their first sign-in they change the temporary password and enroll an authenticator.
30. **Set up the backup key** in the console, on its own USB drive. Write down the fingerprint.
31. **Run a backup, then check backup readiness** in the console. Give the backup key USB to the Principal.
32. **Create the privacy officer's account** in CLINIQ as the Principal. They sign in, change the temporary password and enroll an authenticator.
33. **Choose the activity readers** (backend, Admin). The school's administrator runs this, not the developer, because these two people review the developer's activity. Pick the Principal's and the privacy officer's accounts, then type `SET ACTIVITY READERS`.
    ```powershell
    C:\xampp\php\php.exe artisan cliniq:dev-readers
    ```

Installation is complete.

## Replace or recover

| Situation | Do this (where) |
|---|---|
| The developer USB key was lost, or the key is being rotated | `C:\xampp\php\php.exe artisan cliniq:dev-setup --replace` (backend, Admin), from the designated developer Windows account. Choose a **new** USB folder, type `PREPARE DEV KEY`, then `REPLACE DEV KEY` at enrollment. All developer sessions are signed out. |
| A reader left the school or their account changed | Repeat step 33. |
| ⚠ The Administrator lost their password, phone and recovery codes | `C:\xampp\php\php.exe artisan cliniq:reset-admin-password` (backend). It asks for the username and a temporary password. Record each use on paper with the Principal. |
| The CLINIQ folder or XAMPP was moved | Repeat step 7, then step 23. Restart Apache. |
| A change from step 7 must be undone for one file | `copy <file>.cliniq-backup-<time> <file>`, then restart Apache or MySQL. |
| CLINIQ leaves this PC | `npm run scheduler:remove` (root, Admin). It asks first and removes only the scheduler task. |

## Not on this sheet

- **Done in the Developer Console:** applying later migrations, restoring a backup, rotating the backup key, backing up now, syncing holidays and clearing caches. Matching terminal commands (`cliniq:create-admin`, `cliniq:backup-key-setup`, `cliniq:backup-restore` and others) are in [COMMANDS.md](COMMANDS.md) for when the console is unavailable.
- **Run for you by step 27:** `cliniq:dev-key-generate` and `cliniq:dev-key-install`. Run them yourself only if clinic IT asks for a manual setup.

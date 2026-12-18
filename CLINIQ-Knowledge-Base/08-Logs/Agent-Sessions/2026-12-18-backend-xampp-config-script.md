Date/Day/Time: Friday, December 18, 2026 — 13:00 PHT
Agent: Claude Code (Opus 5.5)
Task: Automate the XAMPP configuration and put INSTALL-COMMANDS.md in installation order
Status: Completed for the feature branch. Not yet run on the clinic PC.

Prompt/Request: Zean asked whether the php.ini, my.ini and similar settings were already included in the install sheet. They were not. Zean then said: "do it, they must be complete and detailed but concise". While the work was in progress they added: "Also organize the md file in proper order".

Files Modified:
- `scripts/xampp-config.ps1` (new)
- `package.json` (the `xampp:config` script)
- `INSTALL-COMMANDS.md` (rewritten in ten ordered steps)
- `COMMANDS.md` (All scripts row)
- `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md` (pointer to the script; the `mod_filter` fix)
- `CLINIQ-Knowledge-Base/08-Logs/Backend-Changelog.md`

Changes Made:
- `npm run xampp:config` copies each file to `<file>.cliniq-backup-<time>` before changing it. It applies the documented settings:
  - `php.ini`: the time zone, the intl, sodium and zip extensions, and OPcache.
  - `my.ini`: `bind-address` and `innodb_buffer_pool_size`, in `[mysqld]` only.
  - `httpd.conf`: `Listen 127.0.0.1:80`, the filter, deflate, headers and rewrite modules, and the vhosts include.
  - `httpd-vhosts.conf`: one marked CLINIQ block, built from the documented vhost plus the ADR-082 compression and cache headers. Its path comes from the script's location.
- It then checks the result with `httpd -t` and `php -m`. If Apache rejects the configuration, it restores the Apache files. Running it twice changes nothing, and `-WhatIf` changes nothing.
- INSTALL-COMMANDS.md now runs in order: prerequisites, XAMPP configuration and checks, Windows (time zone, firewall rules, sign-in, screen lock, disk encryption), backend and the exact `.env` lines, `cliniq:db-setup`, the frontend build, `optimize` with a browser check, the scheduler, `cliniq:dev-setup`, the Developer Console steps, and the activity readers. The recovery table and the "Not on this sheet" list stay at the end.
- The `.env` block puts `APP_ENV=production`, `APP_DEBUG=false` and `DB_USERNAME=cliniq_app` before `key:generate`. `ConfigurationCheck` refuses to boot with debug on, or with `root`, outside `local`. A simulated clinic `.env` showed that `cliniq:db-setup` boots with the `cliniq_app` placeholder before that account exists.
- Fixed Environment-Setup's ADR-082 snippet. `AddOutputFilterByType` needs `mod_filter`, which XAMPP ships commented out. Without it, `httpd -t` fails with "Invalid command 'AddOutputFilterByType'".

Reason: The installer should not have to edit four configuration files by hand. The sheet should read top to bottom as one installation.

Testing Performed:
- Ran the script against copies of this machine's real XAMPP files in the session scratchpad. A commented `; extension=zip` was planted in the copy to test that case.
  - The first run updated all four files; the second changed nothing.
  - The diffs showed only the intended lines.
  - Real `php.exe -c <copy> -m` loaded intl, sodium, zip and Zend OPcache, with `Asia/Manila` and `interned_strings_buffer=16`.
  - Real `httpd.exe -t` on the copied configuration printed `Syntax OK`, after the `mod_filter` fix.
- Two script bugs were found and fixed during testing:
  - The multiline patterns ending in `\s*$` swallowed the next line break; they now stop at `\r?$`.
  - `httpd -t` writes "Syntax OK" to stderr, which Windows PowerShell 5.1 treats as an error. Both checks now run through `cmd /c`.
- A `-WhatIf` run against the real `C:\xampp` changed nothing, and no backup files were created there.

Known Issues: XAMPP's `httpd-ssl.conf` still listens on 443 on all interfaces. The documented setup covers only 80 and 3306, so this needs a decision before it is closed or blocked. The script has not run on the clinic PC.

Next Steps: Follow INSTALL-COMMANDS.md on the clinic PC. Nothing was committed.

Date/Day/Time: Friday, December 18, 2026 — 16:24 PHT
Agent: Claude Code (Opus 5.5)
Task: Apply the `/cliniq-dev` Apache rule on this PC and make the Developer Console reachable under Apache
Status: Completed on `main`.

Prompt/Request: Zean asked for the local vhost edit and the Apache restart to be done for them: "do it yourself". Then: "then /komit".

Files Modified:
- In the repository: `scripts/xampp-config.ps1` (preload `libsodium.dll`), `INSTALL-COMMANDS.md` (step 7 table), `CLINIQ-Knowledge-Base/08-Logs/Backend-Changelog.md`.
- On this PC only, outside git, each backed up first to `<file>.cliniq-backup-<time>`:
  - `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, 8081 block: `^/(api|sanctum|cliniq-dev)`.
  - `backend\storage\load\vhost-8081.conf`: the same rule.
  - `C:\xampp\apache\conf\extra\httpd-xampp.conf`: `LoadFile "C:/xampp/php/libsodium.dll"`.

Changes Made:
- Apache was restarted through an elevated PowerShell, which Zean approved at the Windows prompt.
- The console still answered 404 afterwards. Apache's error log showed `PHP Warning: PHP Startup: Unable to load dynamic library 'sodium' ... The specified module could not be found`.
- The cause: `php_sodium.dll` depends on `libsodium.dll` in `C:\xampp\php`. The command line finds it next to `php.exe`; the Apache service does not. XAMPP already preloads `php8ts.dll`, `libpq.dll` and `libsqlite3.dll` with `LoadFile`. Adding the same line for `libsodium.dll` fixed it.
- `xampp:config` now adds that line before `LoadModule php_module`, unless a `libsodium.dll` `LoadFile` line is already there. It backs up the file first and restores it if `httpd -t` fails.

Reason: Without this, the clinic PC's Developer Console would answer 404 under Apache even after a correct setup.

Testing Performed:
- `httpd -t` printed `Syntax OK`.
- After the restart, `http://localhost:8081/cliniq-dev` returned 200 (text/html). `/cliniq-dev/ui/` without a session returned 401, and the clinic app returned 200.
- `xampp:config` ran on copies with the original `httpd-xampp.conf`. The first run added the line before `LoadModule php_module`; the second run changed nothing.

Known Issues: None new. The earlier `/cliniq-dev` and QR session lists the open checks.

Next Steps: Sign in at `http://localhost:8081/cliniq-dev` with the USB key.

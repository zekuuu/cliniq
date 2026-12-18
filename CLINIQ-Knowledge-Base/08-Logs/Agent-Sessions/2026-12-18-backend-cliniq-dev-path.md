Date/Day/Time: Friday, December 18, 2026 — 16:11 PHT
Agent: Claude Code (Opus 5.5)
Task: Shrink the enrollment QR, explain reader enrollment, diagnose the console 404, and give the console a CLINIQ-named address
Status: Completed on `main`, which Zean asked for earlier in the session. Not committed.

Prompt/Request: Zean asked, in order:
1. "the qr is very big"
2. How the Principal and the privacy officer enroll their authenticators.
3. A screenshot of Apache's "Not Found" page, with "also can you change the link like include cliniq name for specifics". When asked which form, Zean answered "more like others use".

Files Modified:
- `scripts/terminal-qr.mjs`: compact half-block QR with error correction L.
- `backend/app/DeveloperConsole/InstallDeveloperKeyCommand.php`: UTF-8 console before the QR is drawn.
- The developer routes, cookie, local-request and maintenance checks, the login page and the setup command: `/api/dev` became `/cliniq-dev`.
- `ApiExceptionRenderer`, `ForceJson`, `SecurityHeaders`: also cover `cliniq-dev` and `cliniq-dev/*`.
- Frontend `developerApi.ts`, `DeveloperConsole.tsx`, `DeveloperStatusPanels.tsx`, `vite.developer.config.ts`: base `/cliniq-dev/ui/`.
- `scripts/xampp-config.ps1` and the Environment-Setup vhost: the Apache rule sends `^/(api|sanctum|cliniq-dev)` to Laravel.
- Tests: the developer route names changed. `AccessAndRecordsTest` now uses an empty storage folder.
- Docs: Module-Overview, API-Contract, Environment-Setup, INSTALL-COMMANDS, Backend-Changelog.

Changes Made:
- **QR size:** the QR is about a quarter of its former area.
- **Readers' enrollment:** the answer is in the conversation. The Principal is forced onto "Set up your authenticator" at first sign-in, because the console creates that account with `requires_authenticator_setup`. The privacy officer uses the account menu's "Set up authenticator app".
- **The 404 had two causes:**
  - Port 80 on this PC is still XAMPP's `htdocs`, because `xampp:config` has not been run here. CLINIQ runs on 8081.
  - On 8081, Apache's PHP had `sodium` off while the command line's PHP had it on. `ready()` therefore failed, and the console hid itself with a 404. This was checked with a temporary probe file in `backend/public`, which was deleted immediately.
- **"Like others use":** Zean's answer was read as the convention of built-in tools named after the product, such as Laravel's `/telescope`, `/horizon` and `/pulse`. The whole developer area moved under `/cliniq-dev`, so the session cookie stays limited to the console's own path and never goes to the clinic app.
- **Test isolation:** the real enrollment on this PC wrote an identity into `backend/storage`. Two access tests read real storage and treated the console as configured; they now use an empty folder.

Reason: Zean asked for a smaller QR and a CLINIQ-named address. The test fix keeps the suite independent of whatever is enrolled on the developer's own machine.

Testing Performed:
- Pint and PHPStan passed.
- Full backend suite: 333 passed, 12 skipped, 2,395 assertions.
- Frontend developer-console tests: 3 passed. Typecheck passed.
- `npm run prod` rebuilt both bundles; the console's assets now load from `/cliniq-dev/ui/assets/`.
- The compact QR has not been scanned with a phone yet.

Known Issues:
- Two local configuration files outside the repository still send only `api` and `sanctum` to Laravel: the live 8081 vhost in `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, and the untracked `backend/storage/load/vhost-8081.conf`. Until each says `^/(api|sanctum|cliniq-dev)(/|$)`, `/cliniq-dev` on 8081 returns the clinic app instead.
- Apache must be restarted to load `sodium`.

Next Steps: Edit that one line, restart Apache, then open `http://localhost:8081/cliniq-dev`. Nothing was committed.

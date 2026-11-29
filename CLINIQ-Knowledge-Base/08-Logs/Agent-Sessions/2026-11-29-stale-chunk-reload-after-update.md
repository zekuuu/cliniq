Date/Day/Time: Sunday, November 29, 2026 — 00:11 PHT
Agent: Claude Code (Opus 5.5)
Task: Stop an open tab from crashing after an update ("Failed to fetch dynamically imported module")
Status: Completed (the vhost change needs an Apache restart by Zean)
Prompt/Request: Zean saw React Router's "Unexpected Application Error! Failed to fetch dynamically imported module: http://localhost:8081/assets/DashboardPage-DNRtfWqT.js" and asked about it. Asked which fix, Zean chose "Auto-reload once": reload once on the error, make a missing `/assets/*` file a 404, and send `index.html` with `Cache-Control: no-cache`.
Files Modified:
- `frontend/src/main.tsx`
- `backend/storage/load/vhost-8081.conf` (git-ignored copy of the 8081 vhost)
- `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (outside the repo)
Changes Made:
- Cause: the tab had loaded an older build. `npm run prod` deletes the old hashed chunks, so opening the Dashboard asked for a file that no longer existed. The 8081 vhost rewrote every missing file to `index.html`, so the browser got HTML with status 200 instead of JavaScript, and the route has no `errorElement`.
- `main.tsx` listens for Vite's `vite:preloadError` and reloads the page, at most once per 10 seconds (a `sessionStorage` time), so a file that is really missing shows the error instead of reloading forever. The session cookie survives the reload.
- The 8081 vhost answers 404 for a missing `assets/` file and sends `index.html` with `Cache-Control: no-cache`, as Environment-Setup.md (speed settings 3) already prescribes for the clinic vhost.
Reason: any tab left open while an update is installed would hit this on the first screen it had not loaded yet.
Testing Performed:
- `httpd -t`: Syntax OK. `tsc -b` and ESLint on `main.tsx`: clean. `npm run prod` built and copied; the listener is in the bundle.
- Playwright (Chromium) on 8081: the first Dashboard chunk request answered with HTML; the page reloaded once and showed the Dashboard, still signed in (2 chunk requests, 2 loads). With the Calendar chunk failing every time: one reload, then the error screen (no loop).
Known Issues: the 404 and `no-cache` rules apply after Apache is restarted from the XAMPP Control Panel.
Next Steps: Zean restarts Apache; review and commit are Zean's.

Follow-up, Sunday, November 29, 2026 — 08:08 PHT
Prompt/Request: Zean, on the note that the clinic vhost (port 80) was still `LATER`: "do it now".
Files Modified: `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md`
Changes Made: the clinic vhost block in "Serve `backend/public` from Apache" now carries the 8081 rules: `DirectoryIndex index.html index.php`, `AllowOverride None`, `/api` and `/sanctum` to `index.php`, real files as they are, a missing `assets/` file answered 404, every other address to `index.html`, and `index.html` sent with `Cache-Control: no-cache`. The `LATER` line ("how the built frontend is served in production") is replaced by a settled paragraph: `npm run prod` builds with `VITE_API_URL=/api` and copies the build into `backend/public`. The old block had `AllowOverride All`, so `backend/public/.htaccess` would have sent screen addresses such as `/students` to Laravel, which has no web routes, and a refresh would have shown a 404.
Reason: the `LATER` line pointed at ADR-057, but ADR-057 has no item about serving the frontend; it named the HTTPS and version checks only. The serving method was already in use (`scripts/prod.mjs`, the sign-out checklist item 4), so this records existing practice and no ADR was changed.
Testing Performed: the same rules pass `httpd -t` and the Playwright run above on the 8081 vhost. The port 80 block was not run here: this machine has no clinic vhost on port 80.

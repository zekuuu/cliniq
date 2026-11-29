Date/Day/Time: Monday, November 30, 2026 — 04:18 PHT
Agent: Claude Code (Opus 5.5)
Task: Fix "Unexpected Application Error! Failed to fetch dynamically imported module" after opening the browser and logging in (ADR-097)
Status: Completed in code and docs; the vhost line and the Apache restart are Zean's
Prompt/Request: A pasted prompt for Zean: at `http://localhost:8081` the app shows "Unexpected Application Error! Failed to fetch dynamically imported module: http://localhost:8081/assets/ReportsPage-Cf45xKrn.js". Zean: "I still encounter this issue after I open my browser then logs in." Step 1: confirm the cause and report. Step 2: build only the fixes Zean approves. Mid-run Zean asked: "try to close the browser then reopen." Answers: Brave was closed; on reopening, the old `localhost:8081` tab was already there, and the error appeared after logging in. Zean allowed a read-only search of Brave's cache. Zean chose (A) the friendly error page and (D) the docs note, the wording "CLINIQ was updated. Reload to continue.", and to paste the vhost change and restart Apache by hand.
Files Modified:
- `frontend/src/lib/staleBuild.ts` (new), `frontend/src/lib/staleBuild.test.ts` (new)
- `frontend/src/routes/RouteErrorPage.tsx` (new), `frontend/src/routes/RouteErrorPage.test.tsx` (new)
- `frontend/src/main.tsx`, `frontend/src/App.tsx`, `frontend/src/routes/AppRoutes.tsx`
- `CLINIQ-Knowledge-Base/06-Decisions/ADR-097-Recover-From-An-Out-Of-Date-Build.md` (new), `ADR-Index.md`, `Decisions-Summary.md`
- `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md`, `CLINIQ-Knowledge-Base/04-Development/tools/docs-facts.mjs` (Facts sheet Deployment text), `COMMANDS.md`
- `.claude/skills/cliniq-back-navigation-patterns/SKILL.md`, `CLINIQ-Knowledge-Base/04-Development/Skills-Setup.md`
- `backend/storage/load/vhost-8081.conf` (git-ignored copy of the 8081 vhost)
- Logs: this file, `Frontend-Changelog.md`, `Frontend-Issues-and-TODOs.md`
Changes Made:
- Findings. `curl -I`: `/`, `/index.html` and `/assets/index-DWMcAans.js` carried no `Cache-Control`. A missing `/assets/ReportsPage-Cf45xKrn.js` answered 200 `text/html` (the `index.html` body). No service worker or PWA plugin exists. The prompt said `origin/main` had no `vite:preloadError` handler; that was wrong, because `main.tsx` has had one since `06a7676e` (November 29, 08:27). The vhost (`C:\xampp\apache\conf\extra\httpd-vhosts.conf`, read only) already had the 404 rule and `no-cache`, written November 29, 00:10. Apache had been running since November 28, 18:52, so neither rule was active. Brave's cache held the entry file that asks for `ReportsPage-Cf45xKrn.js`, cached November 27, 17:40, with no `vite:preloadError` handler in it. So the restored tab ran a November 27 build. A browser that restores tabs at start-up reuses cached pages, and each SPA address is its own cache entry.
- Moved the reload-once listener into `lib/staleBuild.ts`; its behaviour is unchanged (once per 10 s, the session cookie survives).
- `page()` in `AppRoutes.tsx`: while that reload is on its way, the screen keeps its skeleton instead of throwing `Cannot read properties of undefined`.
- New `RouteErrorPage` as the router's `errorElement`. A missing screen file shows "CLINIQ was updated." / "Reload to continue."; any other crash shows "Something went wrong." / "Reload to try again.". The page has a primary **Reload** and a **Go to Dashboard** (a full page load). It shows no error text, address or file name, and has no Back (added as an exception to `cliniq-back-navigation-patterns`). No separate root error boundary: the only route's `errorElement` already wraps everything inside the router.
- Docs: both vhost blocks in Environment-Setup now send `index.html` with `no-store` and say to restart Apache after a vhost edit. COMMANDS.md has an "After every `npm run prod`" note. The Facts sheet's Deployment paragraph (in `docs-facts.mjs`) says a rebuild makes open tabs out of date.
Reason: a tab running a deleted build crashed on the developer page. `no-cache` does not stop a restored tab from reusing its cached page, and the vhost rules had never loaded.
Testing Performed:
- `npx vitest run` (from D:\): 1319 passed. New tests: one reload and never two within 10 s; chunk errors are recognised; the error page shows the right wording and no file name, URL or developer text; Reload calls `location.reload` once. `npm run lint`: 0 errors, 3 warnings (in other files). `tsc -b`: clean.
- Playwright (Chromium), 8081, `demo.nurse`: with the tab open on build `DWMcAans`, ran `npm run prod` (new build `DHrplb0U`) and opened Inventory without refreshing. The page reloaded once, landed on Inventory on the new build, still signed in, with no developer page. With the Reports chunk always answered by HTML: one reload, then "CLINIQ was updated.", no TypeError. Reload then opened Reports, still signed in. After closing and reopening the browser (Zean's request): still signed in, `index.html` revalidated (304), Reports opened. Artifacts in the session scratchpad, not the repo.
- Not run: `curl -I` after the header change (Apache not restarted yet). Exact Brave session-restore behaviour (inferred from Chromium's behaviour and the cache evidence; not reproduced in Brave).
Known Issues: until Apache is restarted, missing assets still answer 200 HTML and `index.html` has no `Cache-Control`. The app recovers either way.
Next Steps: Zean changes `Header set Cache-Control "no-cache"` to `"no-store"` in the 8081 vhost, restarts Apache, then runs `curl -I http://localhost:8081/reports` (expect `Cache-Control: no-store`) and `curl -I http://localhost:8081/assets/x.js` (expect 404). Review and commit are Zean's.

Follow-up, Monday, November 30, 2026 - 04:24 PHT
Prompt/Request: Zean changed the 8081 vhost to `no-store` and restarted Apache ("done").
Testing Performed: `curl -I` on 8081: `/`, `/index.html` and `/reports` answer 200 with `Cache-Control: no-store`; `/assets/x.js` and `/assets/ReportsPage-Cf45xKrn.js` answer 404; `/assets/index-DHrplb0U.js` answers 200 `text/javascript`; `/api/health` answers 200 JSON. The Known Issues item above is resolved.

# ADR-097: Recover from an out-of-date build in the browser

**Date:** Monday, November 30, 2026 — 04:16 PHT
**Status:** Accepted by Zean in the request: “I still encounter this issue after I open my browser then logs in.” Zean chose the friendly error page and the docs note, the wording “CLINIQ was updated. Reload to continue.”, and to paste the vhost change and restart Apache by hand.
**Amends:** the Sunday, November 29, 2026 — 00:11 PHT stale-chunk fix ([session](../08-Logs/Agent-Sessions/2026-11-29-stale-chunk-reload-after-update.md)), which had no decision record.

## Context

At `http://localhost:8081` React Router showed its developer page: “Unexpected Application Error! Failed to fetch dynamically imported module: …/assets/ReportsPage-Cf45xKrn.js”. Brave restored a CLINIQ tab at start-up. Its disk cache still held a build from Friday, November 27 (17:40), which had no reload handler, and that build asked for a screen file that `npm run prod` had since deleted. Apache answered the missing file with `index.html` (status 200, `text/html`). The vhost's 404 and `no-cache` rules had been written on November 29, 00:10, but Apache had been running since November 28, 18:52 and had never loaded them.

## Decision

1. **Reload once.** On Vite's `vite:preloadError`, the app reloads at most once per 10 seconds (`frontend/src/lib/staleBuild.ts`). The session cookie survives, so the person stays signed in. While that reload is on its way, the screen keeps its loading skeleton instead of throwing.
2. **A plain error page, never the developer page.** The router's only route has an `errorElement` (`frontend/src/routes/RouteErrorPage.tsx`). A missing screen file shows “CLINIQ was updated.” / “Reload to continue.”; any other crash shows “Something went wrong.” / “Reload to try again.”. It has a primary **Reload** and a **Go to Dashboard** that loads the page afresh. It shows no error text, address or file name, and has no Back, because Back would reopen the failed screen.
3. **`index.html` is never stored.** The vhost sends it with `Cache-Control: no-store`, not `no-cache`. A browser that restores tabs at start-up reuses a cached page even when it is marked `no-cache`, and each address (`/`, `/reports` and so on) is its own cache entry. A missing `/assets/` file stays a 404.
4. **Habit.** After every `npm run prod`, close old CLINIQ tabs or hard-refresh them. After editing the vhost, restart Apache.

## Not done

Keeping the previous build's screen files for one more build, and building into a temporary folder in `npm run prod`: the reload makes the first unnecessary. The second already holds, because a failed build stops `scripts/prod.mjs` before it deletes `assets/`.

## Consequences

`Environment-Setup.md` (both vhost blocks), `COMMANDS.md` and the Facts sheet carry the rule. The canonical documents describe no deployment caching, so none needs updating.

# Sign-outs, load errors and speed — Saturday, November 28, 2026 — 17:23 PHT

Measured on Zean's machine against `http://localhost:8081`: XAMPP Apache, PHP 8.5.12 ZTS through mod_php, OPcache on, no Xdebug. The build served there was made Friday, November 27, 2026 at 17:43 and calls `/api` on the same origin. The database was `cliniq_testing` with the small Simulation data (122 KB dump, 48 tables). For the four data sizes, see [November 25](../Load-Test-Nov25/NOTES.md); those numbers were not re-run (see "Not measured").

Session: [2026-11-28-backend-signouts-load-errors-env-race](../Agent-Sessions/2026-11-28-backend-signouts-load-errors-env-race.md)

## The defense day in the logs (Friday, November 27, 2026)

Apache `access.log`, 8081 origin. Only paths and status codes were read; query strings were removed before anything was printed.

| Hour | API requests | 401 | 429 | 500 |
|---|---:|---:|---:|---:|
| 09 | 184 | 2 | 0 | 9 |
| 10 | 144 | 3 | 0 | 4 |
| 11 | 278 | 7 | 0 | 11 |
| 12 | 705 | 9 | 0 | 25 |
| 13 | 455 | 12 | 0 | 6 |
| 14 | 203 | 1 | 0 | 2 |
| 15 | 284 | 7 | 0 | 9 |
| 16 | 47 | 0 | 0 | 0 |
| 17 | 204 | 4 | 0 | 3 |
| 18 | 331 | 8 | 0 | 12 |

The 81 errors with status 500 were spread over 20 different endpoints. The most frequent were `archive/students` (13), `settings/idle-signout` (7), `students/query` (6), `dashboard/summary` (5) and `session/keepalive` (4). `laravel-2026-11-27.log` holds 71 `ConfigurationCheck` refusals and 1 `MissingAppKeyException`, both logged as `production.ERROR` although `.env` says `local`. There were no 429 responses.

## Reproduction and fix (`/api/health`, no database)

| Run | 200 | 500 | 429 |
|---|---:|---:|---:|
| 40 sequential requests, before | 40 | 0 | 0 |
| 200 requests, 10 at a time, before | 87 | 58 | 55 (the per-IP limit, caused by the test itself) |
| 100 requests, 10 at a time, after `Env::disablePutenv()` | 100 | 0 | 0 |

Before the fix, 29% of parallel requests failed with 500.

## Browser (Playwright Chromium), signed in as the demo nurse

| Check | Fix switched off | Fix on |
|---|---|---|
| 20 quick reloads | `auth/me` answered 500 at reload 3. The app showed the sign-in page with no notice, then 429 on each later reload | 73 API answers, all 2xx; still signed in |
| 10 reloads after a fresh sign-in | — | 26 of 26 answers 2xx |

In-app navigation with the fix on (each screen, until the network was idle):

| Screen | Requests | Time to last answer |
|---|---:|---:|
| Calendar | 5 | 131 ms |
| Students | 4 | 156 ms |
| Staff | 5 | 136 ms |
| Visits | 3 | 145 ms |
| Incidents | 1 | 126 ms |
| Follow-ups | 1 | 107 ms |
| Inventory | 1 | 113 ms |
| Reports | 2 | 146 ms |
| Audit Log | 1 | 101 ms |
| Archive | 3 | 105 ms |
| Settings | 2 | 52 ms |

There were no duplicate requests and no error boxes. One `students/query` was cancelled by leaving the Students screen, which is expected and is not shown to the person. A full reload took 931 ms, including Playwright's 500 ms idle wait.

## Server cost per request

| Measure | Result |
|---|---|
| Static file through Apache | 13–16 ms |
| Laravel boot through Apache (`/api/health`, 25 runs) | median 82 ms, p90 102 ms |
| Same with `route:cache` and `event:cache` | median 79 ms, p90 87 ms (not worth the development friction) |
| Each list or dashboard GET in-process, Staff, small data | 12–40 ms; the Dashboard summary was the largest at 26 queries and 40 ms |

## Not measured

- The four data sizes were not re-run. Rebuilding the five-year school wipes `cliniq_testing`, which the running app still used. Re-run them once the app is on `cliniq_dev`. The November 25 table stands until then.

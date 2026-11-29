# Documentation sync — Saturday, November 28, 2026 — 19:14 PHT

Run at Zean's request ("do it here now, even with uncommitted just base it with the local not remote"). The code that the documents now describe is the local working tree of `feat/session-stability`: `main` `960db50c` (equal to `origin/main`) plus about 40 uncommitted files from the session-stability work and Zean's own `npm run prod` script. None of it is committed or merged yet. If those changes are dropped, the lines dated November 28 below are wrong again.

Since: the last `Main-Sync-Log.md` row (Thursday, November 26, 2026 — 23:23 PHT, `main` `bff7e2d6` to staging `60a9d17f`). Covered: 20 commits `60a9d17f..960db50c` plus the working tree. The Start-Here digest counts from the November 26 staging sync (`9400024d`, 36 commits), because that run wrote the last digest; ADR-096 lies between `9400024d` and `60a9d17f`. 25 remote branches; `origin/main` and `HEAD` are 0 commits apart. No database was touched; test numbers come from the newest session log.

## Drift table

| Path | What it said | What the code says (file, commit) | Action | Why |
|---|---|---|---|---|
| `README.md` "Last synced", "Last checked" | November 27, 07:22, `aae7dd72` | `960db50c` plus working tree | Updated | `docs:check` "Last checked" failed (6 files) |
| `README.md` Current state, backend line | 262 tests, 1,786 assertions; Larastan fails at `BackupService.php:171` | Pest 264, 1,819 assertions, Pint and Larastan pass (session log 2026-11-28); `30e6d7f2` fixed line 171 | Rewritten | stale count and fixed failure |
| `README_ORIGINAL.md` | 261 tests on November 26 | 264 on November 28 | Rewritten | stale (and already disagreed with the 262 elsewhere) |
| `CLINIQ-Knowledge-Base/README.md` | 262 tests | 264 | Rewritten | stale |
| `backend/README.md` | Pest 262; Larastan failure | Pest 264; Larastan passes; `Env::disablePutenv()` in `bootstrap/app.php` (working tree) | Rewritten; new paragraph on `.env` and Apache threads | stale; missing |
| `frontend/README.md` API section | "A production build (`npm run build`) ... needs no setting" | `scripts/prod.mjs` sets `VITE_API_URL=/api` because a development `.env` value would leak into the build; `vite.config.ts` code splitting (`e10862d4`); `bootstrapApiSession` retry and 429 wait (`auth.ts`, working tree) | Rewritten; start-up paragraph added | stale; missing |
| `frontend/src/hooks/README.md` | `useAsyncData` loading, error, refetch | also returns `error` (`useAsyncData.ts`, `usePagedList.ts`, working tree) | Sentence added | missing |
| `frontend/src/components/README.md` | nothing on ErrorState | `ui/ErrorState.tsx` names the cause from `error` (working tree) | Paragraph added | missing |
| `CLINIQ-Knowledge-Base/04-Development/API-Contract.md` 429 row | "Throttled" | `AppServiceProvider.php:26-34` (login 10/IP, recovery 5/username, api 120/user or IP), `routes/api.php:42` (keep-alive 60), `:83` (backup run 6); `Retry-After` header (Laravel throttle; `MiddlewareTest` "limits the API to 120 a minute") | Row filled in | missing detail the frontend now relies on |
| `Start-Here-For-SRS-And-Project-Plan.md` | digest ends at the November 26 sync; folder table without `scripts/` | ADR-096, list changes, session fixes; `scripts/` exists (untracked) | Digest added; `scripts/` row added | missing |
| `README.md` folder table | without `scripts/` | `scripts/prod.mjs` | Row added | new top-level folder |
| `Facts-Sheet.md` | at the November 26 staging sync (`9400024d`): ADRs 95, mock functions 141, frontend test files 157; committed at `960db50c`: 96, 142, 158, lines 73089/18180 | 96, 142, 160, lines 73357/18205 | `npm run docs:facts` | generated |
| `COMMANDS.md` | `npm run prod` row (Zean's edit), `cliniq_dev` lines (this session) | `package.json` `prod`; seeders accept `cliniq_dev` | Fine | already current |
| `Environment-Setup.md`, `backend/tools/load/README.md` | `cliniq_dev`, `.env` fix | same | Fine | updated earlier this session |
| `ADR-Index.md` | 96 rows, ADR-096 row with its "Changed" column | 96 ADRs | Kept as committed | `npm run docs:adrs` truncated ADR-096's Status at the quote mark and dropped its "Changed" cell, so the regenerated file was put back (tool bug, Needs your call) |
| `10-Project-Documents/` | — | no Plan or SRS sentence contradicted (searched for toasts, counts, throttling, error wording, Visit Log and Incident Log detail, session and idle rules) | "No changes" block in `WHAT-CHANGED.md` | baseline checksums of both PDFs match. **Correction Saturday, November 28, 2026 — 21:42 PHT:** this was a keyword search, not an audit; the full audit that followed made 77 edits ([Project-Docs-Audit-2026-11-28](../Project-Docs-Audit-2026-11-28/NOTES.md)) |
| `AGENTS.md` / `CLAUDE.md` | identical; no folder list | — | Not changed | AGENTS.md lists no folders, so `scripts/` has no place there |

## Sweep (claims checked against the code)

| Claim | File | Result | Proof |
|---|---|---|---|
| 139 routes | README.md, backend/README.md, KB README | fine | Facts sheet line 27 (`route:list` source note intact) |
| 47 tables, 54 migrations, 259 constraint cases | README.md | fine | Facts sheet lines 21, 24, 25 |
| 96 ADRs | KB README, Start-Here | fine | `06-Decisions/` (ADR-096 newest); `docs:adrs` counted 96 |
| 47 frontend routes | Start-Here digest | fine | Facts sheet line 15 |
| Larastan failure at `BackupService.php:171` | README.md, backend/README.md | stale, fixed | `30e6d7f2`; `composer check` passed in the 2026-11-28 session |
| Throttle values | API-Contract | fine (new text) | `AppServiceProvider.php:26-34`, `routes/api.php:42,83` |
| ADR-096 colours | Start-Here digest | fine | `Design-System.md:158` |
| Visit and Incident list behaviour | Start-Here digest | fine | `Frontend-Changelog.md` row of November 27, 07:19; `2d21fb78`, `7b827533` |
| Idle clock reset on browser activity | Start-Here digest, hooks README | fine | `960db50c`, `useIdleSignOut.ts` |
| "A production build needs no setting" | frontend/README.md | stale | `scripts/prod.mjs` sets `VITE_API_URL=/api` |
| `setup-step.md:283` "To use it in the app, set `DB_DATABASE=cliniq_testing` in `.env`" | setup-step.md | stale, not in the allowed paths | COMMANDS.md and Environment-Setup now say `cliniq_dev` — Needs your call |
| Every npm and composer script appears in `COMMANDS.md` | COMMANDS.md | not met: `format`, `format:check`, `lint`, `preview`, `test:watch`, `typecheck`, `composer lint`, `composer analyse` are not named | `COMMANDS.md` describes itself as the commands "worth remembering" (line 3), so this was left as it is — Needs your call |
| Frontend test count (1,310 tests) | not stated in the READMEs | unverifiable here | the last full run (session log 2026-11-28) had 32 timeouts on a loaded machine; not re-run (no tests in this command) |

## Checks

- `npm run docs:facts`: wrote the Facts sheet; routes source note intact.
- `npm run docs:check`: all pass (250 files, 41 Mermaid blocks, "Last checked" lines current, AGENTS = CLAUDE).
- `npm run docs:adrs`: 96 ADRs; the output was discarded (see the drift table).
- `npm run docs:trace`: 24 requirements, 0 missing links.
- `npm run docs:documents -- --check`: both combined files match their section files.
- `npm run docs:diagrams`: not run; no diagram source changed.
- No file outside the allowed paths was changed by this sync. The code files in `git status` are the session-stability work and Zean's `package.json` and `scripts/`.

## Needs your call

Resolved Saturday, November 28, 2026 — 19:35 PHT, at Zean's request ("fix those need my call. then also modify the command if needed and apply to all agents that have it"):

1. `setup-step.md` now creates `cliniq_dev` with the other databases and loads the demo school into it (step 15 A), with `set DB_DATABASE=` afterwards so a test run cannot empty it.
2. `docs-adr-index.mjs`: Status stops at a colon or quotation (ADR-096 now reads "Accepted by Zean in the request"); "Consequences" is read to the next heading instead of the first blank line, and "Changed" also names the five canonical documents written in words and ignores lowercase session-log file names. 72 rows gained their "Changed" documents; ADR-096 shows Frontend Context Brief, Frontend Design Reference again.
3. `COMMANDS.md` has an "All scripts" table: every script of the root and frontend `package.json` and of `backend/composer.json`, with what it runs and does.
4. `docs-facts.mjs --tests` now defaults Pest to `cliniq_check_pest` and has a 256 MB output buffer (Vitest's output overflowed the default and was recorded as "could not run"). The Facts sheet's test runs were recorded on the scratch database (see "Test runs" in the Facts sheet).
5. Still open: this sync describes uncommitted code. Commit and merge `feat/session-stability`.

The `/update-docs` command itself was updated in `~/.claude/skills/update-docs/SKILL.md`, copied to `~/.agents/skills/update-docs/SKILL.md` (Codex reads it through `~/.codex/skills/update-docs`, a link), and its body was copied into the synced copy under `~/.claude/skills/synced/…/update-docs/` (its own header kept). Changes: `setup-step.md` is an allowed path; a local-tree mode used only on request; the digest counts from the sync that wrote the previous digest; the Facts test-run line goes to Zean with one PowerShell command; `COMMANDS.md` must carry every script in "All scripts"; a degraded `ADR-Index.md` row means fixing the tool, not discarding the output.

## Reviewer

A separate read-only reviewer (fresh context, no database, no `.env`) checked every changed claim against the code and ADRs, and sampled the sweep.

| Finding | Action |
|---|---|
| Start-Here digest named 20 commits after `60a9d17f`, while its heading and "from" numbers belong to the `9400024d` sync, and ADR-096 lies before `60a9d17f` | Fixed: 36 commits after `9400024d`, naming the merge at `60a9d17f` |
| `frontend/README.md`: `npm run prod` sets only `VITE_API_URL`, not the mode | Fixed: clause added that the mode comes from `VITE_API_MODE` |
| NOTES Facts row quoted the wrong "before" values | Fixed above |
| Facts-sheet "Last recorded test run" is old | Listed under Needs your call (4) |

Confirmed with no issue: the 429 row (`AppServiceProvider.php`, `routes/api.php:42,83`, `ApiExceptionRenderer.php:60` passes `Retry-After` through), `Env::disablePutenv()` and its test, the start-up waits and wording, ErrorState's five causes and the 14 screens that pass `error=`, `npm run prod` and the four code-split groups, ADR-096 colours, both seeders on `cliniq_dev`, ADRs 96, test files 160, routes 139, tables 47, migrations 54, frontend routes 47, Pest 264 / 1,819 in the session log, `30e6d7f2` touching `BackupService.php`, and no Project Plan or SRS sentence contradicted (NFR-011, NFR-014, DR-056, FR-007, FR-008 still hold).

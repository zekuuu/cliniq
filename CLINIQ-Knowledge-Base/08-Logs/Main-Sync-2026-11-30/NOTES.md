# Main sync — Monday, November 30, 2026

Run by `/update-docs` (Claude Code), started Monday, November 30, 2026 — 18:26 PHT. Documentation only; nothing committed.

- **Range:** `960db50c` (the commit the November 28 sync described, then with uncommitted changes) to `main` `182bb23d`: 46 commits. All 27 remote branches are 0 commits ahead of `origin/main`.
- **New decisions in range:** ADR-097, ADR-098, ADR-099, ADR-100 (dated Monday, November 30, 2026; all four inside the range).
- **Code areas changed:** backup scheduler, catch-up, settings and GFS retention (`BackupSchedule`, `BackupRetention`, `SignOutBackup`, `BackupSettingsController`, one data migration, 2 routes); the out-of-date build page (`staleBuild.ts`, `RouteErrorPage.tsx`); `displayName` (`PersonName::short`, `formatShortName`); Student List LRN last-4 search; Undo refresh; inventory filter and Adjust Stock; sign-out progress dialog; list buttons; follow-up dropdown width; `scripts/prod.mjs` committed.

## Drift table (areas in `git diff --stat 960db50c..182bb23d`)

| Path | What it said | What the code says (file, commit) | Action | Why |
|---|---|---|---|---|
| `README.md` top, Last synced | local tree of `feat/session-stability` at `960db50c` | `main` `182bb23d` | rewritten | new sync |
| `README.md`, `Start-Here` `scripts/` row | "not yet committed" | `git ls-files scripts` lists `scripts/prod.mjs` (`416b7315`) | rewritten | committed |
| `README.md`, `README_ORIGINAL.md`, `backend/README.md` | 139 routes | 141 (`routes/api.php:65-66`, `675ed45b`; Facts sheet) | rewritten | ADR-099 routes |
| `Start-Here` folder table | 54 migrations | 55 (`2026_11_30_060000_backup_time_and_retention_settings.php`) | rewritten | data migration |
| `README.md` scheduled jobs, Backup and Settings rows | nightly backup; Settings Staff-edit only | `console.php` `cliniq:backup --if-due` every minute; `settings/backup` both roles | rewritten | ADR-098, ADR-099 |
| `backend/README.md` jobs, modules | `cliniq:backup` daily 18:00; latest 60 | `console.php`; `BackupRetention.php`; `SignOutBackup.php` | rewritten | ADR-098, ADR-099 |
| `COMMANDS.md` `cliniq:backup` | daily at 16:00 | `--if-due`, `--user`, `--role`; `backup_time` setting | rewritten | ADR-099 |
| `NFR-10`, `Backup-And-Recovery-Flow.md`, Activity 9 | latest 60 kept; sample records until connected | GFS (`BackupRetention.php`); API mode (ADR-080) | rewritten + diagrams redrawn | ADR-099 |
| `Functional-Requirements.md` FR-02, FR-10, FR-14, FR-18 | automatic archive; full name; backup without catch-up; Settings Staff only | ADR-047/051 notes; ADR-100; ADR-098/099 | rewritten; trace map (`docs-trace.mjs`) FR-14 adds `/api/settings/backup`, ADR-098, ADR-099 | ADRs |
| `Module-Overview.md`, `User-Roles-and-Permissions.md`, `Role-Permission-Matrix.md`, `Use-Case-Diagram.md`, `Screen-Flow-Map.md`, `Screen-Inventory.md` #9d, #32, #42, `Module-Linkage-Diagram.md` | full names; Settings read-only for Admin; old backup | ADR-098, ADR-099, ADR-100; `SettingsPage.tsx`, `AttentionChips.tsx`, `BackupStatusPage.tsx` | rewritten; Role-Permissions and Screen-Flow-Admin redrawn | ADRs |
| `API-Contract.md` schedule, Archive rows | "the next 16:00"; full name | `BackupSchedule` reads `backup_time`; `ArchiveController` returns `displayName` | rewritten | ADR-099, ADR-100 |
| `Environment-Setup.md`, `Development-Phases.md`, `Backend-Readiness-Checklist.md`, `Backend-Loop-Engineering.md`, `Audit-Coverage.md`, `Skills-Setup.md`, `Privacy-Policy.md`, `Test-Cases.md` | old counts, 18:00, latest 60, missing rows | Facts sheet; `console.php`; `BackupSettingsController.php`; commit `25c41494` | rewritten (dated notes where the text is history) | sweep |
| `Data-Dictionary.md` `backup_logs`; banner | status-file ingest; no ADR-099 note | `BackupService.php:118` inserts directly | rewritten | code |
| `Facts-Sheet.md` | LOC 74153 | 74151 | regenerated (`npm run docs:facts`) | tool |
| Canonical documents (4 files) | old backup, full names, ADR-089 to 096, import | ADR-089 to ADR-100 | dated pointer lines added, approved by Zean | step 4 |

## Sweep (every allowed file, not only the diff)

Done by three read-only sweepers over the root and code READMEs, KB 00 to 03, and KB 04, 05, 07, 09; their findings were checked against the code before any edit. Approximate claims checked (fine): root and code READMEs about 330 (about 275); KB 00 to 03 about 590 (about 545); KB 04 to 09 about 420 (about 380). Every stale claim was fixed except the items below.

Fixed beyond the diff (pre-existing staleness): `setup-step.md` (root `npm run dev` does not pull; backup path `<year>\<month>`), `URL-Parameters.md` (mock switches stay), `README_ORIGINAL.md` (badge, tree, backend on `main`, roadmap), `frontend/src/lib/README.md`, the `settings`, `account`, `user-management`, `staff-records`, `archive`, `student-records`, `backup` and `mock-db` feature READMEs, `backend/README.md` (259 constraint tests, "What the frontend does"), `Tech-Stack-Summary.md`, Diagrams README (47 tables), `ERD.md` (11 modules), `Design-System.md` (reference numbers), `Module-Linkage-Diagram.md` (import archives only checked students).

Not changed (history or unverifiable, listed for the reviewer):
- `Backend-Readiness-Checklist.md` checklist boxes: the pre-build plan of November 7; a note now says so.
- `Development-Phases.md` B9 plan text ("the one scheduled job", "source still open"): the phase description is the original plan and its Status line wins (the page says so).
- `Environment-Setup.md:256`: old text followed by its dated update.
- `Audit-Coverage.md`: no rows yet for the operational settings (ADR-091) or student and staff restore ("Restored from the archive", `StudentService.php:251`); added only the backup-settings row. Left as a follow-up.
- `Frontend-Loop-Engineering.md` checklist has no rows for screens 9a to 9f, 28a, 31a, 37, 42 and the Archive: progress-state file, not regenerated.
- `README.md` "Built" table says it was checked against the router on November 15; the router's 47 routes are unchanged in this range.
- `README.md` "Deployment: decided, not done": the build and Apache copy exist; whether the clinic PC is set up is not in the code.
- `README_ORIGINAL.md` F3 "demo-ready exit check is still open": no later line closes it.
- `screenshots/README.md` does not exist (listed in the allowed paths only).

## Numbers

From `npm run docs:facts` (php available; the routes source note `php artisan route:list` kept). Before = the Facts sheet at `4825a1a8` (the November 28 sync).

| Fact | Before | After | Commit |
|---|---|---|---|
| ADRs | 96 | 100 | `31db4f84`, `02ef975b`, `97484161` |
| API routes | 139 | 141 | `675ed45b` |
| Migrations | 54 (48 / 4 / 2) | 55 (48 create, 4 alter, 3 ship or change data) | `675ed45b`; tool fix in `docs-facts.mjs` |
| API contract | 135 headings / 137 endpoints | 136 / 139 | `4e68f101` |
| Mock API functions / constants / errors | 142 / 20 / 21 | 144 / 21 / 22 | `60ef225d`, `2e9a3ad8` |
| Frontend test files | 160 | 164 | range |
| Backend test files | 28 | 31 | range |
| Tables / columns | 47 / 453 | unchanged | data migration only |
| Frontend LOC | 74153 (Facts at `cf8dbad1`) | 74151 | `2e9a3ad8` and later |

## Diagrams

`npm run docs:diagrams` with Playwright's Chromium (`PUPPETEER_EXECUTABLE_PATH`, never Edge). Kept: `Activity-9-Backup`, `Backup-Recovery`, `Role-Permissions`, `Screen-Flow-Admin` (`.svg`, `.png`), each looked at. Every other redrawn figure was restored (source unchanged). `ERD-Overview` failed (Graphviz not installed); schema unchanged, so not needed.

## Checks

`docs:facts`; `docs:adrs` (100; the index diff only refreshes the ADR-097 to ADR-100 summaries; the Status cut at the colon is the tool's design); `docs:trace` (24 requirements, 0 missing); `docs:documents` and `docs:documents -- --check` (both combined files match; no `textcolor` in them); `docs:check` all pass; `AGENTS.md` equals `CLAUDE.md`; `COMMANDS.md` lists every root, frontend and composer script; `screenshots/INDEX.md` lists all 34 pictures; changed files all on the allowed list. No database touched.

## Project documents

Every section file audited in both directions by four read-only auditors (one per group of files), against the sources as they stand after this run's fixes. 20 edits: Project Plan 6, SRS 14, each marked in its section file and recorded in `WHAT-CHANGED.md`.

| File | Sources | Checked | Fine | Wrong (edited) | Missing (added) | Unverifiable | Reviewer sample |
|---|---|---|---|---|---|---|---|
| Project-Plan/01-cover.md | Overview, Team | 6 | 6 | 0 | 0 | 0 | no system facts beyond the title page; edits and markers checked in every file |
| Project-Plan/02-table-of-contents.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| Project-Plan/03-document-change-control.md | WHAT-CHANGED baseline | 2 | 2 | 0 | 0 | 0 | |
| Project-Plan/04-disclaimer.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| Project-Plan/05-abstract.md | Overview, Scope, ADR-079 | 7 | 7 | 0 | 0 | 0 | |
| Project-Plan/06-problem-domain.md | Overview, Scope, Module-Overview, Screen-Inventory, ADR-098, ADR-099 | 38 | 36 | 0 | 1 | 2 |4 sampled, 4 fine |
| Project-Plan/07-project-organization.md | Team, Development-Phases, Roles, Test-Strategy | 30 | 29 | 0 | 0 | 1 |3 sampled, 3 fine |
| Project-Plan/08-review-of-existing-alternatives.md | Related Systems Review, Module-Overview | 45 | 38 | 0 | 0 | 7 |3 sampled, 3 fine |
| Project-Plan/09-approach.md | Tech-Stack, Architecture, Test-Strategy, Facts, Environment-Setup | 40 | 38 | 0 | 0 | 2 |4 sampled, 4 fine |
| Project-Plan/10-system-design.md | Functional and Non-Functional Requirements, Module-Overview, Screen-Inventory, Facts, ADR-098 to ADR-100 | 95 | 87 | 3 | 2 | 4 | 8 sampled, 7 fine (FR-02 found, edited) |
| Project-Plan/11-project-timeline.md | Development-Phases, loop manuals | 12 | 11 | 0 | 0 | 1 |1 sampled, 1 fine |
| Project-Plan/12-budget-allocation.md | Overview, NFR-01, NFR-09 | 10 | 10 | 0 | 0 | 0 | |
| Project-Plan/13-references.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/01-course-template.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/02-wiegers-template.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/03-section-assignments.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/04-cliniq-draft-blank-template.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/05-cliniq-draft-outline.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | |
| SRS/06-cliniq-draft-1.0.md | historical draft; checked for system facts | 25 | 25 (as history) | 0 | 0 | 0 | |
| SRS/07-cover.md | her text only | 6 | 6 | 0 | 0 | 0 | |
| SRS/08-contents-and-revision-history.md | her text only | 35 | 35 | 0 | 0 | 0 | |
| SRS/09-introduction.md | Overview, Scope, Roles, Facts, README, ADR-098, ADR-099 | 75 | 72 | 1 | 2 | 2 |4 sampled, 4 fine |
| SRS/10-data-requirements.md | Data Dictionary, ERD, API Contract, ADR-098 to ADR-100, code | 150 | 141 | 4 | 2 | 5 |5 sampled, 4 fine (DR-083: Admin locations, Needs your call) |
| SRS/11-system-features.md | Functional Requirements, Module-Overview, Screen-Inventory, API Contract, ADR-098, ADR-099 | 135 | 126 | 3 | 2 | 4 |6 sampled, 4 fine (BR-004, FR-061: Admin locations, Needs your call) |
| SRS/12-system-model-and-diagrams.md | Architecture, Diagram index | 4 | 4 | 0 | 0 | 0 | |
| SRS/13-other-requirements.md | Test-Strategy, Facts | 5 | 5 | 0 | 0 | 0 | |

26 rows, one per section file (`ls Project-Plan SRS` minus the two combined files). Edits: Plan 06 (Scope, user management), 10 (FR-01, FR-02, FR-09, FR-11, NFR-05); SRS 09 (21.5 item 1, item 12, 21.8), 10 (DR-011, DR-049, Table 1 Settings, DR-079, DR-081, DR-084), 11 (FR-008, FR-058, FR-059, BR-004, BR-028).

Not edited on purpose: SRS DR-032 ("overdue 3 days after its date"): the code closes after more than 7 days (`FollowUpService.php:82`), but the source page (Module-Overview) words it the same way as the copy; fix the source first if wanted. Plan 09 Table 5 "Scheduling" cell: incomplete, not wrong.

### Needs your call (project documents)

- SRS 21.5 item 9 (Dashboard, p. 54): could name the "Next backup" chip and the scheduler and drive warnings (ADR-098). UI detail; not added.
- ADR-097 (the "CLINIQ was updated. Reload to continue." page) has no line in either document; the nearest is SRS NFR-014 or Plan 5.3.1.
- Plan 1.3 Objective 4 (p. 10): the November 28 run removed "a possible-cluster alert" from the administration's overview (clinician only, ADR-050). Confirm that intent.
- Plan 3.3 Table 4 (p. 18): SurgiCare "cloud" ✓ and the "integration with the school information system" row (Medical Tracker ✓, CLINIQ –) disagree with the Related Systems Review's master table; four rows repeat at the end of the table; "Saint Columban College in Pagadian City" names a city the Review does not.
- Plan 5.3 (p. 29): "Figures 5 to 32 show the Staff screens and Figures 33 to 38 the Admin" — Figure 5 is the architecture diagram, Settings is both roles, Figure 38 appears twice. Her numbering.
- Plan 5.1 network "School LAN and Wi-Fi (PLDT Fiber)": no source names the provider.
- Plan 6 row 12.1 "the demo-ready check is still open": no source closes it.
- SRS 12 and 13 hold headings only; SRS 08 revision history ends at 1.1. Her structure.
- SRS DR-055 "bcrypt, 12 rounds" and DR-013 "starting value is 3": not stated in any KB page (Laravel's default is 12 rounds).

## Needs your call (the rest of the sync)

- Facts sheet "Last recorded test run" is Saturday, November 28, 2026 at `960db50c`, older than the runs in the November 30 session logs (backend 272 passed, `2026-11-30-backup-settings-and-retention.md`). Run from `D:\` in PowerShell:
  `$env:DB_DATABASE="cliniq_check_pest"; npm run docs:facts -- --tests; Remove-Item Env:DB_DATABASE`
- `Diagrams/ERD-Overview` still drawn with 48 tables (open DOC item); needs Graphviz.
- `ADR-095` canonical pointer (open DOC item) was not in the approved list; still open.
- Backup locations for the Admin: the SRS (BR-004, DR-083, FR-061) and Plan FR-01 say both roles add, disable and enable locations; the screen shows the Admin a read-only list (`BackupLocationsPanel.tsx:54`, `canManage` is Staff only, and Module-Overview says the same), but `BackupController` adds and enables locations for either role. Decide which is meant; then the copies or the API follow.
- SRS lines 71 and 281 (`09-introduction.md`) keep an earlier run's list dash inside a green marker; `/clear-doc-markers` will leave a correct list, so they were not touched.

## Canonical documents (step 4)

Approved by Zean in this run: dated pointer lines added to the Frontend Context Brief (import, ADR-094, ADR-091 and ADR-098/099 under Settings, ADR-098/099 under Backup, ADR-093, and ADR-089, ADR-090, ADR-096, ADR-100 after the feedback updates), the Frontend Design Reference (ADR-090, ADR-089, ADR-096, ADR-093, ADR-100, ADR-094), Modules & Features (import, ADR-094, ADR-091 and ADR-092, ADR-098/099, ADR-093) and the canonical Project Plan (import twice, ADR-098/099, ADR-091 and ADR-092). Original text unchanged. Five DOC items resolved and archived (ADR-100, ADR-098, ADR-096, ADR-089, import); four keep only their groupmate-owned SRS and Plan parts (ADR-099, ADR-094, ADR-093, ADR-090 to ADR-092).

## Independent review

A separate read-only reviewer (a fresh agent that wrote none of the edits, no database) re-checked the diff against the code and ADRs: numbers 22 (21 fine), non-project-document claims 60 (55 fine), all 19 Plan and SRS edits then present (19 fine) plus the marker rules in every section file, 38 "fine" statements sampled across Plan 06 to 11 and SRS 09 to 11 (34 fine), 18 canonical pointer lines (17 fine), 72 changed paths (all allowed), and the 14 claims of the new Start-Here digest (14 fine). Findings and what was done:

1. `Screen-Inventory.md` #32: "both roles see the scheduler and drive warnings as chips" was wrong; the Admin's Dashboard shows no chips (`DashboardPage.tsx:79`, 228: `canNavigate` is Staff only; Zean, November 6, 2026). Fixed there, and the same pre-existing error in `Screen-Inventory.md` ("a Dashboard chip for both roles"), `Module-Overview.md` ("Stale-backup alert for both roles") and `Reference-Screens.md` ("the Admin does see the stale-backup chip").
2. `Module-Overview.md`: the backup file name is `cliniq-YYYY-MM-DD_at_HH-mm.zip` (`BackupService.php:97`). Fixed.
3. `Test-Cases.md`: a second "260 constraint test cases" left on the edited line. Fixed (259).
4. `docs-facts.mjs` classed the ADR-099 data migration as nothing ("48 + 4 + 2" made 54 of 55). Tool fixed: every migration that neither creates a table nor alters the schema ships or changes product data; regenerated: 48, 4, 3. The two pages that worked around it now quote the sheet.
5. SRS 21.8 (`09-introduction.md:337`, and the earlier run's 338): the list dash sat inside the green marker, so the section file showed it as text. Moved outside the marker on both lines; the changelog quote follows. (Lines 71 and 281 have the same earlier-run pattern and were left.)
6. Backup locations for the Admin: the copies (SRS BR-004, DR-083, FR-061; Plan FR-01 "full Backup Verification") say both roles add and disable locations; the screen gives the Admin a read-only list (`BackupLocationsPanel.tsx:54`), while the API has no role guard on adding or enabling. Not edited; under "Needs your call".
7. Plan FR-02 (counted fine) still said every student missing from the new list is archived; the KB's FR-02 changed this run. Edited with markers (now Plan 6 edits) and added to `WHAT-CHANGED.md`.
8. The ADR-092 pointer said the seed "refuses a populated" database; it skips one and refuses production or non-test databases (ADR-092; `SimulationSeeder.php:95-99`). Fixed in Modules & Features and the canonical Project Plan; the canonical Project Plan's pointers also moved out of its requirements bullet list to the list's end.
9. Links to this run's session log pointed to a file not yet written. Written (step 10).
10. `docs-adr-index.mjs` cut the ADR-097 and ADR-100 summaries inside a quotation ("CLINIQ was updated." and "First M."). Tool fixed: a sentence never ends inside quotation marks; regenerated, and only rows 97 to 100 change.
11. Blank lines removed across `Frontend-Issues-and-TODOs.md` by my first issue-log script. Already caught before the report: both log files were restored from `HEAD` and the change redone so that only the five resolved entries (and their own blank lines) leave the file.

After the fixes: `docs:facts`, `docs:adrs` (100), `docs:trace` (24, 0 missing), `docs:documents` and `--check`, `docs:check` all pass; 42 changelog marker spans all found in the section files; the combined files carry no `textcolor`.

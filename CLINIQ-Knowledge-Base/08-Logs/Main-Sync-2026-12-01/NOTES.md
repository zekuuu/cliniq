# Main sync — Tuesday, December 01, 2026

Documentation-only `/update-docs` run started Tuesday, December 01, 2026 — 15:09 PHT. Source: clean, fetched `main` at `057b099d`, 23 commits after the last main sync's `182bb23d`. No code, database, original Word/PDF, commit or push was changed.

## Remote branch heads ahead of origin/main

| Branch | Commits ahead |
|---|---:|
| origin/backend | 0 |
| origin/build/decisions-sheet-answers-oct29 | 0 |
| origin/build/student-birthdate | 0 |
| origin/docs/accuracy-pass | 0 |
| origin/docs/main-sync-2026-11-17 | 0 |
| origin/docs/sync-readmes | 0 |
| origin/feat/action-menu-visibility | 0 |
| origin/feat/action-menus | 0 |
| origin/feat/build-backend | 0 |
| origin/feat/connect-frontend | 0 |
| origin/feat/demo-video-issues | 0 |
| origin/feat/frontend-cleanup-nov1 | 0 |
| origin/feat/holiday-sync-settings | 0 |
| origin/feat/incident-event-timing | 0 |
| origin/feat/mina-rey-feedback-oct25 | 0 |
| origin/feat/phpstan-check | 0 |
| origin/feat/professor-consultation-oct16 | 0 |
| origin/feat/removals-qr-phone-instructor-oct21 | 0 |
| origin/feat/scheduler-install | 0 |
| origin/feat/session-stability | 0 |
| origin/feat/sign-out-feedback | 0 |
| origin/feat/split-vite-bundle | 0 |
| origin/feat/staff-patients | 0 |
| origin/feature/clinic-overview-dashboard | 0 |
| origin/feature/print-a4-documents | 0 |
| origin/fix/defense-readiness | 0 |
| origin/fix/issues-todos-sweep | 0 |
| origin/fix/open-fix-and-ui-decide | 0 |
| origin/fix/stale-build-recovery | 0 |
| origin/main | 0 |
| origin/staging | 0 |

## Drift table

| Area | What the docs said | What `main` says (evidence) | Action | Why |
|---|---|---|---|---|
| READMEs and Start Here status lines | Last checked on uncommitted `fix/defense-readiness` or `main` `182bb23d` | All three feature branches merged; `git log 182bb23d..057b099d` | Updated to `main` `057b099d` | Current source |
| Root and backend READMEs; Backend Readiness | 141 API routes | 143 in Facts Sheet, from `backend/routes/api.php:99-101`, commit `676a0573` | Updated | Two holiday sync routes |
| Functional Requirements FR-13 and trace | No manual holiday sync; seven `/api/calendar` entries | `backend/routes/api.php:99-101`, ADR-102; `frontend/src/features/settings/SettingsPage.tsx` | Updated FR-13 and trace map | Both roles can sync |
| Module Overview holiday paragraph | Bundled 2026 list, source still open and automatic update future work | `backend/app/Modules/Dashboard/Services/CalendarService.php`, `backend/routes/console.php`, ADR-102 | Updated | Existing code |
| Environment Setup and `COMMANDS.md` | Hand setup references and four scheduler npm scripts missing from All scripts | `package.json`, `scripts/scheduler.ps1`, ADR-103, commit `0cd44540` | Updated | Clinic setup is now command-driven |
| Facts Sheet | Source commit `d7cea8fc` | Working tree of `main` `057b099d`; `npm run docs:facts` | Regenerated, counts unchanged since the latest partial refresh | Source label |
| ADR Index and requirement trace | Older generation metadata | ADR-101 to ADR-103 and nine `/api/calendar` contract entries | Regenerated | Index and trace must match current sources |

## Project documents

All 26 section files were read against their mapped sources; the table below records the auditors' statement inventory. The large Data Dictionary, ERD and API Contract received targeted checks, so the counts do not certify a complete source-page read. Project Plan: 6 marked edits; SRS: 18. All 24 new WHAT-CHANGED quotes occur in their section files. The combined copies were rebuilt from those files.

| Section file | Sources | Checked | Fine | Wrong | Missing | Unverifiable | Reviewer sample |
|---|---|---:|---:|---:|---:|---:|---|
| Project-Plan/01-cover.md | Overview, Team | 6 | 6 | 0 | 0 | 0 | Title |
| Project-Plan/02-table-of-contents.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| Project-Plan/03-document-change-control.md | Change baseline | 2 | 2 | 0 | 0 | 0 | Revision |
| Project-Plan/04-disclaimer.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| Project-Plan/05-abstract.md | Overview, Scope | 7 | 7 | 0 | 0 | 0 | Workstation |
| Project-Plan/06-problem-domain.md | Overview, Scope, Modules | 38 | 36 | 0 | 0 | 2 | Local deployment |
| Project-Plan/07-project-organization.md | Team, Phases, Roles | 30 | 29 | 0 | 0 | 1 | Principal PDF |
| Project-Plan/08-review-of-existing-alternatives.md | Related Systems, Modules | 45 | 37 | 1 | 0 | 7 | Offline core |
| Project-Plan/09-approach.md | Stack, Architecture, Test Strategy, Setup | 40 | 35 | 2 | 1 | 2 | Laravel |
| Project-Plan/10-system-design.md | Requirements, Inventory, Facts, ADRs | 96 | 89 | 2 | 1 | 4 | 47 tables |
| Project-Plan/11-project-timeline.md | Phases, Loop manuals | 12 | 11 | 0 | 0 | 1 | Backend phase |
| Project-Plan/12-budget-allocation.md | Overview, NFR | 10 | 10 | 0 | 0 | 0 | Existing PC |
| Project-Plan/13-references.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| SRS/01-course-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/02-wiegers-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/03-section-assignments.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| SRS/04-cliniq-draft-blank-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/05-cliniq-draft-outline.md | Groupmate outline | 0 | 0 | 0 | 0 | 0 | None |
| SRS/06-cliniq-draft-1.0.md | Historical draft | 25 | 25 | 0 | 0 | 0 | Draft status |
| SRS/07-cover.md | Overview | 6 | 6 | 0 | 0 | 0 | School |
| SRS/08-contents-and-revision-history.md | Groupmate text | 35 | 35 | 0 | 0 | 0 | Headings |
| SRS/09-introduction.md | Overview, Scope, Roles, README | 75 | 67 | 6 | 1 | 2 | Clinic PC |
| SRS/10-data-requirements.md | Dictionary, ERD, API Contract, ADRs | 150 | 140 | 5 | 2 | 5 | LRN, GFS |
| SRS/11-system-features.md | FR, Modules, Inventory, READMEs | 135 | 130 | 1 | 3 | 4 | Undo, stock |
| SRS/12-system-model-and-diagrams.md | Architecture, Diagrams | 0 | 0 | 0 | 0 | 0 | Headings only |
| SRS/13-other-requirements.md | Test Strategy, Facts | 0 | 0 | 0 | 0 | 0 | Headings only |

This table has exactly 13 Project Plan and 13 SRS rows, excluding the generated combined copies. No image-only diagram changed. Markers remain in Project Plan sections 08, 09, 10 and SRS sections 09, 10, 11 for later clear-doc-markers review.

## Code-side and independent review

The read-only section auditors found the holiday schedule and warning drift, missing manual sync, backup-location permission error, concurrent-run wording, removed contact verification, unconditional sign-out backup summary, and follow-up reason and day-boundary errors; all were fixed. The source-side auditor found old status-file-ingest text in the Data Dictionary, ERD and API Contract, and an old route count in the README; these were fixed. The two broader sweep agents hit a usage limit before finishing. I then reviewed from backend/routes/api.php, backend/routes/console.php, FollowUpService.php, the frontend router and package scripts back to their documentation. This is a targeted second pass, not an independent certification of every factual claim in all allowed Markdown.

Zean confirmed that the Project Plan comparison's “Automated alerts and notifications” means outbound messages; its CLINIQ cell stays. Zean chose “MariaDB 10.4 or later” over an unverified 10.11 claim and approved the two dated ADR-101/102 canonical pointers.

## Numbers, diagrams and checks

From the Facts Sheet at 182bb23d to this working tree: ADRs 100 → 103; API routes 141 → 143; contract headings/endpoints 136/139 → 138/141; mock API functions 144 → 146; frontend test files 164 → 165; backend test files 31 → 32. Tables 47, columns 453 and migrations 55 did not change. The last full recorded test run is November 28; no database command was run.

Playwright Chromium rendered all Mermaid exports; ERD-Overview required unavailable Graphviz. No diagram source or schema changed in this run, so the redrawn exports were restored. No diagram appears in the diff.

Documentation checks: docs:facts, docs:adrs (103 ADRs, timestamp-only index diff), docs:trace (24 requirements, 0 missing), docs:documents and its check, docs:check, and git diff --check passed before the final log update. The final check results are recorded below.

Final checks: `docs:check` passed (257 files, 41 Mermaid blocks parsed), `docs:documents -- --check` passed for both combined copies, and `git diff --check` passed. The final `git diff --name-only` contains only allowed documentation and documentation-tool paths; the two new log files are also under the allowed Knowledge Base path. Git printed line-ending conversion warnings but no whitespace errors.

## Needs your call

- The Facts Sheet's last full test run is November 28, while newer focused runs appear in the changelogs. To refresh database-derived test numbers, Zean runs these from `D:\` in PowerShell, on the disposable database only:

  `$env:DB_DATABASE="cliniq_check_pest"; npm run docs:facts -- --tests; Remove-Item Env:DB_DATABASE`


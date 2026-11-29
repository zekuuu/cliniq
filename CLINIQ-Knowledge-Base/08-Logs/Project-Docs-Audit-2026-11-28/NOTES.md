# Project documents audit — Saturday, November 28, 2026 — 21:50 PHT

First run of `/update-project-docs`. Every section file of the Markdown copies of the Project Plan and SRS was read in full and checked in both directions against its sources in the [source map](../../10-Project-Documents/README.md#source-map), as they stand on `feat/session-stability` (`main` `960db50c` plus uncommitted changes). Six read-only agents each audited one slice; their proposed edits were checked and applied by the main session. Session: [2026-11-28-project-docs-audit-full](../Agent-Sessions/2026-11-28-project-docs-audit-full.md).

Zean's answers during the run: the student import follows the code, not ADR-047 and ADR-051; the ADR-088 contact-verification edits are applied with markers for the groupmate's review; every missing fact is added in green; for the holiday warning and the backup zip the SRS follows the code and the gaps are logged.

## Coverage table

26 section files (all files in `Project-Plan/` and `SRS/` except `00-Combined-*`; listed and counted on Saturday, November 28, 2026). "Statements" are statements of system fact found in the copy (fine + wrong + unverifiable); "Missing" counts facts from the sources that the copy lacked; counts with "~" are the agents' estimates for long files.

| File | Sources | Statements | Fine | Wrong | Missing | Unverifiable | Edits applied | Reviewer sample |
|---|---|---:|---:|---:|---:|---:|---:|---|
| Project-Plan/01-cover.md | Overview | 2 | 2 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/02-table-of-contents.md | her text only; checked for system facts | 0 | 0 | 0 | 0 | 0 | 0 | — |
| Project-Plan/03-document-change-control.md | WHAT-CHANGED baseline | 1 | 1 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/04-disclaimer.md | her text only | 1 | 1 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/05-abstract.md | Overview, Scope | 6 | 6 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/06-problem-domain.md | Overview, Scope, Module-Overview, ADR-088, ADR-091, SettingsPage.tsx, DashboardPage.tsx | 46 | 44 | 2 | 2 | 0 | 3 | see the Reviewer section |
| Project-Plan/07-project-organization.md | Team-and-Roles, Development-Phases, Module-Overview, Facts sheet | 31 | 30 | 1 | 1 | 0 | 2 (1 diagram) | see the Reviewer section |
| Project-Plan/08-review-of-existing-alternatives.md | Related Systems Review, Module-Overview | 34 | 30 | 1 | 0 | 1 | 1 | see the Reviewer section |
| Project-Plan/09-approach.md | Tech-Stack, System-Architecture, Test-Strategy, Diagram index, setup-step.md, ADR-082, mode.ts | 36 | 34 | 1 | 2 | 1 | 3 | see the Reviewer section |
| Project-Plan/10-system-design.md | Functional- and Non-Functional-Requirements, Module-Overview, Screen-Inventory, System-Architecture, Tech-Stack, Development-Phases, Facts sheet, ADR index, Deployment-Diagram, Environment-Setup, code | ~115 | ~97 | 7 | 9 | 4 | 17 (1 diagram; FR-10 has two changes in one entry) | 12 checked: FR-10 and NFR-05 needed fixes (applied), the rest fine |
| Project-Plan/11-project-timeline.md | Development-Phases, Frontend-Loop-Engineering, Facts sheet, ADR-080, ADR-081 (system facts only, not her schedule) | 6 | 6 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/12-budget-allocation.md | Overview, Facts sheet (her text only) | 12 | 12 | 0 | 0 | 0 | 0 | see the Reviewer section |
| Project-Plan/13-references.md | Tech-Stack | 2 | 2 | 0 | 0 | 0 | 0 | see the Reviewer section |
| SRS/01-course-template.md | her text only (course template) | 0 | 0 | 0 | 0 | 0 | 0 | — |
| SRS/02-wiegers-template.md | her text only (Wiegers template) | 0 | 0 | 0 | 0 | 0 | 0 | — |
| SRS/03-section-assignments.md | her text only (assignments) | 0 | 0 | 0 | 0 | 0 | 0 | — |
| SRS/04-cliniq-draft-blank-template.md | her text only | 2 | 2 | 0 | 0 | 0 | 0 | see the Reviewer section |
| SRS/05-cliniq-draft-outline.md | her text only | 2 | 2 | 0 | 0 | 0 | 0 | see the Reviewer section |
| SRS/06-cliniq-draft-1.0.md | historical draft (Facts sheet, ADR index, Data-Dictionary, Module-Overview, Functional-Requirements, Tech-Stack, AuthService.php) | ~215 | ~150 | ~60 (historical; not edited) | — | ~5 | 0 | see the Reviewer section |
| SRS/07-cover.md | Overview, Facts sheet | 2 | 2 | 0 | 0 | 0 | 0 | see the Reviewer section |
| SRS/08-contents-and-revision-history.md | headings of files 09–13 | 27 | 27 | 0 | 0 | 0 | 0 | see the Reviewer section |
| SRS/09-introduction.md | Overview, Scope, User-Roles-and-Permissions, README, Tech-Stack, System-Architecture, Module-Overview, Facts sheet, ADR-007/029/038/073/078/079/088, console.php | 173 | 152 | 9 | 8 | 4 | 16 (1 diagram) | 10 checked: fine (lines 87 and 104 discussed below) |
| SRS/10-data-requirements.md | Data-Dictionary, ERD, Reference-Schema, Data-Retention-Policy, API-Contract, User-Roles-and-Permissions, Facts sheet, ADR index, code | 128 | 103 | 8 | 10 | 5 | 22 | 14 checked: fine; DR-050 and DR-091 wording corrected after review |
| SRS/11-system-features.md | Functional- and Non-Functional-Requirements, Module-Overview, Screen-Inventory, Facts sheet, ADR index, System-Architecture, Test-Strategy, Design-System, Environment-Setup, Reference-Schema, code | 125 | 114 | 6 | 5 | 0 | 13 | 14 checked: FR-053 needed a fix (applied), the rest fine |
| SRS/12-system-model-and-diagrams.md | Diagram index (three empty headings, as in her original) | 0 | 0 | 0 | 0 | 0 | 0 | — |
| SRS/13-other-requirements.md | — (four empty headings, as in her original) | 0 | 0 | 0 | 0 | 0 | 0 | — |

Total: about 966 system statements checked; 77 changelog entries (Project Plan 26, SRS 51), 3 of them diagrams. Every edit is listed with its evidence in [WHAT-CHANGED.md](../../10-Project-Documents/WHAT-CHANGED.md).

## Sources fixed upstream

- `00-Project-Core/Scope.md`: "contact validation" → emergency contacts (ADR-088).
- `01-Requirements/Features/Module-Overview.md`: the Staff "no idle timeout" lines → ADR-078; "no self-service recovery" → ADR-073 and `cliniq:reset-admin-password`; contact verification lines marked removed (ADR-088); the import archive rule → the built behaviour Zean chose.
- `03-Design/Screen-Inventory.md` 9d: the import archive rule → the built behaviour.
- ADR-047 and ADR-051: dated notes at the top (the import archives only checked students and restores none).
- `03-Design/Screen-Inventory.md` 18c: corrected after review. Cancelled needs a reason and Missed's is optional; Due for three days, then Overdue; closed more than seven days after the date (`FollowUpService.php`). An earlier line in these notes wrongly called it correct.
- `Module-Overview.md`: the leftover "Flag for re-verification" line under Parent/Guardian Notification is struck (ADR-088).
- Left as it is: the Diagram index's "48 tables" describes the ERD overview image as drawn (logged to redraw).

## Tool fixes during the run

- `docs-markers.mjs`: a list item whose whole text was removed no longer leaves an empty bullet in the combined copy.
- Marker placement: GitHub renders a marker only when it does not follow a letter or digit directly. 38 markers (35 from this run, 3 from earlier runs) were moved to the start of the word before them, with the clean text unchanged (checked). All 199 markers now render; `gh api markdown` returned `math-renderer` for the FR-008 row.
- `npm run docs:documents -- --diagrams` needs a browser: run with `PUPPETEER_EXECUTABLE_PATH` set to Playwright's Chromium. Three figures were redrawn and looked at: Plan Figure 1 and Figure 5, SRS Figure 1.

## Unverifiable

- Plan 08: "E-Konsulta … for Saint Columban College in Pagadian City" (the Review names the college, not the city).
- Plan 09 and 10: "100 GB storage" in the planned minimum; the flash drive's installer and handover copy; "Still to be collected: grade levels, complaint types…" (only the registrar format and privacy agreement are tracked); "archiving by school year with a retention rule" (the 5-year deletion is not built).
- SRS 09: the ICT Head's hardware note; "Collaboration tooling: Trello"; "security patching" among the IT provider's duties. (Settled by the reviewer and now fine: "no backup system and no standardized data entry", Problem-Statement.md; the IT provider's other duties, Team-and-Roles.md.)
- SRS 10: DR-055 bcrypt 12 rounds (Laravel default; `.env` not read); DR-077 audit-only grant (a production plan); DR-088 "about 30 minutes"; DR-087 and DR-089 (procedures outside the system).
- SRS 11: NFR-001 "no perceptible lag" on the clinic PC (not measured there); NFR-013 "one training session" (none held).

## Needs your call

- Project Plan 10, NFR-04 and the "Room security" row: ADR-079 also requires one Staff account per covering person, never shared. Add it if she agrees.
- Project Plan 10, FR-03: Staff also end the school year by hand; the default year runs June 15 to April 14 (ADR-072, ADR-075). Add if she wants.
- Project Plan 11: "statuses are as of November 15, 2026" while 14.1 says the backend is connected (done November 17); the date is hers.
- Project Plan 08, Table 4: the CLINIQ "Integration with the school information system" cell is "–" while the Review marks it ✓ (a yearly CSV import); SurgiCare "Cloud-based" ✓ and Medical Tracker "Integration" ✓ differ from the Review, but she cites other sources.
- SRS 09, 21.6, and Project Plan 10, Table 8: the clinic workstation is recorded as Windows 11, Intel i3, 4 GB RAM (Overview); her text says the ICT Head could not recall it.
- Project Plan 08, Table 4: four rows (login, role-based access, dashboard, EMR) appear twice, at the start and the end; they were already doubled in her text.
- SRS 09, lines 87 and 104: checking unreachable contact numbers with the Registrar's Office in person is kept as a human step outside the system (ADR-088 removed only the system's verification state). Remove it if she prefers.
- The API does not check the emergency contact number format (only the forms and the staff import do); DR-091 says so, and the gap is logged in Backend-Issues (DECIDE).
- SRS 09, 21.8: "Ms. Jenne Baas"; the client contact is recorded as "Ms. Jennesse Baas" (Overview).
- SRS 11, (TBD) checklist content: Module-Overview says only the Head Nurse edits it, but there is no edit screen or route.
- SRS 12: the three empty diagram headings can take the Use-Case, ERD and activity diagrams from the Diagram index; whether to insert them is hers.
- SRS 06 (Draft 1.0, historical): about 60 statements a reader could take for the current system now contradict it (QR and Student Number, the PE/Sports role, intranet access, mobile lookup, Admin access, idle and lockout times, module count, dashboard export, contact verification, required fields, Stage 1 vitals, dispositions, call outcomes, single expiry, stock warning, backup retention, format and location, MySQL and Playwright). Decide whether to label the file as superseded.
- Logged for decision: the holiday warning and the backup zip contents differ from ADR-020 and ADR-052 (Backend-Issues, DECIDE); the ERD overview image still shows 48 tables, and the canonical documents still describe the automatic import archive (Frontend-Issues, DOC).

## Reviewer

A separate read-only agent re-checked every edit against its evidence, read 30 edited sentences in the combined copies (no glued, doubled or missing words, no leftover markers, no empty bullets), sampled the statements marked fine, re-checked the unverifiable items and the upstream fixes. It confirmed the edits apart from the items below. It did not reach one in five "fine" statements in SRS 07/08 and Plan 11–13, and checked about one in eight to one in ten in the largest files.

| Finding | Action |
|---|---|
| SRS 11 FR-023 still said the import archives every missing student | Fixed (only checked students, reason "Not on the new list") |
| SRS 10 DR-050: the warning is for the current year, or a failed load, not "the year shown" | Fixed in DR-050 and in Backend-Issues |
| Plan 10 FR-10 still said the monthly sync "warns when it is stale" | Fixed to match DR-050 and the code |
| Screen-Inventory 18c said Missed needs a reason; these notes had called it correct | Fixed upstream; notes corrected |
| Module-Overview still had "Flag for re-verification" (ADR-088) | Struck with a note |
| SRS 10 DR-091: only the forms and the staff import refuse other numbers | Reworded; API gap logged (DECIDE) |
| Plan 10 Table 9 listed grade levels as still to be collected | Removed (product defaults, DR-091) |
| SRS 09 21.5 "each module" after "twelve functional areas" | Fixed to "each area" |
| SRS 11 FR-053: the holiday warning shows to both roles | Fixed |
| Plan 10 NFR-05 "60 daily backups": the rotation counts every backup | Fixed to "60 backups" |
| SRS 09 lines 87 and 104 still mention verifying contacts with the Registrar | Kept (a human step outside the system); listed under Needs your call |
| Plan Table 8 shares the ICT Head conflict; Plan Table 4 repeats four rows | Added to Needs your call |
| Two unverifiable SRS 09 items are settled by Problem-Statement.md and Team-and-Roles.md | Moved to fine |

After the fixes: `docs:documents -- --check` passes, both combined copies carry no markers, all 213 markers in the section files render on GitHub, and no red marker eats a space.

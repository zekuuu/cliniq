# Project documents audit (delta check), Monday, November 30, 2026 — 20:41 PHT

`main` `8439fbcc`. Run alone after the full audit of 19:06 PHT (step 8 of the `/update-docs` run; coverage table of all 26 section files in [Main-Sync-2026-11-30/NOTES.md](../Main-Sync-2026-11-30/NOTES.md)).

## Scope (Zean's choice)

Commits since that audit: six documentation commits (`5da01997..8439fbcc`); no code change in `backend/` or `frontend/`. Zean chose a delta check over a full re-audit: re-check only the sections fed by the four source pages the independent reviewer corrected after the 19:06 audit.

| Source fixed after 19:06 | Fact | Section files that state it | Result |
|---|---|---|---|
| `03-Design/Screen-Inventory.md` #32, #9a | Dashboard backup and drive chips are Staff only; the Admin's Dashboard has no chips (Zean, November 6, 2026; `DashboardPage.tsx`, `canNavigate`) | None. Plan 10 FR-10 (Dashboard and calendar) already says the cluster alert is Staff only; SRS DR-084 (`10-data-requirements.md:334`) and the backup-failure FR (`11-system-features.md:163`) name the warnings without a role; SRS FR-048 and Table 1 Dashboard row say the Admin sees no clinician action groups | Fine |
| `01-Requirements/Features/Module-Overview.md` | Stale-backup alert on the Staff Dashboard only; backup file `cliniq-YYYY-MM-DD_at_HH-mm.zip` | No section file names the chip or the file name | Fine (nothing to project) |
| `03-Design/Reference-Screens.md` | The Admin sees no chips and opens Backup from the sidebar | None | Fine |
| `05-Testing/Test-Cases.md` | 259 database constraint tests | Plan 07 Table (Testing row), Plan 09 (steps, deliverables), Plan 10 NFR-08 and SRS DR-002 mention constraint tests without a count | Fine |

Search used: `chip`, `stale`, `.zip`, `_at_`, `constraint`, `48 hours`, `dashboard` with `admin|both|warn|backup|alert`, across every section file except `00-Combined-*`.

Edits: Project Plan 0, SRS 0. No diagram changed. The coverage table of 19:06 stands for every other statement.

## Needs your call

Unchanged from the 19:06 audit (see [Main-Sync-2026-11-30/NOTES.md](../Main-Sync-2026-11-30/NOTES.md)), in particular: whether the Admin may add and enable backup locations (SRS BR-004, DR-083, FR-061 and Plan FR-01 say both roles; the screen is read-only for the Admin; the API has no role guard).

## Independent review

Not run: no edit was made, and the 19:06 audit had its own independent review.

## Follow-up: open items settled (Monday, November 30, 2026 — 21:03 PHT)

Zean answered the open items ([session](../Agent-Sessions/2026-11-30-open-items-backup-locations-adr-095-erd.md)):

- **Backup locations are Staff only.** Evidence: ADR-052 item 1 and its new dated note; `Role-Permission-Matrix.md` (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only). Edits, marked red/green: Project Plan FR-01 (`10-system-design.md`); SRS DR-083 (`10-data-requirements.md`), FR-061, BR-002 and BR-004 (`11-system-features.md`). Project Plan 1 edit, SRS 4 edits; listed in `WHAT-CHANGED.md`. The API still accepts the Admin: backend FIX logged.
- **SRS additions** (Dashboard backup chips in 21.5 item 9; the ADR-097 reload page): not added, by my judgment as Zean asked. DR-084 and the backup FR already require the warnings and the next-backup time; where they show is UI detail, and the reload page is below the SRS's level.
- **ERD overview** redrawn with Graphviz (47 tables); not part of the copies.

Coverage: the 19:06 table stands; the five edited rows were re-read in full against the sources above. Checks: `docs:documents` and `--check` PASS; `docs:check`; the new changelog marker spans are found in the section files.

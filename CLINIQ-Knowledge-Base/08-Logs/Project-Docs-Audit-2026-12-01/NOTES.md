# Project documents audit — Tuesday, December 01, 2026 — 19:51 PHT

Source: the working tree of `main` at `057b099d`, including the uncommitted `/update-docs` edits from earlier today. This standalone `/update-project-docs` pass reread all 26 section files. It found four additional Project Plan errors (Figure 1 and three in section 10) and one missing SRS validation rule in DR-044. The existing 24 marked edits remain in the working copy. See [WHAT-CHANGED](../../10-Project-Documents/WHAT-CHANGED.md) for this pass's five new edits and the earlier run's 24.

## Coverage

The table has exactly one row for each of the 13 Project Plan and 13 SRS section files, excluding the two generated combined copies. Counts are the prior December 1 statement inventory, reclassified for the confirmed errors and with historical or groupmate-only material excluded from **current-system** statement counts. Plan 03's revision record and SRS 06's historical draft were read but have no current-system claim to sample; Plan 11 has two independently supported current development-status claims, while its other WBS dates, owners and statuses are groupmate records. **The prior Unverifiable counts were aggregate samples without item-level records; they cannot be retroactively tied one-to-one to the inventory below.** The reviewers read all 26 section files. Three focused reviewers then read the full Data Dictionary, ERD and API Contract separately against SRS 10; the Dictionary review sampled 28 claims and none of these passes exhaustively mapped every source clause to the copy. Thus this table records the pass and its limits, not full certification of every source-to-copy claim.

| Section file | Sources | Checked | Fine | Wrong | Missing | Unverifiable | Reviewer sample |
|---|---|---:|---:|---:|---:|---:|---|
| Project-Plan/01-cover.md | Overview, team | 6 | 6 | 0 | 0 | 0 | Title |
| Project-Plan/02-table-of-contents.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| Project-Plan/03-document-change-control.md | Groupmate revision baseline | 0 | 0 | 0 | 0 | 0 | Her text only; read for system facts |
| Project-Plan/04-disclaimer.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| Project-Plan/05-abstract.md | Overview, Scope | 7 | 7 | 0 | 0 | 0 | Workstation |
| Project-Plan/06-problem-domain.md | Overview, Scope, Modules | 38 | 36 | 0 | 0 | 2 | Backup purpose; client narrative |
| Project-Plan/07-project-organization.md | Team, Phases, Roles | 30 | 28 | 1 | 0 | 1 | Figure 1 PDF direction; Admin role |
| Project-Plan/08-review-of-existing-alternatives.md | Related Systems, Modules | 45 | 35 | 3 | 0 | 7 | Alerts row; vendor table, including two corrected cells |
| Project-Plan/09-approach.md | Stack, Architecture, Test Strategy, Setup | 40 | 35 | 2 | 1 | 2 | MariaDB version; scheduler |
| Project-Plan/10-system-design.md | Requirements, Inventory, Facts, ADRs | 96 | 86 | 5 | 1 | 4 | FR-06; FR-10; Network; Figure 5 |
| Project-Plan/11-project-timeline.md | Phases, Loop manuals | 2 | 2 | 0 | 0 | 0 | Backend phase; F3 demo check; other WBS text is groupmate-owned |
| Project-Plan/12-budget-allocation.md | Overview, NFR | 10 | 10 | 0 | 0 | 0 | Budget arithmetic (groupmate text) |
| Project-Plan/13-references.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| SRS/01-course-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/02-wiegers-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/03-section-assignments.md | Groupmate text | 0 | 0 | 0 | 0 | 0 | None |
| SRS/04-cliniq-draft-blank-template.md | Groupmate template | 0 | 0 | 0 | 0 | 0 | None |
| SRS/05-cliniq-draft-outline.md | Groupmate outline | 0 | 0 | 0 | 0 | 0 | None |
| SRS/06-cliniq-draft-1.0.md | Historical draft | 0 | 0 | 0 | 0 | 0 | Read for current claims; historical text is not current truth |
| SRS/07-cover.md | Overview | 6 | 6 | 0 | 0 | 0 | School |
| SRS/08-contents-and-revision-history.md | Groupmate text | 35 | 35 | 0 | 0 | 0 | Headings |
| SRS/09-introduction.md | Overview, Scope, Roles, README | 75 | 67 | 6 | 1 | 2 | Events by both roles; holiday refresh |
| SRS/10-data-requirements.md | Dictionary, ERD, API Contract, ADRs | 150 | 140 | 5 | 3 | 5 | DR-044; DR-050; backup locations |
| SRS/11-system-features.md | FR, Modules, Inventory, READMEs | 135 | 130 | 1 | 3 | 4 | FR-053; FR-061 |
| SRS/12-system-model-and-diagrams.md | Architecture, Diagram Index | 0 | 0 | 0 | 0 | 0 | Headings only |
| SRS/13-other-requirements.md | Test Strategy, Facts | 0 | 0 | 0 | 0 | 0 | Headings only |

## Edits and upstream corrections

- Plan Figure 1 now separates the Principal's on-screen actions from the clinician-to-Principal Monthly Report PDF handoff (FR-01/FR-08, ADR-079); the Mermaid source and PNG were updated and visually checked.
- Plan Table 4 now matches the Related Systems Review for SurgiCare cloud access and Medical Tracker school-system integration. A proposed third correction to Medical Tracker inventory visibility was rejected after checking the actual Plan cell: both sources already show a checkmark.
- Plan FR-06 now says Overdue begins on day four and automatic Missed applies after more than seven days, matching `FollowUpService.php:230,282-285` and Screen Inventory. The Module Overview's two older boundary sentences were corrected first.
- Plan Table 8 distinguishes localhost-only access from optional outbound internet holiday refresh (ADR-079, ADR-102).
- Plan Figure 5 now labels the Principal as receiving the Monthly Report PDF from the clinician; the arrow identifies the clinician as sender (FR-01/FR-08, ADR-079). The Mermaid source and PNG were updated and visually checked. Other rerendered, unchanged figures were restored.
- SRS DR-044 now includes explicit no-expiry confirmation and refusal of a supplied date in the past, matching the API Contract and `InventoryService.php:427-446`.
- The source pages Roles and Permissions, Module Overview, and Data Dictionary now consistently describe Admin backup locations as read-only and both roles as school-event managers (ADR-101, ADR-042). The Module Overview's backup heading and access table were also narrowed to match ADR-101. The SRS already stated those permissions correctly.
- The Data Dictionary's three patient `student_id` cells now match the nullable migration columns; Missed follow-up reasons are optional, and old Sports Report “not loaded” claims were replaced with migration-backed wording. The ERD's follow-up, archive, stock and backup lifecycle prose was corrected against code/SRS. The API Contract's Stage 2, stock note, follow-up, sign-out backup and backup-warning summaries were corrected against code/ADRs.
- The Module Overview's older claim that Staff can correct an LRN on Edit Student was removed; the current UI and data layer lock it after creation (ADR-028). SRS DR-010 already treats an exceptional correction procedure as TBD.
- On December 2, the Module Overview's Adjust Stock reason list was corrected to make the note optional for every reason (ADR-068). The Backend Loop's “Admin never writes” claim was corrected to match the access matrix. The ERD now labels the unbuilt retention purge as planned, removes old backup-ingest examples, and removes a duplicate `inventory_items.brand` diagram field. The ERD-3.5 Inventory PNG/SVG were regenerated and the PNG inspected; Graphviz was unavailable for the unchanged ERD Overview, and unrelated rerenders were restored. The document marker tool now collapses padded `<td align="center">` cells correctly in the generated combined Plan.

## Independent review

A separate read-only reviewer checked the first 29 edits against code or ADRs and found no contradiction or marker adjacency error. It independently viewed corrected Figure 1 and checked its PDF direction against ADR-079. A separate Plan auditor checked the three new Plan 10 edits and rendered Figure 5 against code and ADRs. The API reviewer checked SRS DR-044, its changelog quote and clean combined text against the inventory service. A fresh read-only reviewer independently checked the two December 2 Plan comparison edits, their quotes, and the clean combined copy. It also confirmed that a proposed third comparison edit was based on a misread cell and was correctly rejected. Across reviewers, 132 current-system Fine statements were independently sampled against a per-section target of 130 after excluding historical/groupmate-only text from current-system counts. The reviewers identified two ambiguous upstream role descriptions, which were fixed, and one wording error in my API Contract backup-attention summary; I split the backup alert from the separate scheduler/location warnings. The earlier aggregate Unverifiable counts still cannot be mapped one-to-one to specific claims, and exhaustive source-to-copy clause mapping remains open.

## Needs your call

These claims need an academic, client, external, or measured source before a change can be justified. The list is an independent unresolved-claim inventory, **not** a reconstruction of the earlier aggregate Unverifiable counts.

- Plan §1, pp. 8–10: part-time staffing and the absence of an existing backup are client baseline claims; the Overview/Scope repeat the groupmate's narrative but do not independently verify the clinic's current state.
- Plan §2, pp. 12–16: adviser, team duties, deliverable dates and status are academic records outside the code; Team and Development Phases do not prove the external records.
- Plan §3, p. 17: “Saint Columban College in Pagadian City” names a city absent from the mapped Related Systems Review.
- Plan §3, pp. 18–20: four comparison rows repeat at the table's end; preserve the groupmate's layout pending her decision. SurgiCare cloud and Medical Tracker school-system integration cells were corrected against the Review on December 2. The CLINIQ SIS-integration dash differs from the Review's check because the Review includes a Registrar CSV import; the code has no live SIS integration. Clarify the term before changing the comparison.
- Plan §4, p. 22: future UAT questionnaire and 50% measurement are a plan, not a measured result; Test Strategy cannot verify a completed result.
- Plan §5, pp. 27–29: NFR-01 calls i3/4GB the existing clinic PC, while SRS §21 says exact specs were not recalled; clinic PC RAM/storage and “PLDT Fiber” are unmeasured or unnamed in Overview and architecture sources.
- Plan §5.3, p. 30: the claim that Figures 5–32 are Staff screens and 33–38 Admin screens conflicts with Figure 5 (architecture), Settings (both roles), and duplicate Figure 38 numbering. Her figure numbering needs a decision before a rewrite.
- SRS §21, pp. 55–57: actual clinic PC specification, UAT/turnover dates, ₱4,015 budget, future client access and registrar-list availability are groupmate assumptions or plans; Overview, Scope and Development Phases do not verify deployment or agreement. SRS p. 57 calls the client “Ms. Jenne Baas,” while Overview and Team name “Ms. Jennesse Baas”; Zean's choice is pending.
- SRS §22, pp. 63–64: section values, clinician confirmation of labels/ranges/tags/thresholds, PE referral wording, actual registrar file/access agreement and cluster trend-bucket rule are explicit TBDs; Data Dictionary and Module Overview do not settle them.
- SRS §22, pp. 67–68: application-key custodian, backup encryption, RA 10173 request procedure, school privacy procedure and small-group report policy remain undecided in the API Contract and ADRs.
- SRS §22, pp. 69–70: approximately 30-minute restore time is unmeasured; inventory retention, paper custody/purge trigger, RTO/RPO/restore ownership and UPS purchase remain unresolved in the mapped sources.
- SRS §23, pp. 76–79: feature priority and acceptance criteria, checklist owner/starter tags, formal performance targets and relative quality priorities remain TBD. “No perceptible lag” and “learn in one training session” are unmeasured targets, not verified behavior (Test Strategy/Facts Sheet).
- SRS DR-061, p. 76: checklist editing ownership is TBD, while the canonical Modules & Features document says Head Nurse only. The editing feature is unbuilt; Zean's choice is pending.
- SRS FR-007, p. 72: the idle-warning requirement does not state ADR-101's one retry after a failed keep-alive before warning. This may be implementation detail rather than a necessary SRS clause; confirm whether to add it.
- SRS DR-089, p. 69: quarterly IT-provider restore testing is a planned human procedure; the API Contract cannot verify agreement or performance.
- ERD D-11: its archived-student name-match restoration rule conflicts with `StudentService::nameMatches`, which excludes archived students; LRN duplicates remain global. This may be an implementation gap, so no requirement was silently changed.
- ADR Index rows for ADR-017 and ADR-061 appear truncated; ADR-080/082 Effect cells are blank. Read the ADR files directly until the generated index tool is checked in a separate documentation-tool pass.

The uncompleted clause-by-clause source-to-copy mapping and independent Fine-statement review also need another audit pass before a claim of complete statement-by-statement certification. No database command was run. The original Word/PDF files were not touched. No commit or push was made.

## Final verification — Tuesday, December 01, 2026 — 19:59 PHT

`docs:documents -- --check` passed for both combined copies; `docs:check` passed for 257 files and 41 Mermaid blocks; `git diff --check` passed. A sample marked HTML table cell returned `math-renderer` from GitHub's Markdown API. The coverage table has 26 rows for 26 section files (13 Plan, 13 SRS). The section files retaining red/green markers are Plan 08, 09, 10 and SRS 09, 10, 11; they await `/clear-doc-markers` after review. Figures 1 and 5 changed among the diagram images. These checks preceded the final Figure 1 log update and will be rerun.

## Continuation — Wednesday, December 02, 2026 — 06:35 PHT

Two further Plan 08 comparison cells were marked against the Related Systems Review. The independent reviewer confirmed both edits and their generated clean rows. A third proposed cell change was rejected after checking the actual row: it already matched the source. This brings marked edits since the main sync to 31 (Plan 12, SRS 19). The F3 demo-ready check remains open in Frontend Loop Engineering, so the Plan 11 WBS claim is supported; it was removed from Needs your call.

The corrected current-system Fine-statement inventory excludes Plan 03's groupmate revision baseline and SRS 06's historical draft from current-implementation counts, and counts only the two source-supported development statuses in Plan 11. Across read-only reviewers, 132 Fine claims were checked against a per-section one-in-five target of 130. This meets the current-system sampling target. It does not validate academic/client claims or prove that every clause in the large mapped source pages was projected into the copies. Those limits and the pending questions above remain.

The ERD's duplicate `inventory_items.brand` field was removed from Mermaid and the ERD-3.5 Inventory PNG/SVG regenerated; the PNG was visually inspected. `docs:diagrams` rendered all Mermaid exports but exited with an ERD-Overview Graphviz error; the overview source did not change. All unrelated rerenders were restored. The document marker build helper was extended to collapse padded table cells with attributes, preserving `align="center"`; this was necessary for the combined Plan's new marked cells. A real marked row rendered with `math-renderer` through `gh api markdown`.

Final checks at this time: `docs:check` passed (257 files and 41 Mermaid blocks), both `docs:documents -- --check` targets passed, and `git diff --check` passed. The coverage table has 26 rows for 26 section files. Only the intended ERD-3.5 Inventory and Plan Figures 1 and 5 exports are modified. No database command, commit, or push was run.

## Final recheck — Wednesday, December 02, 2026 — 06:38 PHT

After the December 2 changelog row made the six “Last checked” lines stale, those lines were advanced to the actual recheck time without changing the code SHA. `docs:check` then passed (257 files), `docs:documents -- --check` passed for both combined copies, `git diff --check` passed, and the 47 changed paths all remain documentation, documentation exports or documentation tooling. The two new aligned table cells collapse to single-line clean cells in the combined Plan and render their red/green math markers on GitHub. The original Word/PDF files, application code and database were not changed.

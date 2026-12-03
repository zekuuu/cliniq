# Project documents audit — Thursday, December 03, 2026 — 07:47 PHT

Source: `feat/remove-pe-referral-screen` plus uncommitted ADR-104 removal work. The user first ran `/clear-doc-markers`, then `/update-project-docs`. All 26 section files were read; the source map in `10-Project-Documents/README.md` was used. Current referral statements were checked against ADR-104, the live routes and migration, Scope, Module Overview, Functional Requirements, ERD, Data Dictionary and Facts Sheet. The original groupmate Word/PDF files were not opened or changed.

The counts below are factual row, bullet or prose units screened in this pass. They do **not** certify a completed sentence-by-sentence comparison of all 26 files with every source paragraph. Historical drafts, templates, budget and team text were read but excluded from current-system counts. The independent reviewer checked every changed claim and sampled at least one in five fine units in each changed section; unchanged sections received a smaller check. The full clause-by-clause source comparison remains open, as it was in the previous audit.

## Coverage

| Section file | Source map | Units screened | Fine | Wrong, edited | Missing, added | Unverifiable | Independent sample |
|---|---|---:|---:|---:|---:|---:|---|
| Plan 01 cover | Overview | 4 | 4 | 0 | 0 | 0 | 1/4 fine units |
| Plan 02 contents | original baseline | 0 | 0 | 0 | 0 | 0 | navigation read |
| Plan 03 change control | original baseline | 0 | 0 | 0 | 0 | 0 | historical record read |
| Plan 04 disclaimer | original baseline | 0 | 0 | 0 | 0 | 0 | groupmate text read |
| Plan 05 abstract | Overview | 8 | 8 | 0 | 0 | 0 | 3/8 fine units |
| Plan 06 problem domain | Overview, Scope, Module Overview | 39 | 38 | 1 | 0 | 0 | all 39 checked |
| Plan 07 project organization | Team, Development Phases, ADR-104 | 31 | 29 | 2 | 0 | 0 | all 31 checked; Figure 1 inspected |
| Plan 08 related alternatives | Related Systems Review, Module Overview | 26 | 22 | 4 duplicate rows removed | 0 | 0 | 6 fine units checked |
| Plan 09 approach | Tech Stack, Architecture, Test Strategy | 19 | 19 | 0 | 0 | 0 | 5/19 fine units |
| Plan 10 system design | Functional Requirements, Module Overview, Screen Inventory, Architecture, ERD, Facts Sheet, ADRs | 34 | 31 | 3 | 0 | 0 | 15/31 fine units; Figures 5 and 21 checked |
| Plan 11 timeline | Development Phases, frontend/backend loops | 25 | 25 | 0 | 0 | 0 | 6/25 fine units; historical status |
| Plan 12 budget | original baseline | 11 | 11 | 0 | 0 | 0 | 3/11 fine units; groupmate content |
| Plan 13 references | References | 0 | 0 | 0 | 0 | 0 | references read |
| SRS 01 course template | original baseline | 0 | 0 | 0 | 0 | 0 | template read |
| SRS 02 Wiegers template | original baseline | 0 | 0 | 0 | 0 | 0 | template read |
| SRS 03 assignments | original baseline | 0 | 0 | 0 | 0 | 0 | groupmate content read |
| SRS 04 blank template | original baseline | 0 | 0 | 0 | 0 | 0 | template read |
| SRS 05 draft outline | original baseline | 0 | 0 | 0 | 0 | 0 | historical outline read |
| SRS 06 Draft 1.0 | original baseline | 0 current | 0 | 0 | 0 | 0 | historical draft read; old referral statements preserved |
| SRS 07 cover | original baseline | 4 | 4 | 0 | 0 | 0 | 1/4 fine units |
| SRS 08 contents/revisions | original baseline | 0 | 0 | 0 | 0 | 0 | history read |
| SRS 09 introduction | Overview, Scope, Roles, README, ADR-104 | 112 | 107 | 5 | 0 | 0 | 23 fine units and all five edits |
| SRS 10 data requirements | Data Dictionary, ERD, API Contract, ADRs | 115 | 111 | 4 | 0 | 0 | 23 fine units and all four edits |
| SRS 11 system features | Functional Requirements, Module Overview, Screen Inventory, frontend/backend READMEs | 120 | 117 | 3 | 0 | 0 | 24 fine units and all three edits |
| SRS 12 models | Architecture, Diagram Index, Test Strategy, Facts Sheet | 0 | 0 | 0 | 0 | 0 | headings only |
| SRS 13 other requirements | Architecture, Diagram Index, Test Strategy, Facts Sheet | 0 | 0 | 0 | 0 | 0 | headings only |

## Edits and review

Seven Project Plan edit blocks and twelve SRS edits are quoted or logged with evidence in [WHAT-CHANGED.md](../../10-Project-Documents/WHAT-CHANGED.md). The extra Plan edit removes four duplicate Table 4 rows, with their full old text preserved in the changelog. The independent reviewer caught an inconsistent real-world injury-referral sentence in SRS 09; the final edit now preserves the physical slip practice and removes only the claim that CLINIQ logs it. It also caught an ambiguous “referrals” in the SRS 11 clinical summary; that was removed. A follow-up pass (Thursday, December 03, 2026 — 08:07 PHT) added two SRS edits: the SRS 10 Table 1 Clinical work row now says “hospital referrals”, and FR-036 adds the optional, editable clinic-arrival time (ADR-094, checked against IncidentService.php and IncidentEntryPage.tsx). Figure 1, Figure 5, the SRS components diagram and the new Figure 21 were generated or captured and visually inspected. Figure 21 uses a fictional mock visit, with the action menu open; the user's earlier screenshot work remains untouched.

## Needs your call

- No decision remains for Figure 21: Zean chose to replace it with the Visit Detail action menu, with later figure numbers unchanged.
- The original Project Plan and SRS still need the groupmate's review. The canonical Modules & Features document still contains current PE referral wording; this separate source is tracked in Frontend-Issues-and-TODOs.md.
- Project Plan section 10 has a pre-existing duplicate Figure 38 number. Renumbering the groupmate's figures was outside ADR-104 and was not changed.
- The full clause-by-clause source comparison remains pending. Counts above are screened row/bullet/prose units, not a claim that every sentence was checked against every source paragraph.

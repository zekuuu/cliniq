# ADR-104: Remove the PE/Sports referral flow

**Date:** Thursday, December 03, 2026 — 06:45 PHT
**Status:** Accepted by Zean in the request “Drop the visits/pe-referral screen since we'll use the visits instead since they just do the same thing,” and the follow-up choices recorded below.
**Supersedes:** ADR-043 item 7 (PE-referral access restriction only), ADR-053's PE-referral flow, ADR-080's PE-referral route/API references, ADR-083's PE-referral reset behavior, and ERD D-18. These older decisions remain in the decision history; they no longer describe a live feature.

## Context

The separate `/visits/pe-referral` flow duplicates recording a visit. A visit remains the record for a student or staff patient, including ordinary complaints, notes, treatment, medicines, disposition, follow-up and escalation. The referral's instructor, activity, injury summary and clinical assessment, plus its separate free-text treatment entry, are not copied into Visits; existing visit treatment and disposition fields stay as they are. No visit fields are added. The app has not been deployed and has no clinic referral data to preserve.

Zean's follow-up choices were: “leave the Visits as is, then drop the pe-referral completely”; drop the table; make the old page URL show Page Not Found; remove the API; request a recommendation for report/count handling; remove the prior PE-referral decision; and proceed with the remaining removal work. Zean also clarified: “we're removing it like it never existed.”

## Decision

1. Remove the referral page, tests, route/path, API client and route, controller handler, mock types and behavior, and the referral fixture. The old page URL uses the app's ordinary not-found behavior. `POST /api/pe-referrals` is removed and responds with the normal not-found response.
2. Drop `pe_referrals` in a new migration. Do not alter the original create migration. The rollback recreates an empty table; there is no deployed data to restore. Remove the table from the reference DDL, ERD, dictionary and constraint tests.
3. Keep Visits unchanged. Existing staff patients remain eligible for ordinary visits under the existing rules. Do not add fields to visit forms or the API.
4. Recommendation for reports and counts: leave the Dashboard, Monthly Report and Sports Report logic unchanged. No separate PE-referral count or report aggregation was found. Do not infer a PE referral from a visit's complaint. The Sports Report is a separate feature and remains unchanged.
5. Do not alter DemoSeeder, SimulationSeeder or the load generator. They contain no PE-referral rows; the single mock referral fixture is removed. This preserves the earlier instruction not to edit the Demo seeder.
6. Preserve old audit rows. Keep the legacy target display label so existing append-only audit entries remain readable; do not create new referral audit events.
7. The currently maintained ERD is updated through this ADR: 46 tables, 51 diagrammed relationships and 255 constraint test cases after the removal.

## Consequences

The feature is removed from active frontend and backend code, mock data, current requirements and architecture references. The original migration and prior ADRs/logs remain as history, and the new migration removes the table on upgrade. The checked-in diagram assets are regenerated from the updated ERD sources. The groupmate-owned Project Plan and SRS are not edited; their PE-referral statements need her decision and update (see the linked session log and Frontend Issues list). Ordinary Visits and Sports Reports remain.

## Canonical documents to update

Needs the groupmate's decision: Project Plan FR-04 and Figure 21; SRS FR-034, DR-029 and DR-041, plus the unnumbered PE-referral TBD noted in the SRS. Do not silently edit those documents as part of this change.

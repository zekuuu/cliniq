# ADR-101: Defense readiness: backup locations Staff only in the API, keep-alive retry and warning, ADR-020's holiday warnings, the API phone rule

**Date:** Tuesday, December 01, 2026 — 00:38 PHT
**Status:** Accepted by Zean in the request "Defense readiness: fix the one open bug, settle the open DECIDE items, and clean the issue lists" (Monday, November 30, 2026), through the question pop-ups quoted below.
**Amends:** [ADR-078](ADR-078-Staff-Idle-Signout-Idle-Times-Are-Settings.md) (keep-alive), [ADR-052](ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md) (who manages the locations in the API; see also its dated note of this date on the backup contents), [ADR-020](ADR-020-Calendar-Holiday-Layer.md) item 8 (the warnings are now built).

## Context

Before the defense, Zean asked for no known bug, the open `DECIDE` items settled, and true Issues lists. The checks behind each decision are in the session log.

- The API let the Admin add and enable backup locations: `POST /api/backups/locations` and `PUT /api/backups/locations/{id}/enabled` were in the both-roles route group. A Pest test confirmed it (201 for the Admin). The screen, ADR-052 item 1 and `Role-Permission-Matrix.md` say Staff only.
- A failed keep-alive was silent (`useIdleSignOut.ts`, `.catch(() => undefined)`), and `keepAlive()` set its 60-second block before the request, so a failure also held back the next one. Since the November 27 fix the browser resets its own idle clock on activity, so failing keep-alives could end in a server sign-out with no "Still there?" warning.
- ADR-020 asks for a warning when the last good holiday update is about 45 days old, or when next year's list is missing in December. The code warned only when the current year had no holidays, and `holiday_stale_days` (45) was seeded but never read.
- The student and staff forms and the staff import refused a phone number that is not Philippine; the save endpoints did not.

## Decision

1. **Backup locations are managed by Staff in the API too.** Zean: "403 add, enable, folders (Recommended)". `POST /api/backups/locations`, `PUT /api/backups/locations/{id}/enabled` and `GET /api/backups/folders` move to the existing `role:staff` route group, so the Admin gets 403 with the usual "You don't have access to this." `GET /api/backups/locations` stays readable by the Admin (the read-only list on the Backup page). Status, run, verify-latest and the backup settings stay both roles (ADR-037, ADR-099). The mock refuses the Admin with the same message.
2. **A failed keep-alive is retried once, then the warning opens.** Zean: "Retry, then warn (Recommended)". A failed keep-alive no longer holds back the next one. It is tried again once after 5 seconds; if that fails too, the "Still there?" warning opens with its two-minute countdown, and "Stay signed in" sends the keep-alive again (with the same retry). This changes ADR-078's keep-alive from fire-and-forget: a person whose keep-alives keep failing is warned instead of signed out silently.
3. **ADR-020's holiday warnings are built.** Zean: "Build ADR-020's warnings". `GET /api/calendar/holidays` also returns `staleAfterDays` (the `holiday_stale_days` setting, 45). Under the calendar, the source line warns "The holiday list may be out of date." when the last good update is more than that many days old, and, in December, "No holidays loaded for <next year> yet." when next year has none. The existing "No holidays loaded for <year>." stays. The sync itself is unchanged: hourly from 7:00 to 18:00 while the last good sync is 30 or more days old (`routes/console.php`). Known at the time of the decision: the demo database `cliniq_dev` has its last good sync on June 1, 2022 (demo data), so its calendar shows the out-of-date warning until a sync succeeds.
4. **The backup zip has no uploaded files.** Zean: "Dated note, no code (Recommended)". Recorded as a dated note on ADR-052.
5. **The API refuses a contact number that is not Philippine.** Zean: "API refuses, shared rule (Recommended)". `PatientFields::contacts`, used by both the student and the staff save, refuses a filled-in phone that fails the rule of `frontend/src/lib/phone.ts` with 422 on `emergencyContacts.N.phone` and the form's message ("Enter a Philippine mobile number (like 0917 123 4567) or a landline number (like 02 8123 4567)."). The staff import uses the same rule (`PatientFields::isPhone`). A blank phone is not changed by this decision. Every contact number on `cliniq_dev` (1,309), in `mock-db.json` (61) and in the Demo and Simulation seeders' patterns already passes, so no seeder changed.
6. **Also settled in the same request, without a code change:**
   - Hashids in URLs stays cancelled. Zean: "Keep it cancelled (Recommended)". It was cancelled on Wednesday, November 26, 2026, and never started; URLs carry the integer ids.
   - The "Test toasts" panel is removed after the defense. Zean: "After the defense (Recommended)". It renders nothing in production builds or tests.
   - The Issues-list table was approved as a whole ("Approve the table (Recommended)").

## Alternatives Considered

- Backup locations: guard only add and enable, leaving the folder list open to both roles. Offered; the folder list serves only the Staff-only dialog.
- Keep-alive: retry only, warn only, or leave as is. Offered.
- Holidays: amend ADR-020 to describe the code. Recommended for the defense; Zean chose to build the warnings.
- Phone: leave the check to the forms. Offered.

## Consequences

- `routes/api.php`, `BackupController.php`, `PatientFields.php`, `StaffImportService.php`, `CalendarService.php`; `useIdleSignOut.ts`, `auth.ts`, `VisitCalendar.tsx`, `types/dashboard.ts`, `lib/mock-db/api.ts`; Pest and Vitest tests for each.
- `lib/mock-db/api.ts` was edited for parity, as the request asked ("mock and API together"), although ADR-080 point 6 says the mock is not edited; the mock has been edited by many later changes (for example `60ef225d`).
- **Canonical documents need updating** (not edited here): Modules & Features and the Frontend Context Brief (Backup: the Admin reads the locations only; idle sign-out: the retry and warning; calendar: the two new holiday warnings; contacts: the API refuses a bad number). The groupmate-owned SRS (DR-050 holidays, DR-081 backup contents, DR-091 phone) needs her decision.

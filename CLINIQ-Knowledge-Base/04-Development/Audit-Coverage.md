# Audit coverage

**Written:** Thursday, October 22, 2026, panel review part 7 (AU-1). Session: [2026-10-22-panel-review-part-7-students-wording-data-tests](../08-Logs/Agent-Sessions/2026-10-22-panel-review-part-7-students-wording-data-tests.md).

Every action CLINIQ writes to the audit trail, what the entry records, and the test that proves it.
- Entries are written by the mock data layer (`frontend/src/lib/mock-db/api.ts`, the `audit()` calls). They are append-only, kept 10 years (ADR-037), and record names of fields, never their values (ADR-017).
- The test for every row is `frontend/src/lib/mock-db/auditCoverage.test.ts`; the "Also tested in" column lists screen tests that check the same entry.
- When a new audited action is added, add a row here and a case to that test.

## Audited events

| What the user does | Action | Target recorded | Summary | Also tested in |
|---|---|---|---|---|
| Signs in | `login` | user | — | `lib/mock-db/auth.test.ts` |
| Signs out (account menu, then the confirmation) | `logout` | — | — | `layouts/AppShell.test.tsx` |
| Gets locked out (5 wrong passwords in a row at sign-in; locked 5 minutes) | `login` | user | "Account locked for 5 minutes after 5 wrong passwords (sign-in)" | `features/backup/AccessAndBackup.test.tsx` |
| Changes their password (first sign-in, or Change Password) | `update` | user | "Changed password" | — |
| Changes their own name in Edit profile (account menu, ADR-066) | `update` | user | "Changed own name" (never the old or new name) | `lib/mock-db/ownProfile.test.ts`, `layouts/AccountMenu.test.tsx` |
| Changes or removes their own picture in Edit profile (ADR-066) | `update` | user | "Changed own profile picture" (never image data) | `lib/mock-db/ownProfile.test.ts`, `layouts/AccountMenu.test.tsx` |
| Admin creates an account | `create` | user | — | `features/user-management/accounts.test.ts` |
| Admin edits an account (name, username, role, picture) | `update` | user | changed field names | `features/user-management/profilePicture.test.ts` |
| Admin disables / enables an account | `update` | user | "Disabled account" / "Enabled account" | `features/backup/AccessAndBackup.test.tsx` |
| Admin resets a password | `update` | user | "Reset password" | `features/user-management/accounts.test.ts` |
| Sets up, replaces or turns off an authenticator app (ADR-073) | `update` | user | "Set up authenticator", "Replaced authenticator", "Turned off authenticator" | `features/account/Authenticator.test.tsx` |
| Uses a recovery code, or resets the password with the authenticator (ADR-073) | `update` | user | "Used a recovery code", "Reset password with authenticator" (plus "Changed password"); never a code, secret or password | `features/account/Authenticator.test.tsx` |
| Changes the school year's dates (ADR-072) | `update` | school-year | "Updated start month and start day" (field names only) | `features/archive/ArchivePage.test.tsx` |
| Adds / edits a student record | `create` / `update` | student | changed field names ("Updated grade level"; a birthdate change reads "Updated birth date", never the value, ADR-054); a name correction adds "Name corrected; reason: <reason>", never the old or new name. The LRN can't change after creation (Sunday, October 25, 2026) | `features/student-records/StudentFormPage.test.tsx` |
| Archives a student record (a required reason since ADR-072; the entry names no reason) | `archive` | student | — | `features/ui-review-regressions.test.tsx` |
| Adds / edits a staff record (ADR-043, Staff Form) | `create` / `update` | staff | changed field names ("Updated allergies"); the Staff No. is assigned and never edited | `lib/mock-db/personnel.test.ts` |
| Archives a staff record (ADR-043) | `archive` | staff | — | `lib/mock-db/personnel.test.ts` |
| Saves a visit | `submit` | visit | "Late entry" when dated more than 30 minutes earlier | `features/clinic-visits/VisitLogic.test.tsx` |
| Edits a visit (including correcting its date and time) | `update` | visit | changed field names ("Updated date and time") | `features/clinic-visits/VisitDetailPage.test.tsx` |
| Marks a visit "Entered in error" | `update` | visit | "Marked entered in error" | `features/clinic-visits/VisitLogic.test.tsx` |
| …and its excuse letter is voided | `update` | excuse-letter | "Voided: visit entered in error" | `features/clinic-visits/VisitLogic.test.tsx` |
| …and its pending follow-ups are cancelled | `update` | follow-up | "Marked cancelled: visit entered in error" | `features/clinic-visits/VisitLogic.test.tsx` |
| Escalates a visit to an incident (ADR-036) | `update` | visit | "Escalated to incident" | `features/clinic-visits/VisitLogic.test.tsx` |
| Approves an excuse letter | `approve` | excuse-letter | — | `features/clinic-visits/ExcuseLetterPage.test.tsx` |
| Corrects an incident's Additional notes before approval (ADR-049) | `update` | incident-stage-2 | "…; included corrected additional notes" | `features/student-records/RecordsDecisions.test.tsx` |
| Sets an item's "avoid if allergic to" words (ADR-049) | `update` | inventory | "Updated avoid if allergic to" | `features/student-records/RecordsDecisions.test.tsx` |
| Sets an item's "Commonly used for" symptoms (ADR-071) | `update` | inventory | "Updated commonly used for" (field name only, never the symptoms) | `features/clinic-visits/SuggestedMedicines.test.tsx` |
| "Save and approve now" on a visit (ADR-049) | `submit` / `update` + `approve` | visit + excuse-letter | — | `features/clinic-visits/LettersAndVisitsDecisions.test.tsx` |
| Issues a replacement letter | `update` | excuse-letter | "Superseded; replacement draft opened" | `features/clinic-visits/ExcuseLettersAndFollowUps.test.tsx` |
| Creates a follow-up (from a visit or incident) | `create` | follow-up | — | `features/clinic-visits/NewVisitEntryPage.test.tsx` |
| Changes a follow-up's status | `update` | follow-up | "Marked <status>" (the reason stays on the record) | `features/emergency-response/FollowUpListPage.test.tsx` |
| Saves a PE/Sports referral | `submit` | pe-sports-referral | — | `features/clinic-visits/PeSportsReferralPage.test.tsx` |
| …referred to hospital | `create` | incident-escalation | — | `features/clinic-visits/PeSportsReferralPage.test.tsx` |
| Saves incident Stage 1 | `submit` | incident-stage-1 | "Included additional notes" when filled | `features/emergency-response/IncidentEntryPage.test.tsx` |
| Completes incident Stage 2 | `update` | incident-stage-2 | "Completed Stage 2 details", plus the optional field names | `features/emergency-response/IncidentSafety.test.tsx` |
| Logs a parent notification attempt | `create` | parent-notification | — | `features/emergency-response/IncidentEntryPage.test.tsx` |
| Approves an incident report | `approve` | incident-report | — | `features/ui-review-regressions.test.tsx` |
| Adds / edits an inventory item | `create` / `update` | inventory | changed field names | `lib/mock-db/stock.test.ts` |
| Dispenses stock (standalone, or a visit or incident line) | `submit` | inventory-dispensation | — | `lib/mock-db/stock.test.ts` |
| Restocks | `submit` | inventory-restock | — | — |
| Adjusts stock (or a visit edit moves stock) | `submit` | inventory-adjustment | the reason ("Visit edited", "Damaged or spilled", …) | `lib/mock-db/stock.test.ts` |
| Starts a backup ("Back up now") | `create` | backup | "Backup started from the Backup page (2 locations)": the number of enabled locations (ADR-052) | `features/backup/AccessAndBackup.test.tsx` |
| Adds, disables or enables a backup location (ADR-052; editing removed, professor's consultation, November 6, 2026) | `create` / `update` | backup-location | — / "Disabled" / "Enabled". Disabling the last enabled location is refused and writes nothing (review round 2, R32) | `features/StaffComplaintsBackupDecisions.test.tsx`, `features/review-round-2-parts-2-3.test.tsx` |
| Marks a backup verified | `update` | backup | "Verified backup" | — |
| Changes the backup time or the backup at sign-out on Settings (ADR-099; both roles) | `update` | `settings/backup` | "Updated backup time", "Updated sign-out backup" or both, by field name | `features/idle-signout.test.tsx` |
| Adds / edits / deletes a calendar event | `create` / `update` / `delete` | calendar-event | changed field names on edit | `lib/mock-db/calendarEvents.test.ts` |
| Creates / edits / duplicates / archives / restores a Sports Report | `create` / `update` / `create` / `archive` / `update` | sports-report | "Duplicated from another Sports Report", "Restored from the archive"; a report holds students only, no note (November 3, 2026) | `features/reports/SportsReport.test.tsx` |
| Prints or saves as PDF | `print` | the printed record, or print-document | the document's title or scope. Never written for the Admin, who can't print, or for a draft excuse letter (ADR-038) | `components/print/Print.test.tsx` |
| Admin/Principal or the clinician opens a student or staff profile or an incident report | `view` ("Viewed a record") | student / staff / incident | "Opened student profile" / "Opened staff profile" / "Opened incident report". Once per record per sign-in session (ADR-038 item 4; the clinician's since ADR-048, Friday, October 30, 2026 — 00:17 PHT). Lists and searches are not logged | `features/admin-read-only.test.tsx`, `features/AdminAuditDashboardDecisions.test.tsx` |
| Staff or the Admin is signed out after their idle limit (ADR-048, ADR-078) | `logout` | — | "Signed out (idle)": user and action only, no minutes. "Sign out now" in the warning is an ordinary sign-out | `features/idle-signout.test.tsx`, `features/AdminAuditDashboardDecisions.test.tsx` |
| Changes the idle sign-out settings (ADR-078, Staff only) | `update` | settings (`idle-signout`) | "Updated Staff idle sign-out minutes" (field names only) | `features/idle-signout.test.tsx` |
| Adjusts stock by a large amount (ADR-061) | `submit` | inventory-adjustment | The reason, then "· Large write-off" | `features/inventory/StockActions.test.tsx` |
| Applies a yearly student list (ADR-047) | `submit` | student-import | Counts only: added, updated, archived, flagged | `features/student-records/StudentImportPage.test.tsx` |
| Reports an issue | `create` | issue-report | — | `features/issue-reports/api/issueReportApi.test.ts` |

## Not logged today (an open decision; nothing was changed)

| Action | Logged? | Should it be? |
|---|---|---|
| Staff or the Admin opening a visit or a report (reading a health record; the Admin's view-only report sheet, ADR-077, follows Staff and writes nothing). Opening a student or staff profile or an incident report **is** logged for both roles since Friday, October 30, 2026 — 00:17 PHT (ADR-048, above) | No | Visits and reports stay unlogged (ADR-048 chose profiles and incident reports). RA 10173 accountability favours logging access to health records; ADR-016 decided that reading the Audit Log itself is not logged. Logging every profile view adds many rows. A `DECIDE` is logged. |
| Searching for a student (Student List, pickers) | No | Probably not: the opened record is the access worth logging. |
| A single wrong password at sign-in | No | No: decided with the lockout below (Zean, Friday, October 23, 2026). Five in a row are logged as a lockout. |
| Viewing the Dashboard, Calendar, Trends or lists | No | No: aggregate or masked (ADR-004, ADR-028). |

**Review round 2, Parts 2 and 3 (Tuesday, November 03, 2026 — 20:16 PHT):** no audited action was added. The screens changed (Student List, Student and Staff forms, Student Profile, New Visit, Incident Stage 2, Inventory, Reports, Backup, Audit Log, Sports Report form) write the same entries as before. The Audit Log now shows a student target by full LRN (R33). [session](../08-Logs/Agent-Sessions/2026-11-03-backend-review-round-2-docs.md)
| Reading the Audit Log | No | Decided (ADR-016). |
| Dev-only resets and test data loads (`?mockReset=1`, `cliniqMockDb`) | No | No: development tools, not in a production build. |

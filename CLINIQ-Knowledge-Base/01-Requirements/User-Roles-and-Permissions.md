# User Roles and Permissions
n> Updated Tuesday, November 10, 2026 — 17:27 PHT for ADR-056 to ADR-079 and the code at `b51166a`: checked; already current (ADR-066, 072, 073, 075, 077, 078, 079 were carried in earlier).

| Role | Access |
|---|---|
| **Staff** (School Clinician in the app; nurse/clinic assistant) | Full read/write — students, staff patients (ADR-043), visits, incidents, inventory, reports, backup; own account only. Session: signed out after `idleSignoutMinutesStaff` idle minutes (default 60, ADR-078), and at the latest 7 days after signing in; edits both idle settings on the Settings page. Each covering person has their own Staff account (ADR-078) |
| **Admin/Principal** | No Staff patient screens, and staff patients' incidents are left out of the Incident Log (ADR-043). Read-only — reports (since ADR-077: a Report month drop-down and the four monthly reports, each opened as a view-only on-screen sheet with masked LRNs; no Sports Report, tabs, charts or print), Clinic Overview Dashboard, audit log, and the Student List, Student Profile, Incident Log and Incident Report (ADR-038; opening a profile or report is audit-logged once per session, for Staff too, ADR-048). Can manage calendar events (ADR-042). Signs in on the clinic PC only (ADR-079); the Principal also receives the Monthly Report as a PDF from the clinician. Session: signed out after `idleSignoutMinutesAdmin` idle minutes (default 30, ADR-048 and ADR-078), and at the latest 7 days after signing in; reads the Settings page, except the backup time and the sign-out backup switch, which both roles edit (ADR-099), and may run holiday sync from Settings (ADR-102). No printing or Save as PDF anywhere (ADR-038). Manages every account (ADR-033). Backup status, history, Back up now, and mark verified (ADR-037); backup locations are read-only for Admin (ADR-101); no other edit access |
| **PE/Sports Instructor** | No account and no access (ADR-029). An instructor asks the clinician, who decides what to share |
| **Developer** | Separately provisioned Windows clinic-PC identity outside the clinic user table. Performs approved operational and account security actions, including developer-only GUI restore. Reads clinical data only through audited read-only View as with masked LRNs. Sessions end after five idle minutes or 30 minutes from sign-in. See [ADR-108](../06-Decisions/ADR-108-Audited-Developer-Console.md). |

The school designates the Principal and privacy officer account IDs for Developer activity. A normal Admin role alone carries no permission to open or export it. A developer action that would lock out a designated reader requires another ready reader.

**Own account (ADR-066):** every role changes its own display name, profile picture and password from the account menu in the header; the username and role stay with the Admin.

**Deferred role (designed, not built):** Canteen Staff — a scoped sign-in with a narrow data scope (food allergies only). See `08-Logs/Frontend-Issues-and-TODOs.md`.

## Display-Privacy Rule
A screen showing **multiple students at once** (Visit Log List, Incident Log List, the Dashboard's frequent-visitor section) shows the **masked LRN**, not the name — these are the screens a bystander could glance at. A screen showing **one deliberately-identified student** (full profile, search results, the masterlist) shows the **name** normally: on screens the middle name as an initial ("First M. Last"), on the profile heading and printouts the full name (ADR-100). See `06-Decisions/` for the correction history on this rule — it was originally scoped backwards and fixed once. The Sports Report (Staff only) is a decided exception: it lists students by full name for the PE/Sports Instructor who receives it (ADR-034). The Monthly Report printouts print the full LRN, still with no names; the screens stay masked (ADR-044). A printout about one student shows the full LRN (ADR-040).

Full detail: Frontend Context Brief, Section 3.

**Staff patients (ADR-043):** lists show a staff member's **Staff No.** (`STF-0001`) where a student's masked LRN would be, never the name; the Staff Profile, Visit Details and Incident Report show the name.

**Audit Log and staff records (ADR-038, ADR-043; added Saturday, November 07, 2026 — 16:23 PHT, backend counter-check C-8):** the Admin's Audit Log lists entries about staff records by **Staff No. only**, never the name, and the Admin cannot open the record from there.

**Consultation build (Saturday, November 07, 2026 — 06:37 PHT; ADR-072, ADR-073):** every role (Staff and Admin) can set up an authenticator app from the account menu and use it on Login's "Forgot password?"; the Admin's reset of a Staff password stays the fallback, and the Admin should set one up because nobody else can reset the Admin. The **Archive** page is open to Staff and the Admin, read-only for both; the Admin gets no Staff tab (ADR-043). Only Staff change the school year's dates and end or start a school year (ADR-075; the Admin reads the card and gets no button or Dashboard reminder). There is no Clinic Overview printout any more (ADR-074).

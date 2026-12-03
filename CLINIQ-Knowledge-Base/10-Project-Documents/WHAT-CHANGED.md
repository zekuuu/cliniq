# What changed

## Thursday, December 03, 2026 — 09:28 PHT · Screenshot retake documentation

### Project Plan screenshots

🔵 **Figures 6–38 (34 screenshot images; Figure 38 is used twice).** Replaced every Project Plan screenshot asset with the matching December 3 capture; Figure 21 now uses screen 35 (Visit Detail action menu), replacing the removed screen 16 referral capture. The screenshot scope, generated DemoSchoolSeeder data, Demo Clinician and Demo Admin names, capture date, and frozen December 2, 2026, 13:00 clock are recorded in the marked screenshot-introduction edit in 10-system-design.md. Because: the screenshots were retaken after interface changes and ADR-104.

### SRS

No screenshot figures were changed; its component-interconnections image is an architecture diagram, not a screen capture.
Last updated: Thursday, December 03, 2026 — 07:47 PHT · feat/remove-pe-referral-screen plus uncommitted changes

## Thursday, December 03, 2026 — 07:47 PHT (amended Thursday, December 03, 2026 — 08:07 PHT) · feat/remove-pe-referral-screen plus uncommitted changes

### Project Plan

**06 · Scope (p. 11)**. Because: ADR-104 and Scope.md remove the active PE referral flow.

> - Clinic visit monitoring (daily logging, symptoms, treatment with medicines from inventory, ~~$\textcolor{red}{\text{excuse letters, PE/Sports referrals, and follow-ups}}$~~ **$\textcolor{green}{\text{excuse letters and follow-ups}}$**).

🔵 **07 · Figure 1 external interface (p. 13).** PE arrow now shows the clinician sending a printed Sports Report; the PE node names report requests. Because: ADR-104 removes CLINIQ referral logging while ADR-034 keeps Sports Reports. The Mermaid source and image were updated.

**07 · Table 1 PE/Sports Department (p. 13)**. Because: ADR-104 removes CLINIQ logging but does not change the school's real-world injury referral practice.

> <tr><td>PE/Sports Department</td><td>
>
> Source of injury referrals ~~$\textcolor{red}{\text{that the Staff log.}}$~~ **$\textcolor{green}{\text{for the clinic.}}$** Requests a printed Sports Report. Has no system account.
>
> </td></tr>

**10 · FR-04 (p. 25)**. Because: ADR-104 and Functional-Requirements.md retain Visits and excuse letters without a dedicated referral feature.

> <tr><td>FR-04</td><td>
>
> <b> ~~$\textcolor{red}{\text{Visits, excuse letters, and referrals.}}$~~ **$\textcolor{green}{\text{Visits and excuse letters.}}$** </b> Log daily clinic visits with the symptoms (one main symptom and up to three extra tags), treatment, medicines and supplies taken from inventory, and the disposition. Start each form with the patient identified through a lookup by LRN or name, and present rule-based first-aid checklist prompts. Mark an erroneous entry as an error instead of deleting it, and escalate a visit to an incident when needed. ~~$\textcolor{red}{\text{Handle excuse letters with one-step approval and a warning above three days, and log PE/Sports referrals.}}$~~ **$\textcolor{green}{\text{Handle excuse letters with one-step approval and a warning above three days.}}$** Medical certificates are out of scope.
>
> </td></tr>

🔵 **10 · Figure 5 system architecture.** The data node now says 46 tables. Because: Facts-Sheet.md and ERD.md after ADR-104; the Mermaid source and image were updated.

🔵 **10 · Figure 21 (p. 37).** Replaced the PE/Sports referral screenshot and caption with a newly captured Visit Detail action menu. Because: ADR-104 removes the referral screen; Zean chose this replacement. New image: `assets/figure-21-visit-detail-action-menu.png`; removed image: `assets/figure-21-pe-sports-injury-referral.png`.

**08 · Table 4 duplicate comparison rows (pp. 19–20).** Because: the mapped Related Systems Review lists each feature once; these four rows repeat rows already present at the start of the table. Their full old text is retained here.

```diff
- <tr><td>User login / secure authentication</td><td align="center">✓</td><td align="center">✓</td><td align="center">–</td><td align="center">✓</td><td align="center">✓</td><td align="center">✓</td></tr>
- <tr><td>Role-based access control</td><td align="center">–</td><td align="center">✓</td><td align="center">–</td><td align="center">✓</td><td align="center">–</td><td align="center">✓</td></tr>
- <tr><td>Dashboard overview</td><td align="center">✓</td><td align="center">✓</td><td align="center">–</td><td align="center">✓</td><td align="center">✓</td><td align="center">✓</td></tr>
- <tr><td>Patient record management / EMR</td><td align="center">✓</td><td align="center">✓</td><td align="center">–</td><td align="center">✓</td><td align="center">✓</td><td align="center">✓</td></tr>
```

### SRS

**09 · Scope clinic visits (p. 48)**. Because: ADR-104 and Scope.md remove the dedicated referral flow.

> - **Clinic Visit Monitoring** – daily logging, symptoms, treatment with medicines and supplies taken from inventory, ~~$\textcolor{red}{\text{excuse letters, PE/Sports referrals, and follow-up handling}}$~~ **$\textcolor{green}{\text{excuse letters and follow-up handling}}$**.

**09 · Actor list (p. 51)**. Because: ADR-104 removes CLINIQ logging of physical slips; the real-world practice and Sports Report remain.

> - PE/Sports Instructor – ~~$\textcolor{red}{\text{Refers injured students on a physical referral slip (logged by the School Clinician); receives}}$~~ **$\textcolor{green}{\text{Refers injured students on a physical referral slip; receives}}$** Sports Reports the School Clinician prepares. Has no system access.

🔵 **09 · Figure 1 components and interconnections.** The PE label shows the printed Sports Report, and the arrow points from CLINIQ to the instructor through the clinician. The Mermaid source and image were updated. Because: ADR-104 and ADR-034.

**09 · Functional scope (p. 54)**. Because: ADR-104 removes the referral logging capability.

> ~~$\textcolor{red}{\text{- PE/Sports injury referral logging}}$~~

**09 · Training (p. 59)**. Because: ADR-104 removes referral processing; Sports Reports remain.

> - **Hands-on staff training** — session(s) for the School Clinician and designated clinic staff before full deployment, led by the Developer/Tester. Topics include: sign-in, password management, and account recovery; student and staff patient record encoding, duplicate detection, and incomplete-record resolution; daily visit logging and excuse letters; emergency workflow; ~~$\textcolor{red}{\text{PE/Sports referral processing and Sports Reports}}$~~ **$\textcolor{green}{\text{Sports Reports}}$**; inventory batches and stock adjustment; backup verification and basic troubleshooting.

**10 · DR-029 (p. 66)**. Because: ADR-104 removes the PE referral disposition but preserves Visits.

> <tr><td><b>DR-029</b></td><td>
>
> ~~$\textcolor{red}{\text{A visit disposition shall be one of: returned to class, resting in clinic, sent home, or referred to hospital; a PE/Sports referral disposition shall be one of: returned to class, sent home, or referred to hospital.}}$~~ **$\textcolor{green}{\text{A visit disposition shall be one of: returned to class, resting in clinic, sent home, or referred to hospital.}}$** For a staff patient, the first shall read “Returned to work”.
>
> </td></tr>

**10 · DR-041 (p. 67)**. Because: ADR-104 retires the dedicated referral data rule without renumbering IDs.

> <tr><td><b>DR-041</b></td><td>
>
> ~~$\textcolor{red}{\text{A PE/Sports referral shall record the student, the referring instructor, the activity, an injury summary, the clinical assessment, the treatment, and the disposition. A PE/Sports referral applies to students only.}}$~~ **$\textcolor{green}{\text{Retired by ADR-104: the PE/Sports referral flow was removed.}}$**
>
> </td></tr>

**10 · referral wording TBD (p. 69)**. Because: ADR-104 removes the form whose wording was pending.

> <tr><td><b>(TBD)</b></td><td>(Information needed: section values)</td></tr>

**10 · Table 1 Clinical work row (p. 66)**. Because: ADR-104 removed PE/Sports referrals; hospital referrals remain under DR-030 and FR-037.

> Student and staff records, visits, incidents, follow-ups, triage, inventory, ~~$	extcolor{red}{	ext{and referrals}}$~~ **$	extcolor{green}{	ext{and hospital referrals}}$**.

**11 · clinical care summary (p. 72)**. Because: ADR-104 removes the dedicated PE referral capability.

> Records routine visits, first-aid prompts, emergency incidents, letters, ~~$\textcolor{red}{\text{referrals, and follow-ups}}$~~ **$\textcolor{green}{\text{and follow-ups}}$** for student and staff patients. Available to the School Clinician, except where stated. Related data rules: DR-027 to DR-041.

**11 · FR-034 (p. 73)**. Because: ADR-104 retires the referral requirement without renumbering IDs.

> <tr><td><b>FR-034</b></td><td>
>
> ~~$\textcolor{red}{\text{The School Clinician shall be able to log a PE/Sports referral received from an instructor, with assessment and disposition, and to escalate it to an incident.}}$~~ **$\textcolor{green}{\text{Retired by ADR-104: the PE/Sports referral flow was removed.}}$**
>
> </td></tr>

**11 · FR-036 (p. 74)**. Because: ADR-094 (confirmed by the nurse December 01, 2026) keeps an optional `arrived_at_clinic_at`, editable in Stage 2 until approval; IncidentService.php:197–200,259 and IncidentEntryPage.tsx:427–451 implement it.

> <tr><td><b>FR-036</b></td><td>
>
> The School Clinician shall be able to save Stage 1 of an incident with the patient and main symptom, with the patient’s allergies, conditions, and contacts shown, and to return later to complete Stage 2. Stage 1 shall capture an editable event time and optional notes without entered readings. ~~$	extcolor{red}{	ext{Stage 2 shall allow optional timed readings and an event-time correction before report approval.}}$~~ **$	extcolor{green}{	ext{Stage 2 shall allow optional timed readings, an optional clinic-arrival time, and event-time and arrival-time corrections before report approval.}}$** Incident lists shall show each incident’s stage.
>
> </td></tr>


## Wednesday, December 02, 2026 — 06:30 PHT · main 057b099d

### Project Plan

**08 · Table 4 SurgiCare cloud access** (p. 19). Because: the Related Systems Review master comparison, line 262, marks SurgiCare without cloud or multi-device access.

> <table>
> <tr><td>Cloud-based / multi-device access</td><td align="center">–</td><td align="center">✓</td><td align="center">
>
> ~~$\textcolor{red}{\text{✓}}$~~**$\textcolor{green}{\text{–}}$**
>
> </td><td align="center">✓</td><td align="center">✓</td><td align="center">–</td></tr>
> </table>

**08 · Table 4 Medical Tracker school-system integration** (p. 19). Because: the Related Systems Review master comparison, line 263, marks MedTracker without this integration.

> <table>
> <tr><td>Integration with the school information system</td><td align="center">–</td><td align="center">–</td><td align="center">–</td><td align="center">✓</td><td align="center">
>
> ~~$\textcolor{red}{\text{✓}}$~~**$\textcolor{green}{\text{–}}$**
>
> </td><td align="center">–</td></tr>
> </table>

### SRS

No changes (every section audited; see the coverage table).

## Tuesday, December 01, 2026 — 20:01 PHT · main 057b099d

### Project Plan

🔵 **07 · Figure 1 External Interface** (p. 12): the Principal-to-CLINIQ arrow now describes on-screen reading and account management; a separate clinician-to-Principal arrow shows the Monthly Report PDF handoff. Because: FR-01/FR-08 in Functional-Requirements.md:10,17 and ADR-079 put PDF creation and delivery with the clinician.

**10 · FR-06 follow-up day boundaries** (p. 26). Because: FollowUpService.php:230,282–285 treats days 1–3 as Due, day 4 onward as Overdue, and closes a pending item only after more than seven days; Module-Overview.md:179,300 now says the same.

> <b>Follow-ups.</b> Manage follow-ups with Pending, Completed, Missed, and Cancelled status, without SMS or push services. Mark a follow-up ~~$\textcolor{red}{\text{overdue after three days and close it automatically after seven}}$~~**$\textcolor{green}{\text{overdue from the fourth day after its date and close it automatically once more than seven days have passed}}$**; these starting values are settings that the School Clinician ~~$\textcolor{red}{\text{confirms.}}$~~**$\textcolor{green}{\text{confirms. Staff can set how many days ahead a follow-up counts as upcoming (default 7, 1 to 30) on the Settings screen.}}$**

**10 · Table 8 Network row** (p. 29). Because: ADR-079 confines access to localhost, while ADR-102 allows outbound internet use for holiday sync.

> <table>
> <tr><td>Network</td><td>School LAN and Wi-Fi (PLDT Fiber)</td><td>
>
> ~~$\textcolor{red}{\text{Exists but is not used by CLINIQ. The Internet is optional and used only for the holiday list synchronization.}}$~~**$\textcolor{green}{\text{CLINIQ is accessed only on the clinic PC at localhost; school LAN devices cannot connect to it. The PC may use an internet connection for optional holiday list synchronization.}}$**
>
> </td></tr>
> </table>

🔵 **10 · Figure 5 System Architecture** (p. 30): Principal node now says the Principal receives the Monthly Report PDF from the clinician, and the arrow says the clinician saves and sends it. Because: FR-01/FR-08 in Functional-Requirements.md:10,17 and ADR-079 reserve printing and PDF creation to the clinician.

### SRS

**10 · DR-044 restock expiry validation** (p. 63). Because: API-Contract.md:1099 and InventoryService.php:427–446 require either a date or explicit no-expiry confirmation and refuse a supplied date in the past; SRS DR-042 already permits no-expiry batches.

> <table>
> <tr><td><b>DR-044</b></td><td>
>
> Restocking shall be a separate, manually initiated action that records a positive quantity and adds a new batch with its own received date and ~~$\textcolor{red}{\text{expiration date}}$~~**$\textcolor{green}{\text{expiration date or explicit no-expiry confirmation}}$**. **$\textcolor{green}{\text{A supplied expiration date shall not be in the past.}}$** Editing an item shall not overwrite batch dates or stock.
>
> </td></tr>
> </table>

## Tuesday, December 01, 2026 — 16:40 PHT · main 057b099d

### Project Plan

**08 · 3, deployment comparison** (p. 20). Because: Overview.md:5 and NFR-05 say core clinic work runs without public internet; ADR-102 uses internet only for holiday refresh.

> CLINIQ differs in its deployment. It runs on the clinic’s existing workstation at http://localhost ~~$\textcolor{red}{\text{without internet access}}$~~**$\textcolor{green}{\text{without needing internet for core clinic work}}$**, subscription, or new hardware, because this is the constraint under which the client operates.

**09 · 4, database version** (p. 24). Because: Facts-Sheet.md “Stack (installed versions)” and Tech-Stack.md support MariaDB 10.4 or later; Zean chose that wording over the unverified 10.11 claim.

> MariaDB ~~$\textcolor{red}{\text{10.11}}$~~**$\textcolor{green}{\text{10.4 or later}}$** (from XAMPP)

**09 · 4, scheduling technology** (p. 24). Because: Environment-Setup.md, “Scheduler on Windows”; backend/routes/console.php:93-98; ADR-103.

> ~~$\textcolor{red}{\text{Runs the daily backup without extra software.}}$~~**$\textcolor{green}{\text{Runs the backup check, holiday sync, and missed-follow-up close job. npm run scheduler:install installs the task on the clinic PC.}}$**

**09 · 4, internet in the stack comparison** (p. 24). Because: NFR-05 and ADR-102 distinguish core offline work from optional internet holiday refresh.

> The closest existing product in scope is Medical Tracker. Compared with it, the chosen stack lets CLINIQ run on the clinic computer ~~$\textcolor{red}{\text{without internet or subscription}}$~~**$\textcolor{green}{\text{without needing internet for core clinic work or a subscription}}$**.

**10 · 5.1 FR-10 Dashboard and calendar** (p. 26). Because: Functional-Requirements.md:22; Screen-Inventory.md:60; ADR-101 and ADR-102; frontend/src/features/dashboard/components/VisitCalendar.tsx and frontend/src/features/settings/SettingsPage.tsx.

> A ~~$\textcolor{red}{\text{monthly }}$~~ holiday sync keeps the holidays ~~$\textcolor{red}{\text{current}}$~~**$\textcolor{green}{\text{current (it fetches the list when the last good sync is 30 or more days old)}}$**~~$\textcolor{red}{\text{ and warns when it is stale}}$~~**$\textcolor{green}{\text{, and the calendar warns when the current year has no holidays, the last good list is stale or cannot load, or next year is missing in December}}$**. **$\textcolor{green}{\text{Both roles can sync this year and next year's holidays from Settings.}}$**

**10 · 5.2 NFR-04 offline operation** (p. 27). Because: Non-Functional-Requirements.md:14; Overview.md:5; ADR-102.

> <b>Offline operation and deployment.</b> ~~$\textcolor{red}{\text{Function fully offline, hosted on the clinic workstation and used only there at http&#58;//localhost}}$~~**$\textcolor{green}{\text{Keep core clinic work available without public internet, while an optional holiday refresh uses internet when available; host CLINIQ on the clinic workstation and use it only there at http&#58;//localhost}}$**, with Windows Firewall blocking inbound connections.

### SRS

**09 · 21.3.4 clinical judgment** (p. 50). Because: ADR-088 removed contact verification; Scope.md:17 and Module-Overview.md:86,108.

> Steps that need human judgment — the parent phone call, ~~$\textcolor{red}{\text{contact verification with the Registrar’s Office, }}$~~ printing and handwritten signing of incident reports, and confirmation of treatment dispositions remain with clinic staff.

**09 · 21.4 Registrar’s Office** (p. 51). Because: ADR-088 and Scope.md:17 retain the yearly list but remove verification of unreachable parent contacts.

> Registrar’s Office – Source of authoritative student information, including the yearly student ~~$\textcolor{red}{\text{list; consulted to verify unreachable parent contact numbers}}$~~**$\textcolor{green}{\text{list}}$**.

**09 · 21.4 internet use** (p. 52). Because: ADR-102; backend/routes/console.php:98; SettingsPage.tsx.

> The only use of the internet is ~~$\textcolor{red}{\text{an optional monthly refresh of the holiday list}}$~~**$\textcolor{green}{\text{an automatic refresh when the last good holiday list is 30 days old, or a manual sync from Settings}}$**.

**09 · 21.5 Settings item** (p. 53). Because: Screen-Inventory.md:60; ADR-102; SettingsPage.tsx.

> - **$\textcolor{green}{\text{Settings page: idle sign-out minutes and the follow-up and expiry warning periods (Staff edit, Admin reads); the daily backup time and the sign-out backup switch (both roles edit); holiday sync status and Sync holidays now (both roles)}}$**

**09 · 21.5 Activity Calendar item** (p. 54). Because: ADR-102; backend/routes/console.php:98; Screen-Inventory.md:60.

> - Read-only Philippine holidays with ~~$\textcolor{red}{\text{a monthly refresh that needs internet}}$~~**$\textcolor{green}{\text{an automatic refresh when the last good list is 30 days old, plus a manual Settings sync for both roles}}$**

**09 · 21.5 Backup item** (p. 54). Because: ADR-099 permits turning the sign-out backup off in Settings; SRS DR-081.

> - ~~$\textcolor{red}{\text{Daily,}}$~~**$\textcolor{green}{\text{Daily (at a time set on Settings, caught up if missed),}}$** ~~$\textcolor{red}{\text{sign-out,}}$~~**$\textcolor{green}{\text{sign-out (when enabled on Settings),}}$** and manual backups to local locations

**09 · 21.8 internet dependency** (p. 57). Because: ADR-102; the manual Settings sync and automatic fetch share the configured source.

> - An internet connection is depended on only for ~~$\textcolor{red}{\text{the monthly holiday-list refresh}}$~~**$\textcolor{green}{\text{automatic or manual holiday-list refresh}}$**.

**10 · DR-032 follow-up reason** (p. 62). Because: backend/app/Shared/FollowUps/FollowUpService.php:137-151; Module-Overview.md:183.

> A manual change to ~~$\textcolor{red}{\text{Missed or Cancelled shall require a reason}}$~~**$\textcolor{green}{\text{Cancelled shall require a reason; Missed may include one}}$**. A pending follow-up shall be ~~$\textcolor{red}{\text{overdue 3 days after its date}}$~~**$\textcolor{green}{\text{overdue from the fourth day after its date}}$**, and a scheduled job shall close it automatically as Missed ~~$\textcolor{red}{\text{7 days after its date}}$~~**$\textcolor{green}{\text{more than 7 days after its date}}$**.

**10 · DR-049 editable starting values** (p. 64). Because: SRS BR-020, Module-Overview.md and Screen-Inventory.md distinguish Settings controls from values an IT provider can change in the database.

> **$\textcolor{green}{\text{Staff may edit idle sign-out minutes, the upcoming follow-up window (1–30 days, default 7), and the approaching inventory-expiry window (1–180 days, default 30) on Settings; the Admin may view them. Both roles may edit the daily backup time and the sign-out backup switch on Settings. School-year dates remain editable on Archive; other starting values are not editable on Settings.}}$**

**10 · DR-050 holiday sync** (p. 64). Because: ADR-101/102; backend/routes/console.php:98; API-Contract.md:879-889; VisitCalendar.tsx.

> The holiday list shall be refreshed ~~$\textcolor{red}{\text{monthly }}$~~ by a scheduled job that needs internet ~~$\textcolor{red}{\text{access}}$~~**$\textcolor{green}{\text{access; it runs hourly from 7:00 to 17:00 and fetches the list when the last good refresh is 30 or more days old}}$**. If a refresh fails, the system shall keep the last good list. The system shall warn when ~~$\textcolor{red}{\text{the last good refresh is older than 45 days, or when next year’s list is missing in December}}$~~**$\textcolor{green}{\text{no holidays are loaded for the current year, the last good refresh is older than the configured stale period (45 days at the start), next year has no holidays in December, or the holiday list cannot be loaded}}$**. **$\textcolor{green}{\text{Both roles may force a sync of this year and next from Settings, limited to one request per person per 30 seconds. A second sync is refused while one is running.}}$**

**10 · DR-092 request limits** (p. 66). Because: API-Contract.md:125 and the named holiday-sync limiter in ADR-102.

> **$\textcolor{green}{\text{The system shall limit request rates: sign-in to 10 a minute per address, password recovery to 5 a minute per username, and general API requests to 120 a minute per user, with lower limits for keep-alive (60 per minute), manual backup (6 per minute), and manual holiday sync (one per 30 seconds per user), answering “Too many requests” with the seconds to wait.}}$**

**10 · Table 1 Backup, Admin cell** (p. 66). Because: ADR-101; Role-Permission-Matrix.md:24; backend/routes/api.php:143-145.

> Status, history, run, ~~$\textcolor{red}{\text{verify, and manage locations}}$~~**$\textcolor{green}{\text{verify; locations are read-only}}$**.

**10 · Table 1 Settings, Staff cell** (p. 66). Because: Screen-Inventory.md:60; ADR-102.

> Reads and changes the idle sign-out minutes of each ~~$\textcolor{red}{\text{role}}$~~**$\textcolor{green}{\text{role, the upcoming follow-up window, the supply expiry warning, the daily backup time, and the sign-out backup switch, and may sync holidays from Settings}}$**.

**10 · Table 1 Settings, Admin cell** (p. 66). Because: Screen-Inventory.md:60; ADR-102.

> Reads ~~$\textcolor{red}{\text{the idle sign-out minutes}}$~~**$\textcolor{green}{\text{these settings, changes the daily backup time and the sign-out backup switch, and may sync holidays from Settings}}$**.

**11 · FR-053 holiday sync** (p. 74). Because: ADR-102; API-Contract.md:879-889; Screen-Inventory.md:60.

> The system shall refresh the holiday list as described in DR-050 and shall show the warnings described there to ~~$\textcolor{red}{\text{the School Clinician}}$~~**$\textcolor{green}{\text{both roles}}$**. **$\textcolor{green}{\text{Both roles shall be able to see the holiday sync status and sync this year and next from Settings, subject to one request per person per 30 seconds.}}$**

**11 · FR-058 backup concurrency** (p. 75). Because: ADR-102 backup-lock follow-up; API-Contract.md:933; BackupService.php.

> The system shall run ~~$\textcolor{red}{\text{a daily backup, a backup at sign-out,}}$~~**$\textcolor{green}{\text{a daily backup at the time set on Settings (16:00 at the start), catching up a missed one when the workstation starts, a backup at sign-out unless it is switched off on Settings,}}$** and a manual backup to every enabled location. **$\textcolor{green}{\text{A second manual backup shall be refused while a backup is already running.}}$**

**11 · NFR-016 internet availability** (p. 78). Because: Non-Functional-Requirements.md:14; ADR-102.

> Availability: core work shall be available on the clinic workstation without public internet. The only function that needs internet is ~~$\textcolor{red}{\text{the monthly holiday-list refresh}}$~~**$\textcolor{green}{\text{an automatic holiday-list refresh when the last good list is 30 days old, or a manual sync from Settings}}$**.

**11 · BR-004 both-role actions** (p. 79). Because: Role-Permission-Matrix.md:25; ADR-102; SettingsPage.tsx.

> Both roles can add, edit, and delete school events, run and verify backups, ~~$\textcolor{red}{\text{manage backup locations, }}$~~**$\textcolor{green}{\text{change the backup time and the sign-out backup switch, sync holidays from Settings,}}$** and change their own password and authenticator settings.

## Monday, November 30, 2026 — 21:02 PHT · main 8439fbcc

A delta check at 20:41 PHT found no change (no code change since 19:06; see [Project-Docs-Audit-2026-11-30/NOTES.md](../08-Logs/Project-Docs-Audit-2026-11-30/NOTES.md)). Then Zean settled an open item: backup locations are managed by Staff only.

### Project Plan

**10 · 5.1 FR-01 Accounts and roles** (p. 25). Because: ADR-052 item 1 and its dated note of Monday, November 30, 2026 (Zean: backup locations are Staff only); Role-Permission-Matrix (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only).

> The Admin/Principal reads the dashboard, reports, student profiles, incident records, ~~$\textcolor{red}{\text{and }}$~~ the audit log, **$\textcolor{green}{\text{the Archive, and Settings (where both roles change the backup time and the sign-out backup switch),}}$** maintains calendar events and accounts, ~~$\textcolor{red}{\text{has full Backup Verification,}}$~~**$\textcolor{green}{\text{runs and verifies backups (Staff manage the backup locations),}}$** and never prints.

### SRS

**10 · DR-083 backup locations** (p. 69). Because: ADR-052 item 1 and its dated note of Monday, November 30, 2026 (Zean: backup locations are Staff only); Role-Permission-Matrix (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only).

> ~~$\textcolor{red}{\text{Either role}}$~~**$\textcolor{green}{\text{The School Clinician}}$** shall be able to choose a folder with a drive/folder picker, add locations, and enable or disable ~~$\textcolor{red}{\text{them.}}$~~**$\textcolor{green}{\text{them; the Admin shall see the locations read-only.}}$** An existing location shall not be edited; to replace it, a new location shall be added and the old one disabled, and at least one location shall remain enabled.

**11 · FR-061 backup locations** (p. 76). Because: ADR-052 item 1 and its dated note of Monday, November 30, 2026 (Zean: backup locations are Staff only); Role-Permission-Matrix (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only).

> The School Clinician ~~$\textcolor{red}{\text{and the Admin }}$~~ shall be able to add backup locations and enable or disable them. **$\textcolor{green}{\text{The Admin shall see the locations read-only.}}$** The system shall refuse to edit an existing location and shall refuse to disable the last enabled location.

**11 · BR-002 School Clinician only** (p. 79). Because: ADR-052 item 1 and its dated note of Monday, November 30, 2026 (Zean: backup locations are Staff only); Role-Permission-Matrix (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only).

> Only the School Clinician performs clinical work, manages staff patient records, creates Sports Reports, manages inventory, **$\textcolor{green}{\text{manages backup locations,}}$** approves and prints clinic documents, changes the idle sign-out ~~$\textcolor{red}{\text{minutes}}$~~**$\textcolor{green}{\text{minutes and the two warning periods}}$**, and prints the filtered Audit Log.

**11 · BR-004 both roles** (p. 79). Because: ADR-052 item 1 and its dated note of Monday, November 30, 2026 (Zean: backup locations are Staff only); Role-Permission-Matrix (Admin: status, back up now); `BackupLocationsPanel.tsx` (`canManage` is Staff only).

> Both roles can add, edit, and delete school events, run and verify backups, ~~$\textcolor{red}{\text{manage backup locations, }}$~~**$\textcolor{green}{\text{change the backup time and the sign-out backup switch,}}$** and change their own password and authenticator settings.

## Monday, November 30, 2026 — 19:06 PHT · main 182bb23d

### Project Plan

**06 · 1.4 Scope, user management** (p. 11). Because: ADR-099 (the backup time is a setting on the Settings page); Screen-Inventory #42 ("Automatic backup" card); Module-Overview, Clinic settings.

> - User management with sign-in and two roles (Staff, and Admin/Principal, who also manages accounts), a settings screen for idle sign-out ~~$\textcolor{red}{\text{times}}$~~**$\textcolor{green}{\text{times, warning periods and the automatic backup time, password recovery with an authenticator app}}$**, and a Report an issue window on every screen.

**10 · 5.1 FR-01 Accounts and roles** (p. 25). Because: ADR-099 item 3 (both roles change the backup time and the sign-out backup, an exception to ADR-091); User-Roles-and-Permissions (Admin row); `routes/api.php` `settings/backup` for both roles.

> The Admin/Principal reads the dashboard, reports, student profiles, incident records, ~~$\textcolor{red}{\text{and }}$~~ the audit log, **$\textcolor{green}{\text{the Archive, and Settings (where both roles change the backup time and the sign-out backup switch),}}$** maintains calendar events and accounts, has full Backup Verification, and never prints.

**10 · 5.1 FR-02 Student and staff records** (p. 25). Because: ADR-047 and ADR-051 dated notes of Saturday, November 28, 2026 (only checked students are archived); Functional-Requirements FR-02; Screen-Inventory #9d; `StudentImportService.php`.

> Import the registrar’s yearly student list (which sets grade and section) and the staff list through a preview, keep incomplete records in a review queue, and ~~$\textcolor{red}{\text{archive students missing from the new list after a review.}}$~~**$\textcolor{green}{\text{list the students missing from the new list for review, archiving only the ones the clinician checks. A visit or incident keeps the grade and section the student had when it was saved.}}$**

**10 · 5.1 FR-09 Privacy display** (p. 26). Because: ADR-100 (screens show "First M. Last"; printouts, profile headings and forms the full name); Functional-Requirements FR-10.

> Show full identifiers on single-student screens and printouts, and allow full-LRN printouts for Staff only. **$\textcolor{green}{\text{On screens the middle name shows as an initial; printouts, the profile heading and forms show the full name.}}$**

**10 · 5.1 FR-11 Backup** (p. 26). Because: ADR-098 items 1 to 5 (catch-up, 16:00, next-backup line, scheduler and drive warnings); ADR-099 items 1 to 3 (time and sign-out switch are settings); Functional-Requirements FR-14; `routes/console.php` (`cliniq:backup --if-due` every minute).

> Run daily automated backups **$\textcolor{green}{\text{at 16:00 by default (a time both roles can change in Settings), catching up a missed one when the PC starts,}}$** to the internal and external locations chosen by the School Clinician, and run a backup at sign-out **$\textcolor{green}{\text{unless it is turned off in Settings}}$**. Show a status indicator, offer Back up now and ~~$\textcolor{red}{\text{Verify latest backup}}$~~**$\textcolor{green}{\text{Mark as Verified (for the latest backup)}}$** actions, ~~$\textcolor{red}{\text{and warn}}$~~**$\textcolor{green}{\text{show the next automatic backup, and warn}}$** when the last good backup is older than 48 ~~$\textcolor{red}{\text{hours.}}$~~**$\textcolor{green}{\text{hours, when automatic backups are not running, or when a drive has no successful backup within 48 hours.}}$**

**10 · 5.2 NFR-05 Backup and recovery** (p. 27–28). Because: ADR-099 item 4 (GFS rotation replaces the latest 60 per location; its Consequences name NFR-05); Non-Functional-Requirements NFR-10; `BackupRetention.php`.

> <b>Backup and recovery.</b> Keep ~~$\textcolor{red}{\text{the latest 60 daily backups}}$~~**$\textcolor{green}{\text{backups on a rotation (every backup of the last 2 days, then daily for 30 days, weekly for 12 weeks, and monthly for 12 months)}}$** per location, warn after 48 hours without a good backup, provide a guided recovery checklist, and require at least one location on a drive kept away from the clinic room.

### SRS

**09 · 21.5 item 1, Settings page** (p. 53). Because: ADR-099 item 3; Screen-Inventory #42; `routes/api.php` `settings/backup` (both roles).

> - **$\textcolor{green}{\text{Settings page: idle sign-out minutes and the follow-up and expiry warning periods (Staff edit, Admin reads); the daily backup time and the sign-out backup switch (both roles edit)}}$**

**09 · 21.5 item 12, backups** (p. 54). Because: ADR-098 item 1 (catch-up), ADR-099 item 1 (the time is a setting).

> - ~~$\textcolor{red}{\text{Daily,}}$~~**$\textcolor{green}{\text{Daily (at a time set on Settings, caught up if missed),}}$** sign-out, and manual backups to local locations

**09 · 21.8 Dependencies, scheduled jobs** (p. 57). Because: Facts sheet "Scheduled jobs" (`cliniq:backup --if-due` every minute; the backup is at 16:00, not at night); ADR-098.

> - **$\textcolor{green}{\text{Windows Task Scheduler on the clinic workstation is depended on to run the three scheduled jobs: closing missed follow-ups, the daily backup check (every minute) and the holiday sync.}}$**

**10 · DR-011 student name** (p. 59). Because: ADR-100 items 1 to 3; Module-Overview (names); API-Contract (`displayName` beside `fullName`).

> A student’s name shall be stored as a first name (maximum 50 characters), a last name (maximum 50 characters), and an optional middle name (maximum 40 characters); the display name shall be derived from these parts. **$\textcolor{green}{\text{On screens the middle name shall show as an initial (First M. Last); printouts, the Student and Staff Profile headings, forms, and search shall keep the full name.}}$** A correction to a name shall require a reason.

**10 · DR-049 settings** (p. 63). Because: ADR-099 item 3; API-Contract `GET/PUT /api/settings/backup` (Staff and Admin).

> Starting values (frequent visitor, cluster alert, follow-up windows, near-expiry window, top symptoms, vital-sign ranges, and similar) shall be stored as settings. ~~$\textcolor{red}{\text{Only the idle sign-out minutes have a Settings screen; the other values are changed in the database by the developer or the IT provider.}}$~~**$\textcolor{green}{\text{Staff may edit idle sign-out minutes, the upcoming follow-up window (1–30 days, default 7), and the approaching inventory-expiry window (1–180 days, default 30) on Settings; the Admin may view them. Both roles may edit the daily backup time and the sign-out backup switch on Settings. School-year dates remain editable on Archive; clinical and security limits remain fixed.}}$**

**10 · Table 1, Settings row (both cells)** (p. 66). Because: ADR-099 item 3; User-Roles-and-Permissions (Admin row).

> Reads and changes the idle sign-out minutes of each ~~$\textcolor{red}{\text{role}}$~~**$\textcolor{green}{\text{role, the upcoming follow-up window, the supply expiry warning, the daily backup time, and the sign-out backup switch}}$**. | Reads ~~$\textcolor{red}{\text{the idle sign-out minutes}}$~~**$\textcolor{green}{\text{these settings, and changes the daily backup time and the sign-out backup switch}}$**.

**10 · DR-079 backup rotation** (p. 68). Because: ADR-099 item 4 (GFS replaces the latest 60); Non-Functional-Requirements NFR-10; API-Contract (`keepLast` removed).

> Backups shall be rotated ~~$\textcolor{red}{\text{to the latest 60 copies per enabled backup location}}$~~**$\textcolor{green}{\text{per enabled backup location: every backup of the last 2 days shall be kept, then the newest backup of each day for 30 days, of each week for 12 weeks, and of each month for 12 months}}$**; older copies shall be rotated out automatically.

**10 · DR-081 backup runs** (p. 68). Because: ADR-098 item 1 (catch-up), ADR-099 items 1 and 2 (time and sign-out switch); Facts sheet "Scheduled jobs".

> The system shall run an automated backup once ~~$\textcolor{red}{\text{daily, and shall also back up at sign-out and}}$~~**$\textcolor{green}{\text{daily at the backup time set on the Settings screen (16:00 at the start), running a missed backup within a minute of the workstation starting, and shall also back up at sign-out (unless switched off on Settings) and}}$** on a manual “Back up now” action.

**10 · DR-084 backup warnings** (p. 69). Because: ADR-098 items 2 to 4; Screen-Inventory #32.

> It shall warn of the latest failure, of no successful backup, ~~$\textcolor{red}{\text{and of a successful backup older than 48 hours.}}$~~**$\textcolor{green}{\text{of a successful backup older than 48 hours, of automatic backups not running, and of an enabled location with no successful backup within 48 hours; it shall show the next automatic backup.}}$**

**11 · FR-008 Settings screen** (p. 71). Because: ADR-099 item 3; Screen-Inventory #42.

> The School Clinician shall be able to view and change the idle sign-out minutes of each ~~$\textcolor{red}{\text{role}}$~~**$\textcolor{green}{\text{role, the upcoming follow-up window, and the supply expiry warning}}$** on the Settings screen, and the Admin shall be able to view them. **$\textcolor{green}{\text{Both roles shall be able to change the daily backup time and whether a backup runs at sign-out on the same screen.}}$** The system shall refuse a value outside the allowed range.

**11 · FR-058 backup runs** (p. 76). Because: ADR-098 item 1, ADR-099 items 1 and 2.

> The system shall run ~~$\textcolor{red}{\text{a daily backup, a backup at sign-out,}}$~~**$\textcolor{green}{\text{a daily backup at the time set on Settings (16:00 at the start), catching up a missed one when the workstation starts, a backup at sign-out unless it is switched off on Settings,}}$** and a manual backup to every enabled location.

**11 · FR-059 backup warnings** (p. 76). Because: ADR-098 items 2 to 4.

> The system shall warn of the latest failure, of no successful backup, ~~$\textcolor{red}{\text{and of a successful backup older than 48 hours.}}$~~**$\textcolor{green}{\text{of a successful backup older than 48 hours, of automatic backups not running, and of a location with no successful backup within 48 hours, and shall show when the next automatic backup is due.}}$**

**11 · BR-004 both roles** (p. 79). Because: ADR-099 item 3.

> Both roles can add, edit, and delete school events, run and verify backups, manage backup locations, **$\textcolor{green}{\text{change the backup time and the sign-out backup switch,}}$** and change their own password and authenticator settings.

**11 · BR-028 backup rotation** (p. 81). Because: ADR-099 item 4.

> Backups rotate ~~$\textcolor{red}{\text{to the latest 60 copies per enabled location.}}$~~**$\textcolor{green}{\text{per enabled location: every backup of 2 days, then daily for 30 days, weekly for 12 weeks, and monthly for 12 months.}}$**

## Saturday, November 28, 2026 — 21:42 PHT · feat/session-stability 960db50c plus uncommitted changes

### Project Plan

**06 · 1.3 Objective 4** (p. 10). Because: ADR-050; Module-Overview (Dashboard: the possible-cluster alert is clinician only); DashboardPage.tsx.

> 4. Provide the school administration with a self-service clinic overview that shows visit and incident counts, pending records, recurring complaints, ~~$\textcolor{red}{\text{a possible-cluster alert, }}$~~ frequent-visitor warnings, and an activity calendar.

**06 · 1.4 Scope, user management** (p. 11). Because: ADR-078, ADR-091 (Settings warning periods); ADR-073 (authenticator recovery); Module-Overview, Password Management.

> - User management with sign-in and two roles (Staff, and Admin/Principal, who also manages accounts), a settings screen for idle sign-out ~~$\textcolor{red}{\text{times}}$~~**$\textcolor{green}{\text{times and warning periods, password recovery with an authenticator app}}$**, and a Report an issue window on every screen.

**06 · 1.4 Scope, student records** (p. 11). Because: ADR-088 (contact verification removed); Module-Overview, Contact Information Management.

> - Student records (encoding, medical history, allergies, ~~$\textcolor{red}{\text{contact validation}}$~~**$\textcolor{green}{\text{emergency contacts}}$**, yearly list import, incomplete-record review, and archiving) and staff patients (teachers and school employees, with a staff list import).

**07 · Table 1, MCA Administration / Principal** (p. 12). Because: Module-Overview (calendar events for both roles, ADR-042; Backup with the same abilities for both, ADR-037); Facts sheet routes /calendar and /backup (Both).

> Sponsor of the digitalization effort. The Admin account is used at the clinic workstation, often with the Principal present, to read the dashboard, reports, student profiles, and incident reports on ~~$\textcolor{red}{\text{screen and}}$~~**$\textcolor{green}{\text{screen,}}$** to manage ~~$\textcolor{red}{\text{accounts}}$~~**$\textcolor{green}{\text{accounts, to add school events to the activity calendar, and to run and check backups}}$**. The Admin account does not print. The Principal receives the Monthly Report as a PDF from the School Clinician.

🔵 **07 · Figure 1, Principal edge** (p. 12). Because: Module-Overview (User Management: the Admin manages every account, ADR-033); Table 1 Admin row. Figure 1: the Principal's link now reads "reads on screen, manages accounts; Monthly Report (PDF)" instead of "view only".

**08 · 3.3 Table 4, column headings** (p. 18). Because: CLINIQ_Review_of_Related_Systems.md master feature table (lines 242-272): each column's ticks match these five systems, the ones reviewed in 3.2 (SEAIT is not reviewed).

> ~~$\textcolor{red}{\text{SEAIT}}$~~**$\textcolor{green}{\text{E-Konsulta}}$** | ~~$\textcolor{red}{\text{E-Konsulta}}$~~**$\textcolor{green}{\text{ClinicSync}}$** | ~~$\textcolor{red}{\text{ClinicSync}}$~~**$\textcolor{green}{\text{EduHealth}}$** | ~~$\textcolor{red}{\text{EduHealth}}$~~**$\textcolor{green}{\text{Medical Tracker}}$**

**09 · 4.1 Testing methods** (p. 22). Because: Test-Strategy.md (load test on a fictional 900-student school, response-time budgets on Apache).

> Every iteration includes unit tests of new logic, regression tests of earlier modules, and functional checks before the review session. The frontend uses Vitest and React Testing Library, the backend uses Pest, and database constraint tests verify the schema rules. Integration testing, usability testing, and UAT follow after the modules are ~~$\textcolor{red}{\text{connected.}}$~~**$\textcolor{green}{\text{connected. A load test on a fictional school of 900 students checks response-time budgets under Apache, as on the clinic workstation.}}$** The project is assessed through four measures:

**09 · Table 5, Frontend** (p. 23). Because: Tech-Stack.md (Sonner, ADR-083); Facts sheet (sonner 2.0.8).

> React 19, TypeScript 6, Vite 8, ~~$\textcolor{red}{\text{and }}$~~ Tailwind CSS ~~$\textcolor{red}{\text{4}}$~~**$\textcolor{green}{\text{4, and Sonner for action messages}}$**

**09 · Table 5, Routing and data** (p. 23). Because: Tech-Stack.md (TanStack Query, ADR-082); ADR-080; frontend/src/lib/api/mode.ts.

> React Router ~~$\textcolor{red}{\text{7 and}}$~~**$\textcolor{green}{\text{7,}}$** a promise-based data hook with feature-level API ~~$\textcolor{red}{\text{files}}$~~**$\textcolor{green}{\text{files, and TanStack Query 5 for the long server-paged lists}}$** | Provides path-based screens with one role-guarded route table. The same ~~$\textcolor{red}{\text{hook later switches}}$~~**$\textcolor{green}{\text{API files switch}}$** ~~$\textcolor{red}{\text{from}}$~~**$\textcolor{green}{\text{between}}$** sample data ~~$\textcolor{red}{\text{to}}$~~**$\textcolor{green}{\text{and}}$** the real API.

**10 · FR-01** (p. 25). Because: Screen-Inventory #3 (Archive) and #42 (Settings); Facts sheet routes /archive and /settings (Both).

> <b>Accounts and roles.</b> Provide role-based sign-in, account management, self-service profiles, and a Report an issue window on every screen for both roles. Staff have full read and write access. The Admin/Principal reads the dashboard, reports, student profiles, incident records, ~~$\textcolor{red}{\text{and }}$~~ the audit log, **$\textcolor{green}{\text{the Archive, and Settings,}}$** maintains calendar events and accounts, has full Backup Verification, and never prints. PE/Sports Instructors have no account.

**10 · FR-02** (p. 25). Because: StudentService.php (the LRN is locked once the record is saved); Functional-Requirements FR-02 and ADR-047 (a visit or incident keeps the grade and section of its date).

> <b>Student and staff records.</b> Support student record encoding with duplicate detection and mandatory fields; lock the LRN once ~~$\textcolor{red}{\text{it is used}}$~~**$\textcolor{green}{\text{the record is saved}}$** and require a reason to correct a name. Record teachers and school employees as clinic patients identified by a Staff No. Import the registrar’s yearly student list (which sets grade and section) and the staff list through a preview, keep incomplete records in a review queue, and archive students missing from the new list after a ~~$\textcolor{red}{\text{review.}}$~~**$\textcolor{green}{\text{review. A visit or incident keeps the grade and section the student had when it was saved.}}$** The registrar’s file format and the school’s privacy agreement are still pending.

**10 · FR-04** (p. 25). Because: Functional-Requirements FR-04; ADR-053 and ADR-070 (one main symptom and up to three extra tags).

> <b>Visits, excuse letters, and referrals.</b> Log daily clinic visits with the ~~$\textcolor{red}{\text{complaint}}$~~**$\textcolor{green}{\text{symptoms (one main symptom and up to three extra tags)}}$**, treatment, medicines and supplies taken from inventory, and the disposition. Start each form with the patient identified through a lookup by LRN or name, and present rule-based first-aid checklist prompts. Mark an erroneous entry as an error instead of deleting it, and escalate a visit to an incident when needed. Handle excuse letters with one-step approval and a warning above three days, and log PE/Sports referrals. Medical certificates are out of scope.

**10 · FR-06** (p. 26). Because: ADR-091 (Settings: upcoming follow-up window, default 7 days, 1 to 30); Screen-Inventory #42.

> <b>Follow-ups.</b> Manage follow-ups with Pending, Completed, Missed, and Cancelled status, without SMS or push services. Mark a follow-up overdue after three days and close it automatically after seven; these starting values are settings that the School Clinician ~~$\textcolor{red}{\text{confirms.}}$~~**$\textcolor{green}{\text{confirms. Staff can set how many days ahead a follow-up counts as upcoming (default 7, 1 to 30) on the Settings screen.}}$**

**10 · FR-07** (p. 26). Because: ADR-091 (Settings: near-expiry warning, default 30 days, 1 to 180); Screen-Inventory #42.

> <b>Inventory.</b> Deduct medicines and supplies from received batches, earliest-expiring first, with low-stock and near-expiry alerts and explicit disposal of expired stock. Refuse a dispense beyond the usable stock; lock the medicines of a completed incident; add a new batch on restock; and flag a large write-off. Suggest items tagged for the selected symptom first, without blocking other ~~$\textcolor{red}{\text{items.}}$~~**$\textcolor{green}{\text{items. The near-expiry alert starts 30 days before expiry, a setting Staff can change (1 to 180 days).}}$**

**10 · FR-09** (p. 26). Because: Functional-Requirements FR-10; Module-Overview display-privacy rule (the Student List shows names).

> <b>Privacy display.</b> Show only the masked LRN (last four digits), never a name, on multi-student **$\textcolor{green}{\text{activity}}$** lists and ~~$\textcolor{red}{\text{dashboards}}$~~**$\textcolor{green}{\text{dashboards (visit and incident logs, frequent-visitor flags); the student masterlist shows names}}$**. Show full identifiers on single-student screens and printouts, and allow full-LRN printouts for Staff only.

**10 · FR-10** (p. 26). Because: ADR-050; Module-Overview, Dashboard (the possible-cluster alert is for the clinician only); holiday sync: routes/console.php (hourly 7:00 to 18:00); CalendarService.php (30 days); VisitCalendar.tsx (warns when the current year has no holidays or the list cannot be loaded); SRS DR-050.

> <b>Dashboard and calendar.</b> Provide a clinic dashboard with Overview and Trends views (counts, pending records, health trends, a possible-cluster ~~$\textcolor{red}{\text{alert}}$~~**$\textcolor{green}{\text{alert (Staff only)}}$**, frequent-visitor warnings, and due follow-ups) and a separate activity calendar with school events added by Staff and Admin and national holidays. A ~~$\textcolor{red}{\text{monthly }}$~~ holiday sync keeps the holidays ~~$\textcolor{red}{\text{current}}$~~**$\textcolor{green}{\text{current (it fetches the list when the last good sync is 30 or more days old)}}$**~~$\textcolor{red}{\text{ and warns when it is stale}}$~~**$\textcolor{green}{\text{, and the calendar warns when the current year has no holidays or the list cannot be loaded}}$**. The starting alert values are a frequent visitor at three visits in 14 days and a possible cluster of three students with the same complaint and grade within three days; the School Clinician confirms these values.

**10 · FR-11** (p. 26). Because: BackupStatusPage.tsx ("Mark as Verified"); Functional-Requirements FR-24 and Module-Overview (locations are never edited or deleted).

> <b>Backup.</b> Run daily automated backups to the internal and external locations chosen by the School Clinician, and run a backup at sign-out. Show a status indicator, offer Back up now and ~~$\textcolor{red}{\text{Verify latest backup}}$~~**$\textcolor{green}{\text{Mark as Verified (for the latest backup)}}$** actions, and warn when the last good backup is older than 48 hours. The School Clinician can add and disable backup locations but never **$\textcolor{green}{\text{edit or}}$** delete them, and the system creates the backup folders in each location automatically.

**10 · FR-12** (p. 27). Because: Functional-Requirements FR-15; Module-Overview, Audit Trail (record changes; opened incident reports, ADR-048).

> <b>Audit log.</b> Record every sign-in, submission, approval, print, **$\textcolor{green}{\text{record change,}}$** and opened ~~$\textcolor{red}{\text{profile}}$~~**$\textcolor{green}{\text{profile or incident report}}$** in an append-only audit log that both roles can view read-only. Log summaries name the fields and never the values.

**10 · FR-13** (p. 27). Because: Functional-Requirements FR-17 and FR-18; ADR-078 (two-minute warning); Facts sheet idle rows.

> <b>Sign-in security and recovery.</b> Apply sign-in lockout and 7-day ~~$\textcolor{red}{\text{sessions}}$~~**$\textcolor{green}{\text{sessions, and make a new or reset account change its password first}}$**. Support authenticator-based password recovery, with authenticator setup, disabling, and recovery codes in the account menu. Sign out idle users per role after a **$\textcolor{green}{\text{two-minute}}$** warning; the idle times are settings that Staff change (default 60 minutes for Staff and 30 minutes for Admin, each between 10 and 240 minutes).

**10 · NFR-05** (p. 27). Because: BackupService.php prune() keeps the latest backup_keep_last of every backup (daily, sign-out, manual); SRS DR-079.

> <b>Backup and recovery.</b> Keep the latest 60 ~~$\textcolor{red}{\text{daily backups}}$~~**$\textcolor{green}{\text{backups}}$** per location, warn after 48 hours without a good backup, provide a guided recovery checklist, and require at least one location on a drive kept away from the clinic room. The system makes no cloud copy.

**10 · Table 8, Clinic workstation** (p. 28). Because: Deployment-Diagram.md (not yet installed on the clinic PC); Project Plan 6 WBS 16.3 Not started.

> Acts as both the application server and the database server. The planned minimum is an Intel Core i3 or equivalent, 4 GB RAM, and 100 GB storage. The ICT Head could not recall the exact specifications, so the team ~~$\textcolor{red}{\text{checked}}$~~**$\textcolor{green}{\text{will check}}$** them at deployment.

**10 · Table 8, Software (tools)** (p. 29). Because: Facts sheet, Node.js row.

> XAMPP (Apache, PHP, and MariaDB), Composer, and Node.js ~~$\textcolor{red}{\text{22 or later}}$~~**$\textcolor{green}{\text{22.22.2 or a later 22.x, 24.15 or a later 24.x, or 26 or later}}$** (development only)

**10 · Table 8, Software (libraries)** (p. 29). Because: Tech-Stack.md; Facts sheet stack table.

> Laravel, Sanctum, React, TypeScript, Vite, **$\textcolor{green}{\text{React Router, TanStack Query,}}$** Tailwind CSS, Chart.js, **$\textcolor{green}{\text{Sonner,}}$** Vitest, Pest, and Git

**10 · Table 9, Data** (p. 29). Because: insert_product_defaults migration (Kinder and Grade 1 to Grade 12); SRS DR-091.

> Still to be collected: ~~$\textcolor{red}{\text{grade levels, }}$~~ complaint types (approved by the School Clinician), the medicine and supply list with starting stock and expiry dates, initial accounts, and the registrar’s file format.

**10 · 5.3.1 Architecture notes** (p. 30). Because: ItemsGivenField.tsx and InventoryItemPicker.tsx (the allergy match is a non-blocking browser warning); ADR-084 (the server refuses a dispense beyond stock).

> - Business rules (~~$\textcolor{red}{\text{allergy checks, }}$~~ stock deduction, **$\textcolor{green}{\text{the stock limit,}}$** and approvals) live on the server, so they cannot be bypassed from the browser. Sign-in uses Laravel Sanctum in SPA cookie mode, so the browser stores no API token.

🔵 **10 · Figure 5, DATA node** (p. 30). Because: Facts sheet (47 tables); ADR-088 dropped emergency_contact_verifications. Figure 5: the database node now reads "47 tables" instead of "48 tables".

### SRS

**09 · 21.3.1 Scope, Student Records** (p. 48). Because: ADR-088 (contact verification removed); Module-Overview, Contact Information Management.

> - **Student Records** – encoding, lookup by LRN or name, medical history, allergies, ~~$\textcolor{red}{\text{contact validation}}$~~**$\textcolor{green}{\text{ordered emergency contacts}}$**, and the annual registrar-list import.

**09 · 21.3.1 Scope, Clinic Visit Monitoring** (p. 48). Because: Scope.md; Module-Overview, Clinic Visit Monitoring (medicines and supplies given come out of inventory).

> - **Clinic Visit Monitoring** – daily logging, symptoms, ~~$\textcolor{red}{\text{treatment}}$~~**$\textcolor{green}{\text{treatment with medicines and supplies taken from inventory}}$**, excuse letters, PE/Sports referrals, and follow-up handling.

**09 · 21.3.1 Scope, deployment** (p. 49). Because: Scope.md; ADR-079 item 1 (clinic PC only, http://localhost, no LAN access).

> - Deployment on the school’s existing single workstation via ~~$\textcolor{red}{\text{XAMPP over the school’s internal network}}$~~**$\textcolor{green}{\text{XAMPP (Apache, PHP and MariaDB), used only on that computer at http&#58;//localhost}}$**.

**09 · 21.3.1 Scope, operating context** (p. 49). Because: ADR-079 items 1 and 4; User-Roles-and-Permissions (the Admin signs in at the clinic workstation).

> The system will operate on the school’s existing desktop workstation ~~$\textcolor{red}{\text{and its internal network}}$~~**$\textcolor{green}{\text{only}}$**, with School Clinician access for clinic personnel and limited, read-oriented Admin/Principal access for the School Principal and ~~$\textcolor{red}{\text{Administration}}$~~**$\textcolor{green}{\text{Administration, who sign in at the clinic workstation}}$**. Core work is available without public internet.

**09 · 21.3.2 Limitations, canteen access** (p. 49). Because: Scope.md and User-Roles-and-Permissions (canteen staff access designed, deferred); Module-Overview, deferred modules.

> **$\textcolor{green}{\text{- Canteen staff access (checking food allergies before serving) is designed but deferred to a later phase.}}$**

**09 · 21.4 User classes, School Administration / Principal** (p. 51). Because: ADR-079 items 3 and 4; User-Roles-and-Permissions.

> - School Administration / Principal – Manages user accounts and has limited, read-oriented access to clinic data, reports, and the Clinic Overview Dashboard. Signs the printed incident report by ~~$\textcolor{red}{\text{hand.}}$~~**$\textcolor{green}{\text{hand. Uses the Admin account at the clinic workstation and receives the Monthly Report as a PDF from the School Clinician.}}$**

**09 · 21.5 Product functions, lead-in** (p. 52). Because: The section’s own list: 12 numbered areas (User Management to Backup Verification Assistant).

> CLINIQ consists of ~~$\textcolor{red}{\text{ten modules}}$~~**$\textcolor{green}{\text{twelve functional areas}}$** and one cross-cutting audit trail. Detailed functional requirements are given in Section 3. The list below summarizes the major functions of each ~~$\textcolor{red}{\text{module}}$~~**$\textcolor{green}{\text{area}}$**.

**09 · 21.5 Product functions, lead-in (each area)** (p. 52). Because: The section’s own list of twelve areas (see the lead-in edit above).

> CLINIQ consists of ~~$\textcolor{red}{\text{ten modules}}$~~**$\textcolor{green}{\text{twelve functional areas}}$** and one cross-cutting audit trail. Detailed functional requirements are given in Section 3. The list below summarizes the major functions of each ~~$\textcolor{red}{\text{module}}$~~**$\textcolor{green}{\text{area}}$**.

**09 · 21.5 item 1, sessions** (p. 52). Because: ADR-057 (7-day sessions); ADR-078 (idle sign-out for both roles); Facts sheet idle rows.

> - ~~$\textcolor{red}{\text{Fixed-length sessions and Admin idle cutoff}}$~~**$\textcolor{green}{\text{Seven-day maximum sessions and idle sign-out for both roles (Staff 60 minutes, Admin 30 minutes, both settings)}}$**

**09 · 21.5 item 1, Settings page** (p. 53). Because: ADR-078 item 2; ADR-091; Screen-Inventory #42.

> - **$\textcolor{green}{\text{Settings page: idle sign-out minutes and the follow-up and expiry warning periods (Staff edit, Admin reads)}}$**

**09 · 21.5 item 2, parent-contact validation** (p. 53). Because: ADR-088 items 1 to 4 (contact verification removed from the database, API and screens).

> - ~~$\textcolor{red}{\text{Parent-contact validation}}$~~

**09 · 21.5 item 12, backup verification** (p. 54). Because: ADR-037; User-Roles-and-Permissions (both roles have the same Backup abilities); Module-Overview, Backup Verification.

> - Backup verification by ~~$\textcolor{red}{\text{the nurse}}$~~**$\textcolor{green}{\text{either role}}$**

**09 · 21.6 Technical constraints, room security** (p. 55). Because: ADR-079 items 1 and 5; ADR-078; README.md (Deployment).

> **$\textcolor{green}{\text{- Because the room is shared and unlocked, the workstation needs a Windows sign-in password, a screen lock after 5 to 10 minutes, BitLocker if it runs Windows Pro, a Windows Firewall rule blocking inbound connections, backups on a second or USB drive kept away from the room, and one Staff account per covering person; CLINIQ also signs out an idle user.}}$**

**09 · 21.6 Technology Stack, Frontend** (p. 55). Because: Tech-Stack.md (TanStack Query, ADR-082; Sonner, ADR-083); Facts sheet stack table.

> - **Frontend:** React, TypeScript, Vite, Tailwind CSS, React Router, ~~$\textcolor{red}{\text{and Chart.js}}$~~**$\textcolor{green}{\text{Chart.js, TanStack Query (paged lists), and Sonner (action notifications)}}$**.

**09 · 21.8 Dependencies, frontend connection** (p. 57). Because: README.md, Current state (connected behind a mock/API switch); ADR-080; ADR-081.

> - Connection of the frontend to the completed backend is a prerequisite for ~~$\textcolor{red}{\text{UAT; until then every screen runs on a sample-data layer}}$~~**$\textcolor{green}{\text{UAT. It is built behind a mock/API switch, and the sample-data layer stays the default until API mode is switched on}}$**.
>
> **$\textcolor{green}{\text{- Windows Task Scheduler on the clinic workstation is depended on to run the three scheduled jobs: closing missed follow-ups, the nightly backup and the holiday sync.}}$**
>
> **$\textcolor{green}{\text{- Importing the registrar’s yearly student list depends on the school’s data privacy agreement.}}$**

🔵 **09 · Figure 1, CLINIQ node** (p. 52). Because: ADR-079 item 1; Tech-Stack.md (used only on the clinic workstation). Figure 1: the CLINIQ node now reads "Used only on the clinic workstation at http://localhost (no LAN access)" instead of "Accessed over the clinician’s workspace and the school LAN".

**10 · DR-009** (p. 59). Because: API-Contract (students/{id}/restore); ADR-085 (Undo restores an archive).

> The system shall archive or deactivate a student record instead of deleting it. Archived records shall be excluded from default active-student lists, search results, and dropdowns unless the School Clinician explicitly includes them. A manual archive shall require a reason, and an archived record shall keep its archive date, reason, and school ~~$\textcolor{red}{\text{year.}}$~~**$\textcolor{green}{\text{year. An archived student record may be restored.}}$**

**10 · DR-018** (p. 60). Because: ADR-067 (no emergency contact, or no sex on old records); Data-Dictionary, personnel record status.

> The system shall flag ~~$\textcolor{red}{\text{an older}}$~~**$\textcolor{green}{\text{a}}$** staff patient record that ~~$\textcolor{red}{\text{is missing sex or an emergency contact}}$~~**$\textcolor{green}{\text{has no emergency contact, or an older record that is missing sex,}}$** for review. Completing the record shall resolve the review and log who completed it and when.

**10 · DR-019** (p. 60). Because: API-Contract (personnel/{id}/restore); ADR-085.

> The system shall archive a staff patient record instead of deleting it. A manual archive shall require a ~~$\textcolor{red}{\text{reason.}}$~~**$\textcolor{green}{\text{reason. An archived staff patient record may be restored.}}$**

**10 · DR-020** (p. 60). Because: Data-Dictionary, inventory_transactions (neither patient means general use); Reference-Schema.sql chk_txn_one_patient; InventoryDispensePage.tsx.

> Each visit, incident, ~~$\textcolor{red}{\text{follow-up, and medicine dispensing record}}$~~**$\textcolor{green}{\text{and follow-up}}$** shall link to exactly one patient, either a student or a staff ~~$\textcolor{red}{\text{patient}}$~~**$\textcolor{green}{\text{patient; a medicine dispensing record shall link to at most one, or to none for general use}}$**.

**10 · DR-021** (p. 60). Because: StudentImportService.php apply() (an archived match only gets its grade and section; Zean chose the code over ADR-047 on Saturday, November 28, 2026).

> The student list import shall let the School Clinician select a CSV file, map its columns, preview the result, and apply it. Rows shall match by LRN: new students shall be ~~$\textcolor{red}{\text{added, returning students updated, and archived matches restored}}$~~**$\textcolor{green}{\text{added and returning students updated; an archived match keeps its archive and has only its grade and section updated}}$**.

**10 · DR-022** (p. 60). Because: StudentImportService.php apply() and StudentImportPage.tsx (only checked students are archived; none are checked at first); Zean chose the code over ADR-051 on Saturday, November 28, 2026.

> Before a student list import is applied, the system shall show which current students are missing from the new list. ~~$\textcolor{red}{\text{Students absent from the list shall be archived with the import reason when the import is applied.}}$~~**$\textcolor{green}{\text{The School Clinician shall check the students who have left; only the checked students shall be archived, with the reason “Not on the new list”, when the import is applied. No student is checked at first.}}$**

**10 · DR-027** (p. 61). Because: VisitService.php (“Choose where the patient went after the visit.”); Data-Dictionary, visits.disposition NOT NULL.

> The system shall enforce mandatory fields on clinic-visit and incident records and shall not save a record until its required fields are complete, except for the Stage 1 emergency capture in the next requirement. A visit shall require a ~~$\textcolor{red}{\text{patient and}}$~~**$\textcolor{green}{\text{patient,}}$** a main ~~$\textcolor{red}{\text{symptom}}$~~**$\textcolor{green}{\text{symptom, and a disposition}}$**.

**10 · DR-029** (p. 61). Because: pe_referrals migration chk_pe_disposition (no resting in clinic); Data-Dictionary, pe_referrals.

> A visit ~~$\textcolor{red}{\text{or PE/Sports referral }}$~~ disposition shall be one of: returned to class, resting in clinic, sent home, or referred to ~~$\textcolor{red}{\text{hospital}}$~~**$\textcolor{green}{\text{hospital; a PE/Sports referral disposition shall be one of: returned to class, sent home, or referred to hospital}}$**. For a staff patient, the first shall read “Returned to work”.

**10 · DR-041** (p. 62). Because: Data-Dictionary, pe_referrals.treatment NOT NULL.

> A PE/Sports referral shall record the student, the referring instructor, the activity, an injury summary, the clinical assessment, **$\textcolor{green}{\text{the treatment,}}$** and the disposition. A PE/Sports referral applies to students only.

**10 · DR-046** (p. 63). Because: InventoryService.php (disposal only from an expired batch); API-Contract, inventory adjustments.

> Adjust Stock shall be used for corrections and disposal. It shall require a selected batch, an add, remove, or counted quantity, and a reason; a note shall be ~~$\textcolor{red}{\text{optional}}$~~**$\textcolor{green}{\text{optional, and a disposal of expired stock shall be allowed only from an expired batch}}$**. A manual adjustment shall not take a batch below zero, and removing at least 25% of an item on hand, or leaving it at zero, shall be flagged in the audit log.

**10 · DR-048** (p. 63). Because: ReferenceController.php (department suggestions are built from personnel rows, not a setting).

> Selection lists shall be read from stored reference settings: complaint types, vital-sign ranges, the number of days after which a medical-certificate warning appears, the unusual-age distance, the large write-off percent, grade levels, ~~$\textcolor{red}{\text{staff types, and staff departments}}$~~**$\textcolor{green}{\text{and staff types. Staff department suggestions shall come from the departments already recorded}}$**.

**10 · DR-050** (p. 63). Because: routes/console.php (hourly 7:00 to 18:00); CalendarService.php (fetches when the last good sync is 30 or more days old); VisitCalendar.tsx (warns when the current year has no holidays or the list cannot be loaded); Zean chose the code over ADR-020 on Saturday, November 28, 2026; gap logged in Backend-Issues.

> The holiday list shall be refreshed ~~$\textcolor{red}{\text{monthly }}$~~ by a scheduled job that needs internet ~~$\textcolor{red}{\text{access}}$~~**$\textcolor{green}{\text{access; it runs hourly from 7:00 to 18:00 and fetches the list when the last good refresh is 30 or more days old}}$**. If a refresh fails, the system shall keep the last good list. The system shall warn when ~~$\textcolor{red}{\text{the last good refresh is older than 45 days, or when next year’s list is missing in December}}$~~**$\textcolor{green}{\text{no holidays are loaded for the current year, or when the holiday list cannot be loaded}}$**.

**10 · DR-091 (new)** (p. 63). Because: phone.ts (isPhilippinePhone, PHONE_ERROR); StudentFormPage.tsx, StaffFormPage.tsx, StaffImportService.php; insert_product_defaults migration (grade levels); the backend API does not check the format (logged in Backend-Issues).

> **$\textcolor{green}{\text{An emergency contact number shall be a Philippine mobile number (like 0917 123 4567) or a landline number (like 02 8123 4567), with or without +63; the student and staff forms and the staff import shall refuse any other number. Grade levels shall be Kinder and Grade 1 to Grade 12.}}$**

**10 · (TBD) field-level formats** (p. 64). Because: phone.ts; insert_product_defaults migration (grade levels); API-Contract (date and time formats); see DR-091.

> (Information needed: ~~$\textcolor{red}{\text{field-level formats — contact-number format, grade-level and }}$~~ section ~~$\textcolor{red}{\text{values, date/time formats}}$~~**$\textcolor{green}{\text{values}}$**)

**10 · (TBD) visit disposition** (p. 64). Because: VisitService.php; DR-027.

> ~~$\textcolor{red}{\text{(Information needed: whether the disposition is mandatory when a visit is saved)}}$~~**$\textcolor{green}{\text{(Settled: a visit requires a disposition; see DR-027.)}}$**

**10 · Proposed contact-number rule** (p. 64). Because: phone.ts; StudentFormPage.tsx and StaffFormPage.tsx refuse other numbers; see DR-091.

> ~~$\textcolor{red}{\text{Proposed: Once the contact-number format is defined, the system shall reject contact numbers that do not match it. (General data-integrity practice; not stated in the sources.)}}$~~**$\textcolor{green}{\text{(Settled and built; see DR-091.)}}$**

**10 · DR-092 (new)** (p. 65). Because: AppServiceProvider.php (login, recovery and api limiters); API-Contract, error codes (429 with Retry-After).

> **$\textcolor{green}{\text{The system shall limit request rates: sign-in to 10 a minute per address, password recovery to 5 a minute per username, and other requests to 120 a minute per user, answering “Too many requests” with the seconds to wait.}}$**

**10 · Table 1, Settings** (p. 66). Because: ADR-091; API-Contract settings/operational; routes/api.php.

> Reads and changes the idle sign-out minutes of each ~~$\textcolor{red}{\text{role}}$~~**$\textcolor{green}{\text{role, the upcoming follow-up window, and the supply expiry warning}}$**. | Reads ~~$\textcolor{red}{\text{the idle sign-out minutes}}$~~**$\textcolor{green}{\text{these settings}}$**.

**10 · DR-067** (p. 67). Because: API-Contract, display-privacy rules (no birthdate or age in a list); Data-Dictionary, students.birth_date.

> Rolling multi-patient screens (such as the Visit Log, Incident Log, and the Dashboard’s frequent-visitor section) shall identify a student by a masked LRN showing only the last four digits, and a staff patient by Staff No. Search results and rosters may show names for ~~$\textcolor{red}{\text{sel}\text{ection.}}$~~**$\textcolor{green}{\text{sel}\text{ection. A list of several people shall never show a birthdate or an age.}}$**

**10 · DR-068** (p. 67). Because: Data-Dictionary, sports_reports.include_conditions; ADR-034 item 3.

> Screens for a single deliberate lookup — an opened student record, the full profile, and relevant individual printouts — shall show the full LRN. The masterlist shall not show medical or confidential fields (allergies, conditions, contact details, visit reasons) inline; these require opening the individual profile. A Sports Report shall show full names, grade, and selected encounter ~~$\textcolor{red}{\text{summaries only}}$~~**$\textcolor{green}{\text{summaries, plus recorded conditions and allergies only when the School Clinician chooses to include them,}}$** and shall omit LRNs, contacts, vitals, medicines, and private notes.

**10 · DR-075** (p. 67). Because: Data-Dictionary, audit_logs.summary; API-Contract, audit rules (never the LRN).

> Each audit entry shall hold the actor, the role at the time, the action, the timestamp, the target, and a compact summary. The summary shall name changed fields rather than health ~~$\textcolor{red}{\text{values or}}$~~**$\textcolor{green}{\text{values,}}$** ~~$\textcolor{red}{\text{credentials}}$~~**$\textcolor{green}{\text{credentials, or the LRN}}$**. A name correction shall carry its reason and no old or new name.

**10 · DR-081** (p. 69). Because: BackupService.php (the zip holds cliniq.sql and manifest.json; pictures are stored in the database, Data-Dictionary); Zean chose the code over ADR-052 on Saturday, November 28, 2026; gap logged in Backend-Issues.

> The system shall run an automated backup once daily, and shall also back up at sign-out and on a manual “Back up now” action. Each backup shall be a zip file containing the database ~~$\textcolor{red}{\text{dump, the uploaded files, and}}$~~**$\textcolor{green}{\text{dump and}}$** a checksum manifest, written to every enabled local location in date-organized folders.

**11 · FR-005** (p. 71). Because: AuthenticatorService.php (a wrong setup code is a validation error; recovery calls the lockout); DR-064.

> A user shall be able to set up, replace, and disable an authenticator app, and to save the one-time recovery codes. The system shall reject an incorrect ~~$\textcolor{red}{\text{code, and failed attempts}}$~~**$\textcolor{green}{\text{code; failed codes during password recovery (FR-006)}}$** shall count toward the lockout in FR-001.

**11 · FR-008** (p. 71). Because: ADR-091; Screen-Inventory #42; routes/api.php settings/operational.

> The School Clinician shall be able to view and change the idle sign-out minutes of each ~~$\textcolor{red}{\text{role}}$~~**$\textcolor{green}{\text{role, the upcoming follow-up window, and the supply expiry warning}}$** on the Settings screen, and the Admin shall be able to view them. The system shall refuse a value outside the allowed range.

**11 · FR-011** (p. 71). Because: StudentService.php (the API refuses an LRN change on a saved record, not only the form); Module-Overview, Student Records.

> The system shall refuse an LRN that is not exactly 12 digits or that duplicates another student’s LRN, and shall state which rule failed. An existing LRN shall not be ~~$\textcolor{red}{\text{editable in the normal edit form}}$~~**$\textcolor{green}{\text{editable}}$**.

**11 · FR-023** (p. 72). Because: StudentImportService.php apply(); StudentImportPage.tsx (only checked students are archived; none at first); Zean chose the code over ADR-047 and ADR-051.

> The School Clinician shall be able to import the yearly student list by selecting a CSV file, mapping columns, previewing, and applying. Before applying, the system shall show the students missing from the list, and on applying it shall archive ~~$\textcolor{red}{\text{them with the import reason}}$~~**$\textcolor{green}{\text{only the students the School Clinician checks, with the reason “Not on the new list”}}$**.

**11 · FR-033** (p. 73). Because: Module-Overview, Excuse Letters (replacement with a reason; superseded and voided letters); Screen-Inventory, Excuse Letter; ExcuseLetterService.php.

> The School Clinician shall be able to prepare, review, approve, and print an excuse letter for a student visit that was sent home or referred to hospital. A draft shall carry a watermark and shall not be printable, and the system shall warn when the excused period exceeds the number of days in ~~$\textcolor{red}{\text{BR-017.}}$~~**$\textcolor{green}{\text{BR-017. The School Clinician shall be able to issue a replacement for an approved letter with a reason; the old letter shall be kept and marked Superseded, and a letter whose visit was entered in error shall be marked Voided.}}$**

**11 · FR-040** (p. 74). Because: FollowUpService.php setStatus (“Cancelled needs a reason; Missed’s is optional”); Module-Overview, Follow-Ups.

> The School Clinician shall be able to create a follow-up after a visit or an incident, list follow-ups by status, set a status to Completed, Missed, or Cancelled, and reschedule a missed follow-up. The system shall refuse a ~~$\textcolor{red}{\text{Missed or }}$~~ Cancelled status without a ~~$\textcolor{red}{\text{reason}}$~~**$\textcolor{green}{\text{reason, shall accept an optional reason for Missed,}}$** and shall refuse to reschedule a cancelled follow-up.

**11 · FR-053** (p. 75). Because: VisitCalendar.tsx (the holiday line has no role check); Facts sheet route /calendar (Both).

> The system shall refresh the holiday list as described in DR-050 and shall show the warnings described there to ~~$\textcolor{red}{\text{the School Clinician}}$~~**$\textcolor{green}{\text{both roles}}$**.

**11 · FR-054** (p. 75). Because: Functional-Requirements FR-22; ADR-077; Screen-Inventory, Reports (Admin view-only month list).

> The system shall provide four monthly report views, the Monthly Report, the Incident register, the Symptom summary, and the Inventory sheet, based on live exact ~~$\textcolor{red}{\text{counts.}}$~~**$\textcolor{green}{\text{counts. The Admin shall choose a Report month and open each report as a view-only on-screen A4 sheet with masked LRNs.}}$**

**11 · FR-067 (new)** (p. 76). Because: Screen-Inventory (Privacy Policy page; account menu); Design-System (Login footer); Facts sheet route /privacy-policy (Both).

> **$\textcolor{green}{\text{Every role shall be able to open a static Privacy Policy page from the sidebar footer, the account menu and the Login screen.}}$**

**11 · BR-002** (p. 79). Because: ADR-091 (Staff change the two warning periods).

> Only the School Clinician performs clinical work, manages staff patient records, creates Sports Reports, manages inventory, approves and prints clinic documents, changes the idle sign-out ~~$\textcolor{red}{\text{minutes}}$~~**$\textcolor{green}{\text{minutes and the two warning periods}}$**, and prints the filtered Audit Log.

**11 · BR-007** (p. 79). Because: Reference-Schema.sql (visits, incidents and follow-ups need one patient; chk_txn_one_patient allows none); InventoryDispensePage.tsx (general use).

> Every ~~$\textcolor{red}{\text{clinical link (visit, incident, follow-up, dispensing) has}}$~~**$\textcolor{green}{\text{visit, incident and follow-up has}}$** exactly one patient, a student or a staff ~~$\textcolor{red}{\text{patient}}$~~**$\textcolor{green}{\text{patient; a dispensing has at most one, and none when it is for general use}}$**.

**11 · BR-019** (p. 80). Because: FollowUpService.php dueState (due for the three days after the date, then overdue) and closeMissed (more than seven days after).

> A pending follow-up is shown as Upcoming within seven days before its date, Due today on its date, ~~$\textcolor{red}{\text{and Overdue from three days after its date}}$~~**$\textcolor{green}{\text{Due for the three days after it, and Overdue from the fourth day after its date}}$**. It closes automatically as Missed **$\textcolor{green}{\text{more than}}$** seven days after its date. A missed follow-up may be rescheduled and a cancelled one may not.

**11 · BR-020** (p. 81). Because: ADR-091; Screen-Inventory #42; OperationalSettingsController (Staff write).

> Starting values are: frequent visitor at three visits in 14 days, an upcoming window of seven days, the top five symptoms, a near-expiry window of 30 days, and a possible-cluster alert at three students with the same main symptom and grade within three days. They are stored as ~~$\textcolor{red}{\text{settings,}}$~~**$\textcolor{green}{\text{settings and await clinician confirmation; the School Clinician can change the upcoming window (1 to 30 days) and the near-expiry window (1 to 180 days) on the Settings screen, and the others}}$** are changed in the database by the developer or the IT ~~$\textcolor{red}{\text{provider, and await clinician confirmation}}$~~**$\textcolor{green}{\text{provider}}$**.

## Saturday, November 28, 2026 — 19:14 PHT · main 960db50c

### Project Plan

No changes

### SRS

No changes

## Thursday, November 26, 2026 — 21:47 PHT · staging 9400024d

### Project Plan

**5.1 FR-05 Emergency incidents** (p. 25). Because: ADR-094 and the current [Module Overview](../01-Requirements/Features/Module-Overview.md).

> **Emergency incidents.** Support two-stage incident logging, with the essential fields captured first and the details completed afterward. **$\textcolor{green}{\text{Record when the incident happened separately from the immutable entry time; accept optional, individually timed readings during Stage 2.}}$** Track hospital referrals, and log each parent-notification attempt with a timestamp and an outcome.

### SRS

**DR-007 Student contacts** (p. 58). Because: ADR-088 and the current [Data Dictionary](../02-Architecture/Database/Data-Dictionary.md).

> The system shall hold a student’s emergency contacts in order, with the first contact as the primary contact. ~~$\textcolor{red}{\text{When a contact is saved, the system shall prompt the School Clinician to verify the contact number before it is used for emergency notification, and shall let the School Clinician mark a contact number as verified or unverified.}}$~~

**DR-008 Unreachable contact** (p. 59). Because: ADR-088 and the current [Module Overview](../01-Requirements/Features/Module-Overview.md).

> If a contact number proves unreachable during an emergency, the system shall ~~$\textcolor{red}{\text{re-flag the record and prompt the School Clinician to verify the number with the class adviser or Registrar’s Office; the verification shall be logged.}}$~~**$\textcolor{green}{\text{record the person contacted, number dialed, time, and call outcome without creating a re-verification flag.}}$**

**DR-028 Incident stages** (p. 61). Because: ADR-094 and the current [Module Overview](../01-Requirements/Features/Module-Overview.md).

> For an emergency incident, Stage 1 shall require only the patient and the main symptom, with ~~$\textcolor{red}{\text{vital readings and notes optional}}$~~**$\textcolor{green}{\text{an editable “When it happened” time defaulting to now and optional notes; Stage 1 shall not accept entered vital readings}}$**, and shall save immediately. The record shall remain marked as an incomplete Stage 1 record until the School Clinician completes Stage 2, and incident lists shall show each incident’s stage. Every Stage 2 field shall be optional, and a completed Stage 2 left empty may still be approved after a no-treatment warning. **$\textcolor{green}{\text{Stage 2 readings shall each have their own clinician-entered time; the system shall retain the immutable entry time separately.}}$**

**DR-049 Operational settings** (p. 63). Because: ADR-091 and the current [Module Overview](../01-Requirements/Features/Module-Overview.md).

> Starting values (frequent visitor, cluster alert, follow-up windows, near-expiry window, top symptoms, vital-sign ranges, and similar) shall be stored as settings. ~~$\textcolor{red}{\text{Only the idle sign-out minutes have a Settings screen; the other values are changed in the database by the developer or the IT provider.}}$~~**$\textcolor{green}{\text{Staff may edit idle sign-out minutes, the upcoming follow-up window (1–30 days, default 7), and the approaching inventory-expiry window (1–180 days, default 30) on Settings; the Admin may view them. School-year dates remain editable on Archive; clinical and security limits remain fixed.}}$**

**FR-015 Emergency contacts** (p. 72). Because: ADR-088 and the current [Functional Requirements](../01-Requirements/Functional-Requirements.md).

> The School Clinician shall be able to record and order emergency ~~$\textcolor{red}{\text{contacts, mark each as verified or unverified, and}}$~~**$\textcolor{green}{\text{contacts and}}$** record allergies and conditions. ~~$\textcolor{red}{\text{After an unreachable call, the system shall re-flag the contact for verification.}}$~~

**FR-036 Incident Stage 1 and Stage 2** (p. 73). Because: ADR-094 and the current [Module Overview](../01-Requirements/Features/Module-Overview.md).

> The School Clinician shall be able to save Stage 1 of an incident with the patient and main symptom, with the patient’s allergies, conditions, and contacts shown, and to return later to complete Stage 2. **$\textcolor{green}{\text{Stage 1 shall capture an editable event time and optional notes without entered readings. Stage 2 shall allow optional timed readings and an event-time correction before report approval.}}$** Incident lists shall show each incident’s stage.

**FR-064 Audit Log print** (p. 76). Because: ADR-093, [API Contract](../04-Development/API-Contract.md), and `backend/app/Shared/AuditLog/AuditLogController.php`.

> The Audit Log Viewer shall be read-only, shall let both roles filter entries by date, actor, action, and target, and shall let the School Clinician print ~~$\textcolor{red}{\text{the filtered entries}}$~~**$\textcolor{green}{\text{all entries matching the filters, including those beyond the current screen page}}$**.

**FR-066 Reversible changes** (p. 76). Because: ADR-089 and the current [Functional Requirements](../01-Requirements/Functional-Requirements.md).

> **$\textcolor{green}{\text{For a successful reversible change, the system shall offer Undo for eight seconds. Before reversing, it shall refuse a stale Undo when the record has changed again, and it shall retain both the original and reversing actions in the audit trail. Supported reversals include restoring a deleted calendar event, reinstating an eligible entered-in-error visit, and compensating stock movements without rewriting the original ledger.}}$**

## Monday, November 23, 2026 — 18:28 PHT · main 0a178b0

Legend: 🟢 added · 🔴 removed · 🟡 edited · 🔵 diagram changed · 🟣 renumbered or moved · ⚪ needs decision

### Project Plan

🟡 **5.3.1 System Architecture, backend bullet** (p. 30). Because: ADR-080 (mock/API switch), ADR-081 (backend merged into `main`).

```diff
- The backend has eleven modules, shared services, and three scheduled jobs (backup, holiday sync,
- and follow-up closing). It is built and tested but not yet connected to the frontend.
+ The backend has eleven modules, shared services, and three scheduled jobs (backup, holiday sync,
+ and follow-up closing). It is built and tested, and the frontend connects to it through a
+ mock/API switch (ADR-080); everything is on `main` (ADR-081).
```

🟡 **14. System Development — Backend, row 14.1** (p. 47, timeline table). Because: ADR-080, ADR-081.

```diff
- Backend Development (API, database migrations on MariaDB, sign-in and audit, module endpoints,
- reports, and backup; not yet connected to the frontend) … In Progress
+ Backend Development (API, database migrations on MariaDB, sign-in and audit, module endpoints,
+ reports, and backup; connected to the frontend through a mock/API switch, ADR-080) … Completed
```

### SRS

No changes.

## Sunday, November 22, 2026 — 15:16 PHT · main 9da38fa

### Project Plan

**5.1 Requirements, FR-07 Inventory** (p. 26). Because: ADR-084 (no dispensing beyond the usable stock), ADR-068 (the Adjust Stock note is optional).

> ~~$\textcolor{red}{\text{Warn, but do not block, a dispense that would take stock below zero}}$~~ **$\textcolor{green}{\text{Refuse a dispense beyond the usable stock}}$**; lock the medicines of a completed incident; add a new batch on restock; and ~~$\textcolor{red}{\text{require a written note for}}$~~ **$\textcolor{green}{\text{flag}}$** a large write-off.

### SRS

**DR-015 Student search** (p. 59). Because: ADR-087 (an LRN search also matches the shown last 4).

> Student search shall match name words across the name parts, ignoring case and accents and tolerating spacing differences, and shall sort by last, first, and middle name. **$\textcolor{green}{\text{Typed LRN digits shall match the start of the LRN or, for up to four digits, its last four digits.}}$** A search that could contain an LRN shall not place it in a URL.

**DR-043 Dispensing** (p. 62). Because: ADR-084.

> If the usable batches cannot cover the quantity, the system shall ~~$\textcolor{red}{\text{warn and book the shortfall to the last usable batch}}$~~ **$\textcolor{green}{\text{refuse the dispense and record nothing}}$**.

**FR-014 Student lookup** (p. 71). Because: ADR-086 (top-bar search for students and staff).

> The School Clinician shall be able to look up a student by LRN or name, using a search that tolerates case, accents, and spacing, and shall be able to view the student list. **$\textcolor{green}{\text{A search field in the top bar shall find an active student or staff patient and open the profile.}}$**

**FR-021 Archive** (p. 72). Because: ADR-085 (Undo on the archive toast restores the record).

> The School Clinician shall be able to archive a student or staff record with a reason. The system shall refuse to archive without a reason and shall exclude archived records from active lists unless they are explicitly included. **$\textcolor{green}{\text{For eight seconds after an archive, the system shall offer an Undo that restores the record.}}$**

**FR-044 Dispense** (p. 74). Because: ADR-084.

> The School Clinician shall be able to dispense an item from the Dispense screen or from a visit or incident. The system shall refuse to dispense an item that has only expired stock, and shall ~~$\textcolor{red}{\text{warn when usable batches cannot cover the quantity}}$~~ **$\textcolor{green}{\text{refuse a quantity that its usable batches cannot cover}}$**.

## Sunday, November 22, 2026 — 14:29 PHT · main 9da38fa

### Project Plan

No changes.

### SRS

No changes.

## Sunday, November 22, 2026 — 10:44 PHT · Baseline

- **Project Plan:** `PROJECT-PLAN-2.pdf`, Document Revision No. 2, November 07, 2026, SHA-256 `135dbe679c513e7a9366da6a963facd93f09f489fedb0603aa8b8e5263f8b0f8`. Converted: all 53 pages. Left out: nothing.
- **SRS:** `Software-Requirements-Specification-SRS.pdf`, Version 1.1 (Draft), 11/07/26, SHA-256 `503a29e5895869815041ced83872b859a8ae23833624ab5b68bb873b8bf30c06`. Converted: all 82 pages, including the stacked course template (pp. 1–4), Wiegers template (pp. 5–12), section assignments (p. 13), blank CLINIQ draft (pp. 14–20), outline draft (pp. 21–25) and draft 1.0 (pp. 26–44) before the current draft (pp. 45–82). Left out: nothing.

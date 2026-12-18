# Decisions Summary

This is a quick, plain-language guide to the decisions recorded in the full decision records. Read the matching full record when a decision affects a requirement, system behavior, or the formal SRS.

## 001 Modern tools for the system

The team chose React, TypeScript, Tailwind CSS, and Laravel instead of plain web pages and plain PHP. These tools reduce repetitive work and help catch mistakes before clinic staff encounter them.

## 002 QR lookup as a Staff quick-action

QR lookup was made part of the Staff workflow instead of creating a separate QR-only account type. After identifying a student, Staff can move straight to recording a visit, emergency, or profile view. Replaced by 027: QR was removed from the app on Wednesday, October 21, 2026.

## 003 PE and Sports Instructor access

PE and Sports Instructors are included now, with mobile-only read access to a student's full profile and visit or incident history. They cannot change records, and each view is recorded so access remains accountable. Replaced by 029: the Instructor role was removed from the app on Wednesday, October 21, 2026.

## 004 Privacy on shared screens

Lists and dashboard areas that show several students use the masked LRN (its last four digits) instead of names, reducing what a passer-by can learn at a glance. A deliberate one-student lookup, such as a profile, shows the student's name normally.

## 005 Student Number format

Each student receives a system-made number in the form YYYY-NNNNN, based on the enrollment year and a sequence number. It is easy to type, avoids confusing letters, and is used for lookups. Replaced by the LRN on Wednesday, October 21, 2026 (see 028).

## 006 Interface-first work

The team will show usable screens with sample data before finishing the supporting system work behind them. This lets the client give feedback early, when changes are easier to make.

## 007 Chosen technology tools

The team selected dependable tools that fit the school's low-cost, low-spec environment, including Vite, Laravel Sanctum, XAMPP, QR tools that work on iPhones (removed with QR, see 027), and lightweight charts. The choices favor long-term support and practical use over newer-looking options that could fail or add weight.

## 008 Organizing the user-facing app

The user-facing app is grouped by clinic feature so everything for one area stays together. QR work was split into desktop, mobile, and shared parts; that folder was removed with QR (see 027).

## 009 Organizing the server side

The server side follows the same feature-based organization as the user-facing app. This keeps each clinic area easier to understand and change without adding a large extra system for managing modules.

## 010 What list rows may show

Multi-student lists may show a visit reason, complaint, or description beside the masked LRN. Keeping names out is considered enough protection for a casual glance while still giving the nurse useful context.

## 011 Dashboard scope

The Clinic Overview Dashboard is view-only for both Staff and Admin, so changes happen in the proper module rather than from a summary screen. Its first row is operational totals, while Staff also get links to start a visit and check backup status.

## 032 Dashboard summary and Calendar

The Dashboard now keeps Overview and Trends only. Inventory and incomplete-record counts are compact Staff drill-through chips, while the existing Calendar is a separate Staff/Admin screen with its own controls and state.

## 012 Clear page addresses

Each screen uses a normal, readable web address such as a student or visit page rather than a temporary screen switch. This makes navigation clearer, keeps roles on the right screens, and lets the app load only the screen needed.

## 013 Simple data loading for now

The app uses one small helper for loading information, showing errors, and trying again, with each feature keeping its own request functions. This is enough for the current stage and can be reconsidered later if more complex shared data handling is needed.

## 014 One shared set of sample data

All sample records live in one central file and are accessed through one shared layer. This keeps screens consistent, lets actions appear across related screens during a demonstration, and keeps fake personal information clearly fictional.

## 015 One-week sessions without an idle timer

Every role stays signed in for up to one week, then must sign in again; there is no automatic sign-out just because someone is inactive. The team chose this to avoid interrupting urgent work, while recognizing that users must still sign out on a shared workstation. Amended by 048: the Admin is signed out after 30 idle minutes.

## 016 Audit Log Viewer

Staff and Admin can review a read-only history of important actions, filter it, and print or export it when needed. Nobody can change or delete its entries.

## 017 Audit entry summary and actor role

Audit Log rows now show the actor's role, the kind of record beside a short identifier, and an optional "what changed" line on updates (e.g. "Updated allergies"). The line names fields only, never values, so no health details appear in the list.

## 018 Medicines given come out of real stock

A visit's treatment is now two parts: free-text treatment notes, and medicines and supplies picked from inventory. Saving takes them out of stock in one all-or-nothing save; expired items can't be given, and going over stock warns instead of blocking. Editing a visit corrects stock with new adjustment records instead of rewriting old ones. Staff can also adjust stock for disposal, damage, or a recount, and the expiration date changes only through Restock.

## 019 Staff keep school events on the Dashboard calendar

The school-events calendar is no longer deferred. Staff click any day on the Dashboard calendar to add, edit, or delete events, including on future dates and days with no visits. Admin/Principal sees the same events but can't change them. Visit and incident tags still show, and a tag with the same text as an event shows only once.

## 020 National holidays on the Dashboard calendar

The calendar now shows nationwide Philippine holidays as gray "Holiday" chips, separate from Staff's yellow events and the visit and incident tags. Nobody edits them in CLINIQ; they come from a source, which for now is a checked list of the 2026 proclamations. A line under the calendar says when the list was updated and warns if the current year is missing. Updating it automatically is a backend task, and which outside source to use is still open.

## 021 Cancel asks before throwing away unsaved input

*Agent-decided, pending team review.* On an entry or edit form, Cancel now asks "Discard unsaved changes?" when something typed or chosen hasn't been saved yet. If nothing was entered, or it was just saved, Cancel leaves straight away. "Keep Editing" is the safe choice and has focus when the question opens. Leaving through the browser's Back button or a sidebar link doesn't ask yet; that needs a routing change and is listed for later.

## 022 Phones get a navigation menu

*Agent-decided, pending team review.* On a phone or small tablet, the sidebar is replaced by an "Open navigation" button in the top bar. It lists the same pages the sidebar shows for that role, plus Privacy Policy and Report an Issue.

## 023 QR lookup is for phones only

The clinic workstation has no QR scanner, so QR Lookup is gone from the desktop sidebar and the Alt + Q shortcut, and the desktop scan hub was removed. Staff and PE/Sports Instructors scan with a phone camera from the phone menu. Printing QR stickers stays on the workstation. Replaced by 027: QR was removed from the app on Wednesday, October 21, 2026.

## 024 Every screen you can get stuck on has a Back button

Every detail page, form, step, error or "not found" page, and phone screen without the sidebar now has one Back button at the top left. It returns to the screen you came from; if you opened the page directly, it goes to a screen your role is allowed to use (a PE/Sports Instructor is never sent to the Student List). It says just "Back" unless it always goes to one named screen, such as "Back to Sign In". On a form it works exactly like Cancel. Main sidebar pages don't get one, except when you opened a list from a Dashboard link.

## 025 The Dashboard shows one view at a time

The Dashboard has three tabs under its header: Overview (counts, alerts, and Staff's excuse letters), Trends, and Calendar. It opens on Overview, so the alerts are seen first, and the Overview tab shows how many alerts there are from every view. The chosen view is kept in the address (`?view=calendar`) without adding Back steps, each view keeps its state when you switch, and Print still prints the whole Dashboard (since 026, Print produces a one-to-two-page Clinic Overview Report instead). The Date range doesn't apply to the Calendar, which has its own period.

## 026 Every Print / Save as PDF is a proper A4 document

Printing no longer copies the screen. Every printout is an A4 document with the school letterhead, a line saying what it covers, its content in a sensible reading order, and a footer on every page with who printed it and when, a confidentiality line, and page numbers. The Dashboard prints a "Clinic Overview Report" (a summary of the chosen period); Reports prints the formal documents. Lists of several students show Student Numbers only. The school still needs to confirm that A4 is its paper.

## 027 We are dropping the QR feature and the Student Number

The team decided to drop the QR feature (printed QR stickers, the phone scan screen) and the Student Number CLINIQ made up for each student. At first the plan was to identify students mostly by name with the LRN as a helper; the team's meeting the same evening chose the LRN instead (see 028). CLINIQ stays independent and takes nothing from the school's existing ID card system, which belongs to another company. QR was removed from the app on Wednesday, October 21, 2026 (tagged first, so it can be restored); the Student Number was replaced by the LRN on Wednesday, October 21, 2026 (028). The open questions were taken up in 028 and 029. QR may come back as a future idea.

## 028 The LRN is how we identify students

With the QR code and our own Student Number gone, the team chose the LRN (the Learner Reference Number) as the one unique number for each student. Lists with many students show the LRN instead of the name, as the Student Number did before, so a screen left open does not show who visited the clinic. A student can be found by name and section, birthday or LRN. Built on Wednesday, October 21, 2026, with the defaults Zean confirmed: the LRN is 12 digits, required and unique; lists, pickers, printouts and the Audit Trail show only its last four digits, and only the student's own profile and edit form show it in full; a wrong LRN can be corrected and the change is recorded without the numbers; addresses never contain it. Students are found by name or LRN. Still to settle: the school's confirmation that every student, transferees included, has an LRN.

## 029 No direct access for PE instructors, and the Principal signs in at the clinic computer

Because CLINIQ runs locally, the PE instructor gets no account: they ask the clinician, who prints the health information and recent incidents of the chosen students. The Principal keeps an account but signs in on the clinic computer to see the Dashboard and the printable report; reaching it from his own office is only a future option if the school connects his Wi-Fi network to the clinic's or goes online (his office has Wi-Fi, but it is a different network from the clinic's). In an emergency, help the student first, use paper, and enter the record afterwards. The client has not yet been asked who provides the computer or whether the school will go online, so this may change. The Instructor role and its accounts were removed from the app on Wednesday, October 21, 2026; the Sports Report (034) was built the same day.

## 030 Inventory batches and explicit expired-stock disposal

Inventory tracks each received batch rather than replacing one item's expiry date at restock. Usable, expired, and total quantities are derived from batches; expired units stay visible until Staff records a disposal against that batch. Dispensing uses the earliest non-expired batch first, and visit edits return stock to the same batches.

## 031 Student Sex and aggregate demographic Trends

Student Sex is required as recorded by the school (Female or Male). It is available only in the single-student record and aggregate-only Trends; chart filters never change Overview totals or expose student names. The team must still choose a minimum safe group size before production reporting.

## 033 Phone-only screens are removed, accounts move to the Admin/Principal, and QR is removed now (reversible)

The phone Emergency screen and the phone-only navigation are removed, and the Admin/Principal (not Staff) manages accounts. QR is removed now with the others; it had been on hold until the client's answer on online hosting, so it is tagged first and can be restored if the client agrees to go online (ADR-027 unchanged). The last active Admin can never be disabled or demoted. All three are built (Wednesday, October 21, 2026).

## 034 The Sports Report for the PE instructor

The clinician (Staff only) builds a saved, reusable and editable list of students for a sports activity and prints a report with each student's full name, recent visits and incidents (default 90 days), a note she writes, and the student's conditions only if she ticks it. Saved lists hold only the list and notes, never a copy of medical content; every print is audited. Full names are an exception to the LRN-on-lists rule. What the nurse and Principal agree to release is still open. Built Wednesday, October 21, 2026, under Reports (Staff only).

## 035 Restock requires an expiry decision

Every newly restocked batch needs an expiration date unless the clinician explicitly confirms that it has no manufacturer expiration date. A blank date alone cannot be saved as no expiration, preventing an accidental omission from bypassing expiry checks. The rule is enforced in the Restock dialog and inventory write layer; the future Inventory API must enforce the same one-of choice.

## 036 Visits and incidents stay separate, with an "Escalate to incident" button

Two forms stay, matching the clinic's two logbooks. A visit can be escalated to an incident from Visit Details or from the New Visit form, carrying the student, complaint, time and temperature; the visit is kept, linked, and its medicines are not copied, so stock is deducted once, and the event counts once, as the incident. Emergency-type complaints on a visit show a hint, not a block. The nurse's rule for what counts as an emergency is still open. Decided and built Thursday, October 22, 2026.

## 037 Backup and the Audit Log for both roles, 10-year audit retention, password re-entry

The Principal and the clinician can both see the Audit Log and Backup (the review's advice to hide them from the clinician is declined and its risk accepted). The audit log is kept 10 years (Zean's answer; the school has not confirmed it). The Backup page gets "Back up now" and the Dashboard warns when the last good backup is over 48 hours old. A "Confirm it's you" password re-entry guards archiving a student, disabling or enabling an account, resetting a password, changing a role and approving an incident report (removed by 041). Decided Thursday, October 22, 2026; built.

## 038 Admin reads student profiles and incidents but cannot print; a draft letter cannot be printed

The Admin/Principal can open the Student List, Student Profile, Incident Log and Incident Report read only (no write controls, visits shown as text, views audit-logged by default), and cannot print or Save as PDF anywhere; the clinician prints and hands over the printout. A draft excuse letter cannot be printed or saved as PDF until it is approved (it replaces the printed DRAFT mark). No Super Admin role, and the Admin does not get the clinician's features. Decided Sunday, October 25, 2026 after Sir Mina's and Sir Rey's feedback; built Sunday, October 25, 2026 — 21:57. ADR-029 and ADR-026 carry a note. [ADR-038](ADR-038-Admin-Read-Only-Access-No-Printing-And-No-Printing-Of-Draft-Letters.md)

## 039 Backup stays on the internal and external drives, with no cloud and no extra copy planned yet

The backup stays on the clinic computer and its external drive. No cloud backup, because off-site health data needs the parents' consent and a provider agreement and the school has no IT staff (ADR-029). A second copy held by the Principal was suggested and withdrawn; no extra layer is planned, and the question stays open. Decided Sunday, October 25, 2026. [ADR-039](ADR-039-Backup-Stays-Local-No-Cloud-No-Extra-Copy-Planned.md)

### ADR-040: The full LRN shows on every single-student screen and its printout

A screen about one deliberately opened student shows the full LRN, and so does its printout: the Student Profile, Incident Report, Excuse Letter, Visit Details, Parent Notifications, and the entry forms once a student is picked. Lists, pickers, the Dashboard, Reports and the Audit Trail stay masked to the last four digits. Decided and built Sunday, October 25, 2026 — 22:33 PHT. [ADR-040](ADR-040-Full-LRN-On-Single-Student-Screens-And-Printouts.md)

### ADR-041: No password re-entry before sensitive actions

The "Confirm it's you" password dialog from ADR-037 item 5 is removed from every action (Zean, Sunday, October 25, 2026 — 23:18 PHT). Archiving a student and approving an incident report keep their plain confirmation dialogs; account changes apply at once. The actions are still audit-logged.

### ADR-042: The Admin can add, edit and delete calendar events

On the Calendar screen the Admin opens any day and manages its events like Staff (Zean, Sunday, October 25, 2026 — 23:55 PHT). The "View visits" link stays Staff-only. Amends ADR-019.

### ADR-043: Teachers and school staff are clinic patients, with their own Staff screens

Teachers, non-teaching staff and utility workers (called personnel in documents and code, because "Staff" is the clinician role) can be patients (Zean, Monday, October 26, 2026 — 02:56 PHT). They get their own Staff List, Profile and Form under a sidebar group renamed Patient Care. A record has name, type, department or role, contact, emergency contacts, allergies and conditions, and a system-assigned Staff No.; no LRN, grade or sex. Visits, incidents, follow-ups and medicine given are about a student or a staff member, exactly one. Lists show the Staff No., not the name. No excuse letter, PE referral or Sports Report for staff. The School Clinician only; the Admin does not see staff. Zean approved the defaults and reported the clinician's yes on Monday, October 26, 2026 — 03:07 PHT. Built Monday, October 26, 2026. [ADR-043](ADR-043-Teachers-And-School-Staff-Are-Clinic-Patients-With-Their-Own-Screens.md)

### ADR-044: Full LRN on the Dashboard printout

The Clinic Overview Report (the Dashboard's printout) prints the full LRN wherever it lists a student, still with no names (Zean, Monday, October 26, 2026 — 11:04 PHT). The Dashboard screen and every other list and printout stay masked. Amended Monday, October 26, 2026 — 14:43 PHT: the Monthly Report printouts (incident table and Incident register) print the full LRN too; the Reports screen stays masked. Narrows ADR-004 and ADR-028. [ADR-044](ADR-044-Full-LRN-On-The-Dashboard-Printout.md)

### ADR-045: The Dashboard prints the open tab

Overview prints the Clinic Overview Report: the screen's five stat cards and three chip counts, the written summary, and the lists behind them (due follow-ups, frequent visitors, excuse letters awaiting approval, low-stock and expiring items). Trends prints the Clinic Trends Report: the sex and grade-level tables, complaints, and visit activity. The scope line names the tab (Zean, Monday, October 26, 2026 — 11:13 PHT). Amends ADR-026. [ADR-045](ADR-045-Dashboard-Prints-The-Open-Tab.md)

### ADR-046: Printouts footer with the page number only

Every printout's footer is "Page X of Y" at the bottom right; the "Printed … by …" line and the confidentiality line (including the Sports Report's own) are removed to unclutter the page (Zean, Monday, October 26, 2026 — 11:35 PHT). Prints stay audit-logged. The browser's own header and footer are turned off in the print dialog, since code can't remove them without losing the page number. Amends ADR-026 and ADR-034. [ADR-046](ADR-046-Print-Footer-Page-Number-Only.md)

### ADR-047: The yearly list drives grade and section, a visit keeps the grade it had, and archiving is yearly

No bulk promotion: grade and section come from one yearly import of the registrar's list, which flags students missing from it. Archive in one yearly batch plus single archives by the clinician; a returning student is restored; no reason for leaving. Visits and incidents keep the grade and section they had when saved. Students missing from the new list are archived automatically and records are kept 5 years from the archive date (amended by ADR-051). Zean, decisions sheet, Thursday, October 29, 2026 — 12:33 PHT. [ADR-047](ADR-047-Yearly-List-Drives-Grade-And-Section-Visit-Keeps-Its-Grade-Archive-Yearly.md)

### ADR-048: Admin sign-out, Acknowledge on an incident report, email password reset, and logging who opens a record

The Admin is signed out after 30 idle minutes (amends ADR-015); the Admin can Acknowledge an incident report (amends ADR-038; reversed by ADR-060); passwords can be reset by email when online, with the Admin reset as fallback; disabling an account ends its sessions; the clinician opening a profile or an incident report is audit-logged. Zean, decisions sheet, Thursday, October 29, 2026 — 12:33 PHT. [ADR-048](ADR-048-Admin-Sign-Out-Acknowledge-Email-Reset-And-Logging-Record-Opens.md)

### ADR-049: Clinical record rules: letters, allergies, notes and what the clinic does not add

"Save and approve now"; a warning past 3 days; the approved wording stored; one allergies field and one conditions field that say "None recorded" (amended by ADR-051), with an "avoid if allergic to" tag on medicines (warn, never block); the student's mobile number optional; optional collected-by, stay-home and notes rules; no safety rule engine and no extra emergency fields. Zean, decisions sheet, Thursday, October 29, 2026 — 12:33 PHT. [ADR-049](ADR-049-Clinical-Record-Rules-Letters-Allergies-Notes.md)

### ADR-050: Reports, Dashboard and calendar: exact counts, a cluster alert, weekly and inventory prints, and "Activity calendar"

Exact counts with no masking; a clinician-only cluster alert (3 students, same complaint and grade, 3 days); the Monthly Report gets a weekly breakdown and a monthly inventory print; no Finalize month; the Calendar is renamed Activity calendar. Zean, decisions sheet, Thursday, October 29, 2026 — 12:33 PHT. [ADR-050](ADR-050-Reports-Dashboard-And-Calendar-Exact-Counts-Cluster-Alert-Weekly-And-Inventory-Prints.md)

### ADR-051: Starting numbers, follow-up closing, vitals ranges, automatic archive with 5-year retention, the allergy wording and required marks

Starting values chosen for the clinic (frequent visitor 3 visits in 14 days, follow-ups overdue after 3 days and closed after 7); a Visit/Incident hint ("common and worse"); the clinician picks which entries the Sports Report prints; common vitals ranges as warnings; the yearly import archives missing students automatically after a review list, records kept 5 years from archive and the audit log 10 years; allergies and conditions say "None recorded" instead of "None", also when empty (no three-state control, no warning style) and the student's own number is renamed "Student's mobile number"; the required mark shows only where saving is blocked. Amends ADR-047 and ADR-049. Zean, in chat, Thursday, October 29, 2026 — 13:46 PHT. [ADR-051](ADR-051-Starting-Values-Follow-Up-Closing-Vitals-Ranges-Automatic-Archive-And-Required-Marks.md)

### ADR-052: Backup locations are chosen in the system and the folders are created automatically

The clinician chooses, adds and edits the internal and external backup locations on the Backup screen; the system creates a `.cliniq` folder structure on each (backups by year and month, logs, a marker file) and keeps the latest 60 backups per location. Still local, no cloud, no extra copy (ADR-039). Zean, in chat, Thursday, October 29, 2026 — 22:15 PHT. [ADR-052](ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md)

### ADR-053: Extra complaint tags, staff wording, Admin counts, two patient tables and the PE wording

Up to 3 extra complaint tags on a visit (reports count the main complaint); the staff type "Other"; "Returned to work" for staff; the Admin's totals leave staff incidents out; two patient tables in the ERD; the PE wording marked "to confirm"; the printable Monthly Report is enough for now. Zean, in chat, Thursday, October 29, 2026 — 22:15 PHT. [ADR-053](ADR-053-Extra-Complaint-Tags-Staff-Wording-Admin-Counts-And-Two-Patient-Tables.md)

### ADR-054: The student's own number is dropped, an optional birthdate is added, and the age group follows the age

The school's masterlist has no student phone number but has birthdates, so the student's own number is removed (parents stay reachable through the emergency contacts; staff keep theirs) and an optional birthdate is added. The profile header shows the age, the full date only appears in the profile details, the Edit form and the profile printout. The vitals age group follows the age (under 6, 6 to 12, 13 and over) and falls back to the grade when there is no birthdate. Zean, in chat, Friday, October 30, 2026 — 21:03 PHT. [ADR-054](ADR-054-Student-Own-Number-Dropped-Birthdate-Added-Age-Group-By-Age.md)

### ADR-055: The Monthly Report's weeks run Sunday to Saturday

The weekly breakdown now follows the Activity calendar: Sunday to Saturday, clipped to the month, so October 2026 reads 1-3, 4-10, 11-17, 18-24 and 25-31. The Dashboard Trends month chart is to follow it (Zean, Saturday, October 31, 2026; built).

### ADR-056: Backend preparation: Sanctum SPA cookie mode, a separate `backend` branch, nothing wired to the frontend, and no migrations before the ERD is approved

**Current status (Wednesday, November 18, 2026 — ADR-081):** this is historical preparation context. `main` now holds the backend and its connected frontend; new work uses a short `feat/*` branch from `main`. The approved ERD released the migrations, and the backend implements the API Contract.

The backend signs the browser app in with Sanctum's cookie mode (7-day session, CORS from one explicit origin with credentials). All backend work happens on a branch called `backend`, changes only `backend/`, and is not connected to the frontend yet. The first round is the foundation only (scaffold, modular folders, configuration, CORS, middleware, one error format, the audit-log service contract, a health route, tests); the ERD is reviewed first and no migration is built until the team approves it. Zean, in chat, Saturday, October 31, 2026 — 18:10 PHT. [ADR-056](ADR-056-Backend-Preparation-Sanctum-SPA-Cookie-Mode-Own-Branch-Nothing-Wired-No-Migrations-Before-ERD-Approval.md)

### ADR-057: Backend answers: fixed 7-day session, new error codes, deferred HTTPS, masked LRN, retention, and the ERD approved

The session ends 7 days after sign-in however active the user is. Three error codes join the envelope. Development stays on Zean's machine, and HTTPS on the LAN waits for a deployment with real data. Lists carry the masked LRN, with a Staff-only flag for the printouts of ADR-044. Staff-patient records are kept 5 years, and the audit log 10 years, settled. The ERD approval checklist is answered, and the ERD, Data Dictionary, Reference Schema and diagrams are approved, which releases migrations. The audit log stores the actor's role (amends ADR-017), list rows carry no health fields, and a reschedule keeps the stay-home flag. Zean, in chat, Sunday, November 1, 2026 — 01:23, 01:39 and 02:15 PHT. [ADR-057](ADR-057-Backend-Answers-Fixed-Session-Retention-And-ERD-Approval.md)

### ADR-058: The name-correction reason goes in the audit log

The audit summary of a name correction carries the reason, never the old or new name. It reverses API contract Q3 and is the one exception to ADR-017.

### ADR-059: A student's emergency contact is optional at saving

A student saves with no emergency contact; a started contact must be complete. The record stays flagged Incomplete until one is added.

### ADR-060: The Principal signs the printed report; no on-screen Acknowledge

The system has no Principal acknowledgement of reports. The clinician approves and prints, and the Principal signs the paper copy. Reverses item 2 of ADR-048. Zean, in chat, Sunday, November 1, 2026 — 12:09 PHT. [ADR-060](ADR-060-Principal-Signs-The-Printed-Report-No-On-Screen-Acknowledge.md)

### ADR-061: A large stock write-off needs a written note

A removal of 25% or more of an item on hand, or one that empties it, needs a note of at least 20 characters and is flagged in the audit. Sunday, November 1, 2026 — 13:03 PHT. [ADR-061](ADR-061-Large-Stock-Write-Off-Needs-A-Written-Note.md)

### ADR-062: One colour for each meaning, with a darker shade for text

Each meaning has an accent, a fill and a darker text shade; icons use the text shade. Warning is now `#E9882F` and never carries text. Complete is green, low stock is warning and Expired is solid red. Sunday, November 1, 2026 — 22:36 PHT. [ADR-062](ADR-062-One-Colour-For-Each-Meaning.md)

### ADR-063: Staff patients record sex, and the by-sex counts include them

Sex is required on the staff form. By-sex counts cover everyone, with Students and Staff as the two parts; the Admin's incident counts still leave staff out. Amends ADR-043 and changes the ERD after its approval. Zean, Monday, November 2, 2026 — 04:53 PHT. [ADR-063](ADR-063-Staff-Patients-Record-Sex.md)

### ADR-064: Names are stored as first name, last name and an optional middle name

Students and staff: First and Last name required, Middle name optional; the full name is built on read as "First Middle Last", never stored. Lists sort by last name, then first name; search matches any part. A name correction names the changed part. Amends ADR-058's wording; settles ERD D-15 for the frontend. Zean, Wednesday, November 4, 2026 — 22:25 PHT. [ADR-064](ADR-064-Names-Stored-As-First-Last-And-Middle-Name.md)

### ADR-065: Everything on Incident Stage 2 is optional; the "Nothing further was needed or done" tick is removed

Stage 2 completes with nothing filled, and an empty completed record can be approved after a check note. Reverses panel review IN-3 and R24; older reasons are kept and printed. [ADR-065](ADR-065-Incident-Stage-2-Care-Is-Optional.md)

### ADR-066: Account menu in the header; users change their own name, picture and password

The header's avatar, name and role open one menu (Edit profile, Change password, Keyboard shortcuts, Report an issue, Privacy Policy, Sign out), the same for every role. Edit profile is a dialog: own display name and picture, audited by field name; username and role stay Admin-only. [ADR-066](ADR-066-Account-Menu-And-Own-Profile.md)

### ADR-067: Staff records have a record status and their own Incomplete Records page

A staff record with no emergency contact (or no sex, on old records) is Incomplete. The Staff List shows a Record status column and filter; its "Incomplete records (N)" button opens `/staff/incomplete`, laid out like the student queue, where a record is resolved when Edit Staff saves it complete (who and when are kept). Edit Staff marks the gaps in red and opens on the first; saving never blocks. Amends ADR-043. [ADR-067](ADR-067-Staff-Record-Status-And-Incomplete-Filter.md)

### ADR-068: The Adjust Stock note is optional

The Adjust Stock note is optional for every reason, including Other and a large write-off; the reason says why. A large write-off is still flagged "Large write-off" in the Audit Log. Amends ADR-061. [ADR-068](ADR-068-Adjust-Stock-Note-Is-Optional.md)

### ADR-069: Staff can be imported from a CSV, adding and updating only

Import Staff List (`/staff/import`) works like the student import: file, columns, preview, apply. A row matches by Staff No., else by name and type, else is added; staff missing from the file are left alone; a file's contact never replaces one CLINIQ has. Amends ADR-043. [ADR-069](ADR-069-Staff-List-Import.md)

### ADR-070: "Symptoms" and "Released to" are labels only; the Clinic Overview print moves to Reports; no pain rating

Complaint reads Symptoms and Collected by reads Released to everywhere people read them; data names and the ERD are unchanged (one label module, `lib/labels.ts`). "Other" as the relationship asks who. The Dashboard print moves to a Clinic Overview report in Reports (amends ADR-045). A pain rating was declined. [ADR-070](ADR-070-Consultation-Wording-Dashboard-Print-Moves-To-Reports.md)

### ADR-071: Suggested medicines come from "Commonly used for" tags on each item

Staff tag items with symptom options; the Visit form's picker lists matching items first under "Suggested for these symptoms" and the rest behind "Show all medicines". Search covers every item; nothing is hidden, disabled or blocked; allergy and stock warnings are unchanged (relates to ADR-018, ADR-049). [ADR-071](ADR-071-Suggested-Medicines-From-Item-Tags.md)

### ADR-072: One Archive page by school year, with the school year's dates in settings

The school year (June 15 to April 14 by default) is a Staff setting; a year runs to the day before the next start. Archived students and staff store `archivedAt`, `archiveReason` and `archivedSchoolYear`, so changing the dates never moves them. One read-only `/archive` page (switcher; Students, Staff, Reports, Audit log tabs), reached from the sidebar and the Student List. Relates to ADR-047, 051, 057. [ADR-072](ADR-072-Archive-By-School-Year.md)

### ADR-073: Password recovery uses an authenticator app; the email reset of ADR-048 is replaced

Every role can set up an authenticator app (QR code, 8 one-time recovery codes) from the account menu. "Forgot password?" takes the username and a 6-digit or recovery code, offline; failures share one message and the sign-in lockout. Sign-in is unchanged. The Admin should set it up. [ADR-073](ADR-073-Password-Recovery-With-An-Authenticator-App.md)

### ADR-074: No Clinic Overview printout

Reports keeps four tabs: Monthly Report, Incident register, Symptom summary, Inventory sheet. The Clinic Overview tab of ADR-070 repeated them, so it and `DashboardPrint` were removed; the Dashboard prints nothing. Supersedes ADR-045. [ADR-074](ADR-074-No-Clinic-Overview-Printout.md)

### ADR-075: Staff start each school year by hand

Staff end a school year by hand ("End school year": today is the last class day, then the break) and start the next by hand after the break ("Start school year"); nothing changes by itself. The date settings give both due days. Staff get a short Dashboard banner 7 days before each, which turns to a warning once overdue. Records made in the break stay in the ended year. Each start is stored and audited. Amends ADR-072. [ADR-075](ADR-075-School-Year-Started-By-Hand.md)

### ADR-076: Staff record reviews live in their own table

The staff Incomplete Records queue (ADR-067) gets its own table, `staff_record_reviews` (`staff_id` to `personnel`, CASCADE). It mirrors the student review table without the import columns, and keeps one open review per staff record. Rows open and resolve on the staff save and import; there is no flag endpoint. A shared table and reusing the student table were rejected. Settles counter-check C-1. [ADR-076](ADR-076-Staff-Record-Reviews-In-Their-Own-Table.md)

### ADR-077: The Admin's Reports page is a month drop-down with the monthly reports, view only

The Admin sees a Report month drop-down (the current school year, newest first, then earlier recorded years) and the four monthly reports as a list. Open shows the Staff printout component as an on-screen A4 sheet with Back, with masked LRNs and no Print, Save, Download or export. Staff-only report routes redirect the Admin to `/reports`. Refines ADR-074 and ADR-038. [ADR-077](ADR-077-Admin-Reports-Month-List-View-Only.md)

### ADR-078: Staff are signed out after idle time (default 60 minutes); idle times are settings

Both roles are signed out after idle time: Staff after `idleSignoutMinutesStaff` (60) and the Admin after `idleSignoutMinutesAdmin` (30), each 10 to 240 whole minutes. Staff edit them on a new Settings page; the Admin reads them; changes are audited by field name. Keys, pointer, scroll, touch and API calls count as activity. A warning with a live countdown comes two minutes before (Stay signed in, Sign out now, Escape stays) and says when unsaved changes will be lost. The audit entry is "Signed out (idle)". The 7-day maximum stays. Each covering person has their own Staff account. Amends ADR-015 and ADR-048. [ADR-078](ADR-078-Staff-Idle-Signout-Idle-Times-Are-Settings.md)

### ADR-079: CLINIQ is deployed on the clinic PC only; the Principal gets a monthly PDF

CLINIQ runs on the clinic PC only, at `http://localhost`: no LAN access, no fixed address or hostname, no HTTPS, inbound connections blocked by Windows Firewall, nothing forwarded from the router. The clinician sends the Principal the Monthly Report as a PDF (printed, or saved with the browser's Save as PDF); the Admin account is used on the clinic PC. The shared, unlocked room needs a Windows password and screen lock, BitLocker on Windows Pro, backups kept away from the room, and one Staff account per person. Joining the school network later is a new decision. Reinforces ADR-029. [ADR-079](ADR-079-Clinic-PC-Only-Principal-Gets-Monthly-PDF.md)

### ADR-081: Backend merged into main; main holds the whole system

The backend and the connected frontend were merged into `main` on Wednesday, November 18, 2026 (merge commit `bc654dd`), because the project is moving to testing and deployment. Before the merge, `main` was tagged `checkpoint-frontend-only-2026-11-18` (`f250ab6`), the last state with the frontend on sample data only. New work goes on short `feat/*` branches merged into `main`; the old `backend`, `feat/connect-frontend` and `feat/build-backend` branches are kept for history. Replaces only ADR-056's own-branch rule; the rest of ADR-056 stands. [ADR-081](ADR-081-Backend-Merged-Into-Main-Main-Holds-The-Whole-System.md)

### ADR-083: Every action's result is a Sonner toast at the bottom right; a successful form resets and goes back to the top

Every action's result (a save, a status change, a copy, a backup, sign out) shows as a toast at the bottom right, sent through `lib/notify.ts`, the only file that uses the Sonner library. Field errors stay beside the fields, plus one "Please check the highlighted fields" toast. Page-load errors keep their Retry. A toast never shows health details, and errors are plain sentences. Each toast has a coloured line that shrinks as its time runs out. After a successful save, a new-record form is cleared to its defaults, an edit form keeps what was saved, and the page goes back to the top. Nothing is cleared after a failure. Thursday, November 19, 2026 — 22:41 PHT. [ADR-083](ADR-083-Action-Feedback-In-Sonner-Toasts-Forms-Reset-And-Scroll-To-Top.md)

### ADR-084: Nothing is given beyond the stock on hand, and every action gets its own toast

A visit, an incident or the Dispense page can no longer give more than the usable stock: the server refuses it, the medicines-given stepper stops at the stock with an error line, and the picker disables out-of-stock items. Inventory shows "Out of stock" instead of "Below zero" and never a negative count. This replaces ADR-018's "below zero warns, never blocks". Toasts are no longer merged by their text, so each action stacks its own toast and closes on time; an id only turns a loading toast into its result. This replaces that sentence of ADR-083. Friday, November 20, 2026 — 20:03 PHT. [ADR-084](ADR-084-No-Dispensing-Beyond-Stock-And-One-Toast-Per-Action.md)

### ADR-085: An Undo on the toast for reversible actions, and archived records can be restored

A reversible action's success toast carries an Undo button for its 8 seconds: account and backup-location enable/disable, Sports Report archive, follow-up status, and student and staff archive. Undo sends the reverse request, so the audit log keeps both entries. New Staff-only routes restore an archived student or staff record ("Restored from the archive"). A follow-up set back to Pending or Completed loses its old reason. Emergency-contact verification was later removed by ADR-088. ADR-089 widens Undo to safe edits, creates, calendar deletion, stock changes, entered-in-error visits, and follow-up rescheduling. Approvals, completed incident Stage 2, backup runs, password resets, and school-year transitions remain one-way.

### ADR-089: Undo for reversible mutations

Successful reversible mutations offer an eight-second Undo. An edit restores its earlier values through the normal update path; newly created records use the module's safe archive or reversal. Calendar deletion keeps and restores the same event; stock changes append compensating ledger entries; an entered-in-error visit can be reinstated if related records have not changed; follow-up rescheduling can cancel the newly created row. A stale Undo refuses with an error, and the audit log keeps both actions. The white toast uses a green Undo text button with a visible focus ring. Wednesday, November 25, 2026 — 17:39 PHT. [ADR-089](ADR-089-Undo-For-Reversible-Mutations.md)

### ADR-090: Field labels do not activate controls

Clicking a label leaves every field alone, including checkbox, radio and toggle controls; direct field clicks still work and the label remains its accessible name. Upload zones use an explicit Browse files button. Thursday, November 26, 2026 — 03:31 PHT. [ADR-090](ADR-090-Field-Labels-Do-Not-Activate-Controls.md)

### ADR-091: Staff may edit two operational warning periods

Settings exposes the already stored upcoming follow-up and supply expiry warning horizons. Staff edit 1–30 and 1–180 whole days; Admin reads. Changes are audited and offer stale-safe Undo. Thursday, November 26, 2026 — 03:31 PHT. [ADR-091](ADR-091-Editable-Operational-Warning-Periods.md)

### ADR-092: The default seed command runs a small Simulation

`migrate:fresh --seed` seeds five linked fictional records per daily-use list and three existing fictional development accounts on a disposable test or scratch database. The seeder skips a populated database and refuses production. Laravel's table drop happens before the seeder guard, so the operator must verify the selected database. Thursday, November 26, 2026 — 03:31 PHT. [ADR-092](ADR-092-Default-Simulation-Seeder.md)

### ADR-093: Stream the complete Audit Log print document

In API mode, the Staff Audit Log Print button opens a private, streamed A4 document containing every matching entry. The server reads 1,000 rows at a time, includes full LRNs only in this printout, and records one print action. Ctrl+P on the screen still prints its visible page. This keeps a five-year, 100,000-entry history printable under PHP's 128 MB memory limit, although browser printing can still take time. Thursday, November 26, 2026 — 08:31 PHT. [ADR-093](ADR-093-Stream-Full-Audit-Print.md)

### ADR-094: Separate incident event, reading, arrival and entry times

Stage 1 saves the patient, complaint, editable actual event time and optional notes; typed readings move to Stage 2, each with its own time. An escalated visit may carry temperature. `created_at` remains immutable, and optional clinic arrival awaits nurse confirmation. Lists and reports group by event time. Thursday, November 26, 2026 — 14:18 PHT. [ADR-094](ADR-094-Incident-Event-And-Entry-Times.md)

### ADR-086: A search box in the top bar finds a student or staff member and opens the profile

Staff get a search box in the top bar (from 1280 px wide) that finds active students by LRN or name and staff by Staff No. or name, using New Visit's patient search (8 results, masked numbers, nothing medical, 250 ms typing pause). Picking a result opens the profile. The Admin gets no box. No API change. Sunday, November 22, 2026 — 01:59 PHT. [ADR-086](ADR-086-Top-Bar-Search-For-Students-And-Staff.md)

### ADR-087: A student search by LRN also matches the shown last 4 digits

Typed digits find a student by the start of the full LRN, or, up to 4 digits, inside the last 4 that every list shows. Five digits or more match only the start. One rule in the mock (`fullLrnMatchesSearch`) and the backend (`Lrn::searchMatches`), behind the pickers, the top-bar search and the Student List. Sunday, November 22, 2026 — 02:15 PHT. [ADR-087](ADR-087-LRN-Search-Also-Matches-The-Shown-Last-4.md)

### ADR-095: Action menus for crowded secondary actions

Rows and headers keep a direct primary action, Print, and emergency actions. Applicable secondary operations use one right-end, keyboard-accessible ⋮ menu with icon-and-label items; destructive actions are last, while existing confirmations, toasts, Undo, and audit handlers stay. Visit and excuse-letter rows use their titles as direct navigation links instead of menuing View links. Thursday, November 26, 2026 — 19:48 PHT. [ADR-095](ADR-095-Action-Menus-For-Crowded-Secondary-Actions.md)

### ADR-096: Light semantic backgrounds for result toasts

Result toasts use existing light semantic fills and matching accent borders: green for success, red for error, amber for warning, blue for info. This replaces the earlier white-card rule; dark text, outline icons, countdown lines and Undo styling remain. Thursday, November 26, 2026 — 22:43 PHT. [ADR-096](ADR-096-Light-Semantic-Toast-Backgrounds.md)

### ADR-097: Recover from an out-of-date build in the browser

A tab running a build that `npm run prod` has replaced (left open, or restored by the browser at start-up) reloads once when it needs a deleted screen file, then shows “CLINIQ was updated. Reload to continue.” with Reload and Go to Dashboard, never React Router's developer page. The vhost sends `index.html` with `no-store`. Monday, November 30, 2026 — 04:16 PHT. [ADR-097](ADR-097-Recover-From-An-Out-Of-Date-Build.md)

### ADR-098: A missed nightly backup is caught up, and the schedule is visible

The scheduler checks every minute and backs up once after 16:00 (moved from 18:00: school closes at 5 PM), or within a minute of the PC starting if 16:00 was missed. The Backup page and the Staff Dashboard show the next automatic backup, warn when the scheduler has not run for a day, and name an enabled location (an unplugged drive) with no successful backup in 48 hours. Monday, November 30, 2026 — 05:25 PHT. [ADR-098](ADR-098-Catch-Up-And-Visible-Nightly-Backup.md)

### ADR-099: The backup time and sign-out backup are settings, and backups follow a GFS rotation

Both roles set the daily backup time (any time; a time when the PC is off becomes a catch-up) and turn the backup at every sign-out on or off in Settings, audited. Each location keeps every backup of the last 2 days, then the newest of each day for 30 days, of each week for 12 weeks and of each month for 12 months, instead of the latest 60 files. Monday, November 30, 2026 — 06:05 PHT. [ADR-099](ADR-099-Backup-Settings-And-GFS-Retention.md)

### ADR-100: Screens show the middle initial; printouts, profile headings and forms the full name

Lists, pickers, the Archive, visit and incident screens, dialogs and button names show "First M. Last" (the first letter of the middle name, "Dela Cruz" as "D."). Printouts and document pages, the profile heading and "Full name" field, forms and search keep the full name. The API returns `displayName` beside `fullName`. Monday, November 30, 2026 — 10:06 PHT. [ADR-100](ADR-100-Middle-Initial-On-Screens.md)

### ADR-101: Defense readiness: backup locations Staff only in the API, keep-alive retry and warning, ADR-020's holiday warnings, the API phone rule

The Admin gets 403 on adding, enabling and browsing backup locations and still reads the list, runs and verifies. A failed keep-alive no longer blocks the next one; it is retried once after 5 seconds, then the "Still there?" warning opens. The calendar warns when the holiday list is older than `holiday_stale_days` (45) and, in December, when next year has none. The student and staff saves refuse a non-Philippine contact number with the form's message. The backup zip holds only the dump and manifest (ADR-052 note); Hashids stays cancelled. Tuesday, December 01, 2026 — 00:38 PHT. [ADR-101](ADR-101-Defense-Readiness-Decisions.md)

### ADR-102: Sync the holidays from Settings

Settings gains a "Holidays" section (last successful sync, the source in plain words and its label, the years and holiday count, a failed attempt with a plain reason, the automatic sync line, the next automatic fetch, and a warning when the scheduler is not running). "Sync holidays now", for Staff and Admin, forces a fetch and replaces only this year and next (the hourly job still replaces every year the file lists); one click per 30 seconds per person, one sync at a time across the button, the command and the job; audited with counts only; exempt from Undo like a backup run. An empty source is "off": the button is disabled with the reason and nothing is recorded. The hourly check runs on the hour from 7:00 to 17:00 (school time), with a 10-minute overlap lock. Tuesday, December 01, 2026 — 01:30 PHT. [ADR-102](ADR-102-Sync-Holidays-From-Settings.md)

### ADR-103: One command installs the Windows scheduled task for CLINIQ's scheduler

`npm run scheduler:install` (or a double-click on `scripts\scheduler.bat`) installs the "CLINIQ Scheduler" task, which runs `php artisan schedule:run` every minute as the clinician's Windows account with no stored password, hidden, on battery too, never two at once, and stops a run after an hour. `scheduler:status` reports the task, the app's heartbeat and the services, time zones and queue setting it relies on, and changes nothing. `scheduler:remove` asks first. Tuesday, December 01, 2026 — 09:49 PHT. [ADR-103](ADR-103-One-Command-Installs-The-Scheduler-Task.md)

### ADR-104: Remove the PE/Sports referral flow

Remove the PE/Sports referral page, API and table. Keep Visits and Sports Reports unchanged; the former page URL and API route return not found. The schema has 46 tables, 51 diagrammed relationships and 255 constraint cases. Thursday, December 03, 2026 — 06:45 PHT. [ADR-104](ADR-104-Remove-PE-Sports-Referrals.md)

### ADR-105: Encrypted backups, command-line restore and machine readiness

Encrypt backups before copying them to any location, with the public key on the clinic PC and the private key held offline for command-line restore. The Principal is primary and IT is alternate. Zean chose libsodium, `.zip.enc`, offline custody without a passphrase, and the missing-key warning on Backup. Command-line restore and machine readiness are pending. Wednesday, December 16, 2026 — 00:47:07 PHT. [ADR-105](ADR-105-Encrypted-Backups-And-Command-Line-Restore.md)

Update Wednesday, December 16, 2026 — 16:09:09 PHT: ADR-106 delivered command-line restore. The Windows readiness command now reports system and CLINIQ storage protection, the public backup key, and the scheduled task. The manual USB drill remains the recovery exercise. [Session](../08-Logs/Agent-Sessions/2026-12-16-windows-readiness-and-backup-review.md)

### ADR-106: Restore encrypted backups into a new database

Restore defaults to a new database for inspection. IT can run a drill that cleans up the database or explicitly replace live InnoDB tables after a fresh encrypted backup. A portable PHP script decrypts backups offline. Wednesday, December 16, 2026 — 11:08:01 PHT. [ADR-106](ADR-106-Restore-Into-A-New-Database.md)

### ADR-107 Backup operator attribution and Windows permissions

Manual commands record the Windows process account and SID where available. A system backup triggered by sign-out links to the authenticated logout. IT can enforce Windows access checks before CLINIQ writes sensitive backup or restore files. Wednesday, December 16, 2026 — 16:30:47 PHT. [ADR-107](ADR-107-Backup-Operator-Attribution-And-Windows-Permissions.md)

### ADR-108 Audited Developer Console

Approve a separate localhost developer identity with USB key signing and an authenticator, developer-only GUI restore, audited account controls, and Principal and privacy officer oversight. The developer joins offline backup-key custody. First Admin creation and cancellation are separate from Windows scheduler and backup setup. Implementation is on the feature branch; clinic-PC acceptance remains pending. Wednesday, December 16, 2026 — 22:49:13 PHT. [ADR-108](ADR-108-Audited-Developer-Console.md)

Update Friday, December 18, 2026 — 11:34:33 PHT: GUI migrations use an entered migration-account login for each run through the in-memory worker. Restore accepts a validated local encrypted archive path when the backup history is unavailable.

### ADR-109 Developer Console Installs the Scheduler

The Developer Console can install the Windows scheduler task with the same installer IT runs (ADR-103), under the typed phrase INSTALL SCHEDULER. It needs Apache running as a Windows service; otherwise IT uses `npm run scheduler:install` as before. [ADR](ADR-109-Developer-Console-Installs-The-Scheduler.md)

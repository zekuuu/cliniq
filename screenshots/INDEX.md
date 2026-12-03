# CLINIQ screenshots for the Project Plan

- **Branch and commit:** `feat/remove-pe-referral-screen` at `859c36af` (`main` at `6d3cb1a5` plus the removal of the PE/Sports referral screen), built as a production bundle in a separate folder outside the repository. Earlier sets: `24d2c8e` (November 17) and `23c2fdc` (November 18).
- **Data:** API mode, the real Laravel API on MariaDB, scratch database **`cliniq_check_shots`**, seeded with `DemoSchoolSeeder` (`DEMO_SCHOOL_UNTIL=2026-12-02`, seed 20261116: five school years up to Wednesday, December 2, 2026; 1,273 students, 909 active; 13,954 visits; 170 incidents; one backup location and one Sports Report from the seeder). The first choice, `cliniq_testing`, was emptied by a test run in another session mid-capture. Every person on screen is generated; LRNs are in the reserved test range `9999…`.
- **Accounts:** `demo.nurse`, shown as **Demo Clinician** (Staff, School Clinician), and `demo.principal`, shown as **Demo Admin** (Admin, Principal): role names, as in commit `d14ef76` (Zean, December 2, 2026). The seeder names them otherwise; the two names were set in the scratch database only.
- **Captured:** Thursday, December 3, 2026, about 07:20 to 07:40 (Asia/Manila): all 33 remaining screens retaken, 35 added. Screen 16 (PE/Sports referral) was removed with the screen itself.
- **Clock:** browser (Playwright `clock.setSystemTime`) and API (a capture-only PHP `auto_prepend_file` outside the repository that shifts Carbon and passes the capture environment to Laravel) both start at **Wednesday, December 2, 2026, 13:00**, the last generated day, and run on from there. No application file was changed.
- **Viewport:** 1536 × 960 CSS px, device scale factor 2, Chromium (Playwright), light colour scheme, reduced motion, locale `en-PH`, time zone `Asia/Manila`. Page only, no browser chrome. Every image is PNG, 3072 px wide, with an even height.
- **Single** = one screen, 3072 × 1920 px. **Scrolling** = the whole page in one image: the viewport is grown to the page's height (width unchanged), so the image is that height × 2.

## Styles injected by the capture script (the app itself is unchanged)

1. `details[class*="z-[100]"] { display: none }`: hides the development-only data-mode badge (`DevDataMode.tsx`); a production build does not render it anyway, nor the "Test toasts" panel.
2. `* { animation: none; transition: none; caret-color: transparent }`: stops animations and hides the text caret.
3. Screen 01: the development-only **Demo Accounts** button is hidden if present (it is absent from a production build).

## Records used (internal ids, picked from the database)

| Use | Id | Why |
|---|---|---|
| Student (07, 13, 14, 15) | student `136` (LRN `999900000141`) | One emergency contact, 68 visits, 5 excuse letters, incidents in both stages |
| Staff member (11) | personnel `38` | 27 visits, 2 incidents, 2 follow-ups |
| Visit (14, 15, 35) | visit `4239` | The same student; two supplies given, referred to hospital, approved excuse letter |
| Stage-1 incident (20) | incident `171` | Fall injury, made for this set through the app's own New incident form (Zean's approval); the seeder makes only completed incidents |
| Completed incident (21) | incident `170` | Complete and approved |
| New visit (13) | patient picked by LRN `999900000141`, symptom **Headache** | Headache has a three-step first-aid checklist |

## Screens

| File | Role | Screen | Route | State shown | Type | Pixels |
|---|---|---|---|---|---|---|
| 01_both_login.png | both | Login | `/login` | Logged out, empty fields, Demo Accounts button hidden | single | 3072 × 1920 |
| 02_staff_dashboard-overview.png | staff | Dashboard, Overview | `/` | Overview, default range (Today) | scrolling | 3072 × 2042 |
| 03_staff_dashboard-trends.png | staff | Dashboard, Trends | `/?view=trends` | Trends, Today | scrolling | 3072 × 1998 |
| 04_staff_activity-calendar.png | staff | Activity calendar | `/calendar` | Monthly, Calendar view, December 2026 (visits, holidays, Christmas program) | scrolling | 3072 × 2038 |
| 05_staff_student-list.png | staff | Student list | `/students` | Default list, first page, 10 rows of 909 students (91 pages) | scrolling | 3072 × 1956 |
| 06_staff_add-student.png | staff | Add student | `/students/new` | Empty form | scrolling | 3072 × 2712 |
| 07_staff_student-profile.png | staff | Student profile | `/students/136` | Emergency contact, visit history, excuse letters, incidents (one still at Stage 1) | scrolling | 3072 × 4518 |
| 08_staff_incomplete-student-records.png | staff | Incomplete student records | `/students/incomplete` | Review queue, Open (93) | scrolling | 3072 × 2084 |
| 09_staff_yearly-list-import.png | staff | Yearly list import | `/students/import` | Step 1, no file chosen | single | 3072 × 1920 |
| 10_staff_staff-list.png | staff | Staff list | `/staff` | Default list | scrolling | 3072 × 2060 |
| 11_staff_staff-profile.png | staff | Staff profile | `/staff/38` | Visits, incident, follow-ups | scrolling | 3072 × 3906 |
| 12_staff_visit-log.png | staff | Visit log | `/visits` | Default list (Today) | scrolling | 3072 × 2076 |
| 13_staff_new-visit.png | staff | New visit | `/visits/new` | Patient chosen, symptom Headache, first-aid checklist shown, not saved | scrolling | 3072 × 4772 |
| 14_staff_visit-detail.png | staff | Visit detail | `/visits/4239` | Two supplies given, referred to hospital, approved excuse letter | scrolling | 3072 × 2378 |
| 15_staff_excuse-letter.png | staff | Excuse letter | `/visits/4239/excuse-letter` | Approved letter with its printable view | scrolling | 3072 × 4122 |
| 17_staff_follow-ups.png | staff | Follow-ups | `/follow-ups` | Default list | scrolling | 3072 × 2108 |
| 18_staff_incident-log.png | staff | Incident log | `/incidents` | Default list (Today) | single | 3072 × 1920 |
| 19_staff_new-incident-stage-1.png | staff | New incident, Stage 1 | `/incidents/new` | Empty fast-capture form | scrolling | 3072 × 1958 |
| 20_staff_complete-incident-stage-2.png | staff | Complete incident, Stage 2 | `/incidents/171/complete` | The Stage-1 record made for this set, opened to complete, not saved | scrolling | 3072 × 4322 |
| 21_staff_incident-report.png | staff | Incident report | `/incidents/170/report` | Completed, approved report | scrolling | 3072 × 2664 |
| 22_staff_inventory-list.png | staff | Inventory list | `/inventory` | Default list; expiry and "Out of stock" flags (ADR-084) | scrolling | 3072 × 2204 |
| 23_staff_dispense-log-usage.png | staff | Dispense / log usage | `/inventory/dispense` | Empty form | single | 3072 × 1920 |
| 24_staff_monthly-report.png | staff | Monthly report | `/reports` | Monthly Report tab, December 2026 | scrolling | 3072 × 2368 |
| 25_staff_sports-reports.png | staff | Sports reports | `/reports/sports` | Saved-reports list with the seeded report | single | 3072 × 1920 |
| 26_staff_backup-status.png | staff | Backup status | `/backup` | Latest backup, recent runs, the seeded backup location, retention rule (ADR-098, ADR-099) | scrolling | 3072 × 3088 |
| 27_staff_audit-log.png | staff | Audit log | `/audit-log` | Default list (All), first page | scrolling | 3072 × 2084 |
| 28_staff_settings.png | staff | Settings | `/settings` | Whole page: sign-out, warning periods, automatic backup, holidays (ADR-091, ADR-099) | scrolling | 3072 × 2974 |
| 29_admin_dashboard.png | admin | Dashboard | `/` | Admin's Clinic Overview, Today | single | 3072 × 1920 |
| 30_admin_student-list-read-only.png | admin | Student list (read only) | `/students` | Admin's read-only list, first page, 10 rows of 909 students | scrolling | 3072 × 1956 |
| 31_admin_reports.png | admin | Reports | `/reports` | Report month drop-down, December 2026 | single | 3072 × 1920 |
| 32_admin_user-accounts.png | admin | User accounts | `/users` | All 27 accounts | scrolling | 3072 × 3660 |
| 33_admin_add-user.png | admin | Add user | `/users/new` | Empty form with role selection | single | 3072 × 1920 |
| 34_admin_archive.png | admin | Archive | `/archive` | Current school year, Students tab | scrolling | 3072 × 2600 |
| 35_staff_visit-detail-action-menu.png | staff | Visit detail, action menu open | `/visits/4239` | The "More actions" kebab menu open (ADR-095) | scrolling | 3072 × 2378 |

Skipped: none of the agreed screens. Role variants (Staff Archive; Admin Incident log, Audit log, Settings) stay out at Zean's choice. The Audit Log print preview (ADR-093) was asked for but not captured: in API mode Print opens a server-streamed document of every entry (about 46,700) in a new window; see Known issues in the session log.

## Notes

- **Retaken on Thursday, December 3, 2026: all 33 screens, plus 35** (Zean's choice), because nearly every screen changed since `23c2fdc` (Undo toasts, kebab action menus, incident Stage 1 and 2 times, middle initials, backup schedule and settings, warning periods, Holidays in Settings) and the data and account names changed for all of them. The old set is kept outside the repository until approval.
- Screen 28 now captures the whole Settings page, so the lower sections Zean asked for (warning periods, automatic backup, holidays) are in it; no separate image was added.
- **Times from the real clock**, not the shifted one: rows written during the capture (the audit log's sign-ins and the two seeder rows at 11:39 PM, the Stage-1 incident's "Recorded at 8:09 PM", the users' last logins) show the evening of December 2, because the database stamps them with its own time. Visits in the generated day run past 13:00.
- **Real-life states shown as they are:** the dashboard chips and Backup page say automatic backups are not running (no scheduler on the capture machine); the Settings Holidays card and the calendar say the holiday list is out of date (seeded sync date June 1, 2022); the avatar dot is the "authenticator not set up" reminder.
- **Rate limits:** screens 18, 27 and 28 hit 429 during the run and were retried; 27 was retaken alone after `php artisan cache:clear`.
- Emergency-contact names and mobile numbers on 07, 13 and 20 are generated by the seeder.
- Long inner lists keep their designed height; only the page itself is expanded.

## Retake

```
cd screenshots/_capture
npm install                      (once; Playwright and Chromium only here)
set CLINIQ_CAPTURE_PASSWORD_STAFF=...  (demo.nurse's password, never stored in a file)
set CLINIQ_CAPTURE_PASSWORD_ADMIN=...  (demo.principal's password)
set CAPTURE_OUT=<staging folder>      (optional; default is this folder)
node prepare-stage1.mjs          (once per fresh database: one Stage-1 incident for screen 20; put its id in config.json)
node capture.mjs                 all screens
node capture.mjs 07 13           only those numbers
```

`config.json` holds the base URLs, the usernames, the starting clock, the record ids above and the pause between screens. Servers used: the production bundle served by `vite preview --outDir <scratch> --port 5190` (built with `VITE_API_MODE=api`, `VITE_API_URL=http://localhost:8002/api`), and the API through `php -d memory_limit=512M -d auto_prepend_file=<prepend.php> -S 127.0.0.1:8002 vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` from `backend/public`, with `APP_ENV=testing`, `DB_DATABASE=cliniq_check_shots`, `CORS_ALLOWED_ORIGINS=http://localhost:5190`, `SANCTUM_STATEFUL_DOMAINS=localhost:5190`, `CAPTURE_CLOCK=2026-12-02T13:00:00+08:00` and `CAPTURE_STARTED=<unix seconds>`. Under `php -S` Laravel does not see these variables unless the prepend file copies them into `$_SERVER` and `$_ENV`. Clear the app cache after moving the clock.

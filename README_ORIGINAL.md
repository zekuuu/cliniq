Last checked on branch `fix/defense-readiness` (from `main` `8f5cfe12`, uncommitted) on Tuesday, December 01, 2026 — 00:38 PHT for ADR-101. Before that, checked against `main` at `182bb23d` on Monday, November 30, 2026 — 18:26 PHT for ADR-097 to ADR-100 and the Facts sheet. Earlier checked against the local working tree of `feat/session-stability` (at `main` `960db50c` plus uncommitted changes) on Saturday, November 28, 2026 — 19:14 PHT for the session-stability fixes and the Facts sheet. Earlier checked against the current `main` working tree on Friday, November 27, 2026 — 07:22 PHT for Visit and Incident list navigation, the letter-status API contract and the Facts sheet.

Earlier checked against `staging` on Thursday, November 26, 2026 — 22:13 PHT; the earlier branch checks are recorded below.

This is the longer overview of CLINIQ. The root [README.md](./README.md) is the short, current one, with the full status list (built, decided, not started). Earlier checked against the code on Monday, November 23, 2026 — 18:07 PHT for the docs-only sync of `main` at `0a178b0` (9 documentation commits committed; no product behavior, ADR, route, or number changes); on Sunday, November 22, 2026 — 14:29 PHT for the docs-only sync of `main` at `9da38fa` (the generated Project Plan and SRS copies now live in their section folders; no product behavior or Facts-sheet number changed); on Sunday, November 22, 2026 — 02:22 PHT for the docs sync of `main` at `1c41f73` (ADR-085 to ADR-087: Undo and restore, the top-bar search, the LRN last-4 search); on Sunday, November 22, 2026 — 00:52 PHT for the docs sync of `main` at `b9fd646` (ADR-084, the realistic five-year demo school to February 28, 2027); on Friday, November 20, 2026 — 01:54 PHT for the docs sync of `main` at `533df61` (ADR-082, ADR-083, the emergency-contact check, the demo seeder) and the Overview's frequent-visitor pager; on Thursday, November 19, 2026 for the paged lists and the speed run only (ADR-082); on Wednesday, November 18, 2026 for where the code lives only (the merge into `main`, ADR-081); on Tuesday, November 17, 2026 for the changes of the follow-ups and load run (`feat/connect-frontend` at `759781e`, committed Tuesday, November 17, 2026 — 05:27 PHT; see `08-Logs/Load-Test-Nov16/NOTES.md`); otherwise as on Sunday, November 15, 2026 (the `backend` branch at `397e000`, which has `main` merged in). Numbers come from the [Facts sheet](./CLINIQ-Knowledge-Base/00-Project-Core/Facts-Sheet.md).

<div align="center">

# CLINIQ

Earlier checked against the code on Thursday, November 26, 2026 — 08:41 PHT (ADR-088 through ADR-093, performance and streamed Audit Log print).

### Intelligent Clinic Tracking and Monitoring System

Built for **Mendez Christian Academy** — Asis III, Mendez, Cavite, Philippines

*A CvSU–CEIT Software Engineering II capstone project*

<br/>

![React](https://img.shields.io/badge/React-20232A?style=for-the-badge&logo=react&logoColor=61DAFB)
![TypeScript](https://img.shields.io/badge/TypeScript-3178C6?style=for-the-badge&logo=typescript&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-646CFF?style=for-the-badge&logo=vite&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?style=for-the-badge&logo=mariadb&logoColor=white)

![Status](https://img.shields.io/badge/status-frontend%20on%20sample%20data%20or%20the%20API%20%C2%B7%20backend%20built%20and%20connected-yellow?style=flat-square)
![Deployment](https://img.shields.io/badge/deployment-clinic%20PC%20only-blue?style=flat-square)
![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)

</div>

<br/>

## 📖 About

**CLINIQ** replaces a Philippine private school clinic's manual, paper-and-Excel workflow with a system hosted on the clinic's own computer and used only there (`http://localhost`, ADR-079), built around one hard constraint: **one nurse, one shared workstation, ~900 students, and effectively no budget for new hardware.**

It exists to solve four problems identified in a weighted SWOT analysis — in order of priority:

| # | Problem |
|---|---|
| 1 | ⏱️ Time-consuming manual processes |
| 2 | 👤 Insufficient manpower |
| 3 | ⚠️ High risk of human error |
| 4 | 💻 Overdependence on a single device/system |

Every feature in this project — down to individual UI decisions like *which screens show a student's name versus just their ID number* — traces back to one of these four.

<br/>

## ✨ Key Features

<table>
<tr>
<td width="50%" valign="top">

**🩺 Core Clinic Operations**
- Student health records with duplicate detection
- Visit logging with an embedded first-aid checklist
- Two-stage emergency response (fast-capture now, complete later)
- Excuse letter generation, review, and print (every printout is a proper A4 document)
- Follow-Up Handling with built-in reminders (no SMS/push required)
- Teachers and other school staff as clinic patients, with their own Staff List (ADR-043)
- Yearly student list import and staff list import (ADR-047, ADR-069)
- Archive by school year; school years ended and started by hand (ADR-072, ADR-075)

</td>
<td width="50%" valign="top">

**📊 Operational Tools**
- Medicine & supply inventory with auto-decrementing stock and expiry tracking
- Clinic Overview Dashboard — Overview and Trends views: alerts and symptom trends
- Activity calendar — a separate screen for school events, national holidays and visit activity (ADR-032, ADR-050)
- Four monthly reports to print or save as PDF for the Principal; the Admin reads them on screen (ADR-077, ADR-079)
- Automated backup verification with a guided recovery checklist
- Password recovery with an authenticator app, idle sign-out per role, and an audit log of every change (ADR-073, ADR-078)

</td>
</tr>
</table>

> Every feature above is built in the frontend and runs on sample (mock) data by default. The backend behind it is built too (phases B0 to B10, 141 routes, 265 tests passing in the run recorded on Saturday, November 28, 2026) and saves to MariaDB, and the screens can run on it behind a mock/API switch (ADR-080). That code is on `main` since Wednesday, November 18, 2026 (ADR-081, [where the code lives](./README.md#where-things-live)). What is decided but not built is listed in [README.md](./README.md#decided-not-built).

<br/>

## 🖼️ Screenshots

Taken from the running app on sample data (no real names). More, and both roles: [`03-Design/assets/screens/`](./CLINIQ-Knowledge-Base/03-Design/assets/screens/).

| | |
|---|---|
| ![Sign-in screen with the username and password fields](./CLINIQ-Knowledge-Base/03-Design/assets/screens/login.png) | ![School Clinician's Dashboard, Overview view, with the activity summary](./CLINIQ-Knowledge-Base/03-Design/assets/screens/dashboard-staff.png) |
| ![New Visit form with the symptom field and the first-aid checklist](./CLINIQ-Knowledge-Base/03-Design/assets/screens/new-visit.png) | ![Inventory list with stock and expiry flags](./CLINIQ-Knowledge-Base/03-Design/assets/screens/inventory.png) |

> 📋 Full breakdown of every module, every operation, and exactly who can access what: [`CLINIQ-Knowledge-Base/01-Requirements/Features/Module-Overview.md`](./CLINIQ-Knowledge-Base/01-Requirements/Features/Module-Overview.md)

<br/>

## 🛠️ Tech Stack

| Layer | Technology | Why |
|---|---|---|
| 🎨 Frontend | React + TypeScript, built with **Vite** | Modern SPA tooling, static build output — no Node runtime needed in production |
| 💅 Styling | Tailwind CSS | Utility-first, fast to build a consistent design system on |
| ⚙️ Backend | Laravel 13 (PHP), every module built and tested, connected behind a switch (ADR-080) | Batteries-included framework, small-team-friendly |
| 🔐 Auth | Laravel Sanctum, SPA cookie mode (ADR-056) | Cookie sessions for the browser app; no API tokens |
| 🗄️ Database | MariaDB (XAMPP), MySQL-compatible; 47 tables approved, migrated and checked against the reference schema | XAMPP ships MariaDB; Laravel reaches it through its MySQL driver |
| 🔄 Data fetching | TanStack Query, for the seven server-paged lists (ADR-082) | Caches each page and keeps the previous page on screen while the next loads |
| 🔔 Toasts | Sonner (ADR-083, ADR-084) | One bottom-right toast per action, with a timer |
| 📈 Charts | Chart.js + `react-chartjs-2` | Smaller bundle, Canvas rendering — matters on a 4GB RAM workstation |
| 🧪 Testing | Vitest + RTL (frontend) · Pest (backend) | |
| 🏠 Local Dev | XAMPP, standardized across every machine | Matches the client's actual production environment |
| ☁️ Deployment | The clinic PC only, at `http://localhost`; no LAN, no HTTPS (ADR-079) | Another network or remote hosting would be a new decision |

Every choice above was researched, not assumed — see [`ADR-007`](./CLINIQ-Knowledge-Base/06-Decisions/ADR-007-Stack-Finalization.md) for the full reasoning.

<br/>

## 📁 Project Structure

```
CLINIQ/
├── 🤖 AGENTS.md                 → start here if you're an AI coding agent
├── 🤖 CLAUDE.md                 → identical to AGENTS.md (Claude Code auto-loads this one)
├── 📄 README.md                 → short SRS-support entry point
├── 📄 README_ORIGINAL.md        → you are here (the fuller historical README)
├── 🛠️ setup-step.md             → first-time Windows setup, frontend and backend
├── 🔗 URL-Parameters.md         → active query parameters
├── 📄 COMMANDS.md               → every command and script
├── 📄 CONTRIBUTING.md           → how to contribute
│
├── 🎨 frontend/                 → React + TypeScript + Vite
│   └── src/features/            → one folder per module, feature-based structure
│
├── 📦 package.json              → dev, prod and the docs:* checks
├── 🛠️ scripts/prod.mjs          → npm run prod: builds the frontend into backend/public
├── 🖼️ screenshots/              → screenshots of the major screens (INDEX.md)
│
├── ⚙️ backend/                  → Laravel API
│   ├── app/Modules/             → one folder per module, mirroring the frontend
│   └── app/Shared/              → audit log, auth, settings and other shared services
│
├── 🧠 .claude/skills/           → bespoke, CLINIQ-specific agent skills (full list: 04-Development/Skills-Setup.md)
│
└── 📚 CLINIQ-Knowledge-Base/    → the full project knowledge base (Obsidian-compatible)
    ├── 00-Project-Core/         → what this is, for whom, and why
    ├── 01-Requirements/         → functional & non-functional requirements
    ├── 02-Architecture/         → tech stack, system design, database
    ├── 03-Design/               → full design system + reference screens
    ├── 04-Development/          → setup, conventions, phases, skills
    ├── 05-Testing/               → test strategy and test cases
    ├── 06-Decisions/             → every ADR, with reasoning
    ├── 07-AI-Agents/             → agent workflow rules
    ├── 08-Logs/                  → changelog, session logs, open issues
    ├── 09-References/            → the 5 canonical planning documents, in full
    └── 10-Project-Documents/     → Markdown copies of the Project Plan and SRS
```

One repository, not three — frontend, backend, and the knowledge base travel together so documentation can never quietly drift out of sync with the code.

<br/>

## 🚀 Getting Started

> ⚠️ **The frontend runs on sample (mock) data by default.** The backend is built and tested, and the frontend can run on it behind a mock/API switch (ADR-080); both are on `main` since Wednesday, November 18, 2026 (ADR-081). The [database design](./CLINIQ-Knowledge-Base/02-Architecture/Database/ERD.md) is approved, and its migrations run on MariaDB.

**Prerequisites:** Node.js 22.22.2 or a later 22.x, 24.15 or a later 24.x, or 26 or later · Git · for the backend, XAMPP (PHP 8.3 or later, MariaDB) and Composer

```bash
# 1. Clone the repo
git clone https://github.com/zekuuu/cliniq.git && cd cliniq

# 2. Frontend (runs on mock data; no PHP or database needed)
cd frontend
npm ci
npm run dev        # http://localhost:5173
npm test           # Vitest + React Testing Library
npm run build      # type-check and production build

# 3. Backend (on main since ADR-081; needs MariaDB, the databases and .env, see below)
cd ../backend
composer install
php artisan migrate        # with the migration account cliniq_migrate
composer test              # Pest, on the cliniq_testing database
php artisan serve          # http://127.0.0.1:8000/api/health
```

First-time Windows setup, step by step: [`setup-step.md`](./setup-step.md). Sign-in accounts for the mock data: [`frontend/src/lib/mock-db/README.md`](./frontend/src/lib/mock-db/README.md).

Creating the database and its accounts, `.env`, and serving the backend from XAMPP's Apache, including *why* each choice was made: [`CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md`](./CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md) and [`backend/README.md`](./backend/README.md)

<br/>

## 🗺️ Development Roadmap

Frontend and backend are built as two coordinated tracks — frontend leads (per feature) so the client sees and approves a working UI before backend logic is finalized behind it.

| Track | Phases |
|---|---|
| 🎨 **Frontend** | `F0` Setup & design tokens → `F1` 5 reference screens → `F2` every remaining screen, module by module → `F3` polish & accessibility *(screens built on mock data; the F3 demo-ready exit check is still open)* |
| ⚙️ **Backend** | `B0` Scaffold → `B1` Database schema *(migrations from the [approved ERD](./CLINIQ-Knowledge-Base/02-Architecture/Database/ERD.md), run on MariaDB)* → `B2` Auth/RBAC → `B3` Audit trail → `B4`–`B10` one phase per module *(all built and audited, and connected to the frontend behind the mock/API switch, ADR-080)* |

Full phase-by-phase detail, dependencies, and the two Phase F0 decisions (now resolved in ADR-012 and ADR-013): [`CLINIQ-Knowledge-Base/04-Development/Development-Phases.md`](./CLINIQ-Knowledge-Base/04-Development/Development-Phases.md)

<br/>

## 👥 Team

**HealWare** is the team behind CLINIQ; its mark is already used as the app's system logo and favicon (see `.claude/skills/cliniq-sidebar-patterns/SKILL.md`).

| | Name | Role |
|---|---|---|
| 🧭 | **Ghenly B. Tinapay** | Project Manager |
| 🔍 | **Christian John C. Lugami** | System Analyst |
| 💻 | **Zean Kurt G. Balboa** | Developer / Tester |

**Client contact:** Ms. Jennesse Baas, School Head Nurse, Mendez Christian Academy (source: [Team and Roles](./CLINIQ-Knowledge-Base/00-Project-Core/Team-and-Roles.md)). In the app her role is named School Clinician.

<br/>

## 📚 Documentation

This project takes documentation seriously — every real decision has a paper trail.

- 📋 **[Project Plan](./CLINIQ-Knowledge-Base/09-References/Canonical-Documents/CLINIQ_Project_Plan.md)** — problem domain, approach, system design, timeline, budget (full revision history included)
- 🧩 **[Modules & Features](./CLINIQ-Knowledge-Base/09-References/Canonical-Documents/CLINIQ_Modules_and_Features.md)** — every module, submodule, and access rule
- 🖥️ **[Frontend Context Brief](./CLINIQ-Knowledge-Base/09-References/Canonical-Documents/CLINIQ_Frontend_Context_Brief.md)** — full spec for an AI coding agent
- 🎨 **[Frontend Design Reference](./CLINIQ-Knowledge-Base/09-References/Canonical-Documents/CLINIQ_Frontend_Design_Reference.md)** — the 5 reference screens, in depth
- 🔬 **[Review of Related Systems](./CLINIQ-Knowledge-Base/09-References/Canonical-Documents/CLINIQ_Review_of_Related_Systems.md)** — 10 existing systems compared, feature by feature
- 🗂️ **[Decision Log (ADRs)](./CLINIQ-Knowledge-Base/06-Decisions/)** — why, not just what
- 📝 **[Changelog](./CLINIQ-Knowledge-Base/08-Logs/Frontend-Changelog.md)** — everything that's happened, in order
- 🔒 **[Privacy Policy](./CLINIQ-Knowledge-Base/09-References/Privacy-Policy.md)** — how the system handles student health data
- 🗄️ **[Database design (approved, ADR-057)](./CLINIQ-Knowledge-Base/02-Architecture/Database/ERD.md)** — ERD, [data dictionary](./CLINIQ-Knowledge-Base/02-Architecture/Database/Data-Dictionary.md), and [reference schema](./CLINIQ-Knowledge-Base/02-Architecture/Database/Reference-Schema.sql)
- 🧭 **[Start Here for the SRS and Project Plan](./CLINIQ-Knowledge-Base/00-Project-Core/Start-Here-For-SRS-And-Project-Plan.md)** — which file to read for each section of the paper
- 🔢 **[Facts sheet](./CLINIQ-Knowledge-Base/00-Project-Core/Facts-Sheet.md)** — every number, computed from the repository
- 🗺️ **[Diagrams](./CLINIQ-Knowledge-Base/02-Architecture/Database/Diagrams/README.md)** — architecture, use cases, activities, data flow, ERDs, sequences and states
- 🔗 **[URL Parameters](./URL-Parameters.md)** — active query parameters, examples, and retired `?screen` history

<br/>

## 📄 License

MIT — see [`LICENSE`](./LICENSE). This was decided directly in the repo (not through this chat/vault workflow) — caught and synced here after checking the live GitHub repo, per the standing rule that the vault must be verified against GitHub before edits, not assumed current.

<br/>

## 🙏 Acknowledgments

- **Ms. Jennesse Baas** and Mendez Christian Academy, for the trust and the real-world constraints that shaped every design decision in this project
- **Prof. Kryss Coleen Creus**, Software Engineering II course adviser, CvSU–CEIT

<br/>

<div align="center">

*Built with care for a clinic that runs on one workstation and one very busy nurse.*

</div>

# Deployment and System Architecture Diagram

Added Tuesday, November 10, 2026 — 17:27 PHT. Sources: [ADR-029](../06-Decisions/ADR-029-Local-Deployment-Roles.md), [ADR-039](../06-Decisions/ADR-039-Backup-Stays-Local-No-Cloud-No-Extra-Copy-Planned.md), [ADR-052](../06-Decisions/ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md), [ADR-056](../06-Decisions/ADR-056-Backend-Preparation-Sanctum-SPA-Cookie-Mode-Own-Branch-Nothing-Wired-No-Migrations-Before-ERD-Approval.md), [ADR-079](../06-Decisions/ADR-079-Clinic-PC-Only-Principal-Gets-Monthly-PDF.md), [Environment Setup](../04-Development/Environment-Setup.md) ("Clinic PC only", "Scheduler on Windows"). Exports: [`Database/Diagrams/Deployment.svg`](Database/Diagrams/Deployment.svg), [`.png`](Database/Diagrams/Deployment.png).

**Figure: CLINIQ on the clinic PC.** Everything runs on one Windows PC. The browser on that PC is the only client; Apache serves the built frontend and the Laravel API from the same origin, `http://localhost`. MariaDB listens on `127.0.0.1` only, and Windows Firewall blocks inbound connections. Task Scheduler runs Laravel's scheduler every minute for the backup due check, the holiday sync and the missed-follow-up close job (ADR-102, ADR-103). Backups write to a second drive or a USB drive kept away from the room. The Principal receives the Monthly Report as a PDF or on paper; no other computer reaches CLINIQ. This is the decided deployment; it is not yet installed on the clinic PC.

```mermaid
flowchart LR
    subgraph PC["Clinic PC (Windows, XAMPP)"]
        BROWSER["Browser<br/>http://localhost"]
        subgraph APACHE["Apache"]
            SPA["Built frontend<br/>(React, static files)"]
            API["Laravel API<br/>Sanctum SPA cookie"]
        end
        DB[("MariaDB<br/>127.0.0.1:3306")]
        SCHED["Task Scheduler<br/>schedule:run each minute"]
        FW["Windows Firewall<br/>inbound blocked"]
    end
    USB[("Backup drive<br/>kept away from the room")]
    PRINCIPAL["Principal<br/>Monthly Report PDF"]

    BROWSER -->|pages| SPA
    BROWSER -->|JSON + session cookie| API
    API -->|cliniq_app account| DB
    SCHED --> API
    API -->|daily backup zip| USB
    BROWSER -.->|print or Save as PDF| PRINCIPAL
```

What is built (checked Tuesday, November 17, 2026 at `759781e`; on `main` since Wednesday, November 18, 2026, ADR-081): the frontend, on sample data by default, and the backend, phases B0 to B10, with its three scheduled jobs (the daily backup at the `backup_time` setting, 16:00 by default, caught up when missed (ADR-098, ADR-099), the 00:15 missed follow-ups and the holiday sync); the frontend runs on the backend behind a mock/API switch (ADR-080). Both are on `main` (ADR-081). During development the frontend runs on Vite's dev server (`http://localhost:5173`) and the backend separately; see [System Architecture](System-Architecture.md).

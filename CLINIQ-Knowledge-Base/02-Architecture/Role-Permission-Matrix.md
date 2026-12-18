# Role and Permission Matrix

Added Tuesday, November 10, 2026 — 17:27 PHT. Sources: the router's role list (`frontend/src/routes/AppRoutes.tsx`, listed in the [Facts sheet](../00-Project-Core/Facts-Sheet.md#signed-in-routes-by-role)), [User Roles and Permissions](../01-Requirements/User-Roles-and-Permissions.md), ADR-029, ADR-033, ADR-037, ADR-038, ADR-042, ADR-043, ADR-066, ADR-072, ADR-073, ADR-077, ADR-078. Exports: [`Database/Diagrams/Role-Permissions.svg`](Database/Diagrams/Role-Permissions.svg), [`.png`](Database/Diagrams/Role-Permissions.png).

**Figure: what each role may do.** Staff (the School Clinician) works every clinic module. The Admin (the Principal) reads a narrower set, manages accounts, and never prints. PE/Sports Instructors have no account.

| Area | Staff | Admin |
|---|---|---|
| Dashboard, Activity calendar | Use, keep events | Read, keep events |
| Students: list and profile | Full | Read |
| Students: add, edit, import, incomplete | Full | — |
| Staff patients | Full | — |
| Visits, excuse letters | Full | — |
| Incidents: log and report | Full | Read |
| Follow-ups | Full | — |
| Inventory | Full | — |
| Monthly reports | Print or save PDF | View by month, on screen |
| Sports Reports | Full | — |
| Archive and school years | Read; end and start years | Read |
| Audit Log | Read | Read |
| Accounts | Own profile only | Manage all |
| Backup | Status, back up now, verify, locations | Status, back up now, verify; locations read only (ADR-101) |
| Settings (idle minutes, warning periods) | Edit | Read |
| Settings (backup time, sign-out backup; ADR-099) | Edit | Edit |
| Settings (Holidays: sync now; ADR-102) | Run | Run |
| Authenticator, own profile, password | Own | Own |
| Print anything | Yes | Never |

ADR-108 adds a separately provisioned Developer outside the clinic user table. The Developer may run the approved operational commands, manage account security, read technical diagnostics, and restore encrypted backups. Clinical records are accessible through audited, masked, read-only View as sessions. Only designated Principal and privacy officer accounts can view and export Developer activity after authenticator proof.

```mermaid
flowchart LR
    S["Staff<br/>School Clinician"]:::staff
    A["Admin<br/>Principal"]:::admin
    D["Developer<br/>USB key + authenticator"]:::staff
    W["Clinic work<br/>visits, incidents, follow-ups,<br/>inventory, staff patients"]
    R["Records to read<br/>students, incidents,<br/>archive, audit log"]
    P["Printouts<br/>monthly reports, letters"]
    M["Monthly reports<br/>on screen only"]
    U["Accounts"]
    B["Backup"]
    T["Settings"]
    O["Maintenance, diagnostics,<br/>account security, restore"]
    V["Read-only View as<br/>masked and audited"]
    J["Developer activity<br/>designated readers only"]
    S -->|full| W
    S -->|full| R
    S -->|print, PDF| P
    S -->|edit| T
    S -->|run| B
    A -->|read| R
    A -->|view| M
    A -->|manage| U
    A -->|run| B
    A -->|read; backup settings edit, holiday sync| T
    D -->|operate| O
    D -->|read| V
    O -->|audit| J
    V -->|audit| J
    A -->|designated and fresh code| J
    classDef staff fill:#E8F5E9,stroke:#1B5E20,color:#1B5E20
    classDef admin fill:#E3F2FD,stroke:#0D47A1,color:#0D47A1
```

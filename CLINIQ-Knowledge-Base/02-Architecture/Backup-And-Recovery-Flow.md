# Backup and Recovery Flow

Added Tuesday, November 10, 2026 — 17:27 PHT. Sources: [ADR-037](../06-Decisions/ADR-037-Backup-And-Audit-Log-For-Both-Roles-Retention-And-Password-Re-entry.md), [ADR-039](../06-Decisions/ADR-039-Backup-Stays-Local-No-Cloud-No-Extra-Copy-Planned.md), [ADR-052](../06-Decisions/ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md), [ADR-079](../06-Decisions/ADR-079-Clinic-PC-Only-Principal-Gets-Monthly-PDF.md), Screen Inventory #32, [Environment Setup](../04-Development/Environment-Setup.md) ("Clinic PC only", "Scheduler on Windows"). The backup run itself is [Activity diagram 9](Database/Activity-Diagram.md#9-backup-run). Exports: [`Database/Diagrams/Backup-Recovery.svg`](Database/Diagrams/Backup-Recovery.svg), [`.png`](Database/Diagrams/Backup-Recovery.png).

**Figure: from daily backup to restored clinic.** The backup runs daily at the `backup_time` setting (16:00 by default; caught up within a minute of start-up when the PC was off, ADR-098, ADR-099), after a sign-out, or on "Back up now", to every enabled location; at least one is a drive kept away from the room. Each location keeps every backup of the last 2 days, then one a day for 30 days, a week for 12 weeks and a month for 12 months (GFS, ADR-099). The Dashboard warns after 48 hours without a good backup, and the Backup page names a drive that missed backups (ADR-098). The guided checklist on the Backup screen verifies a backup. The backend makes real backups (built in B10); on sample data (the default) the screen shows sample records, and on the real API (ADR-080) it shows and runs the backend's backups. Updated Monday, November 30, 2026 — 18:26 PHT.

```mermaid
flowchart TD
    A([Daily time or catch-up, sign-out, or Back up now]) --> B[Zip written to each enabled location]
    B --> C[".cliniq/backups/YYYY/MM; GFS rotation kept"]
    C --> D[Status on the Backup screen and Dashboard]
    D --> E{Good backup in the last 48 hours?}
    E -- No --> F[Warning chip; Staff back up now] --> A
    E -- Yes --> G([Normal work])
    G --> H[Guided recovery checklist]
    H --> I[Confirm the file exists in .cliniq/backups on each location]
    I --> J[Check the size is plausible against the previous one]
    J --> K{Anything missing?}
    K -- No --> L[Record the verification] --> G
    K -- Yes --> M[Notify the School Clinician] --> A
```

The three checklist steps are the ones on the Backup screen today. A step-by-step **restore** procedure (reinstalling on a new PC and loading a backup) is not written yet; it was planned with backend phase B10, which is built without it. When it is, `APP_KEY` must come from the password-protected key file, or every authenticator stops working ([Environment Setup](../04-Development/Environment-Setup.md#authenticator-recovery-the-encryption-key-and-the-administrators-break-glass)).

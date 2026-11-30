# Backup Verification Assistant

## What it is

Shows the state of the latest local backups and walks the user through a guided recovery checklist.

## Screens and who can use them

- Backup Verification: School Clinician and Admin / Principal, with the same abilities (ADR-037). The sidebar's Backup item shows a warning icon when a backup has failed, is missing, or needs verification.

## Rules that matter

- Backups stay on the internal and external drives, with no cloud and no extra copy planned (ADR-039).
- The Backup locations panel (`BackupLocationsPanel.tsx`) adds and disables locations, never edits or deletes them (to change one, add a new one and disable the old), and each change is audited; a backup runs to every enabled location. Each location keeps backups by a GFS rotation: every backup of the last 2 days, then the newest of each day for 30 days, of each week for 12 weeks and of each month for 12 months (ADR-099; it replaced the latest 60 per location of ADR-052).
- The Dashboard warns when the last good backup is over 48 hours old (ADR-037, `config.staleBackupHours`).
- The page shows "Next automatic backup: <date · time>" with a Change time link to Settings, says when "Automatic backups are not running", and names a location with no successful backup within 48 hours (ADR-098). The daily time (16:00 by default) and the backup at sign-out are settings both roles change (ADR-099).

## Data and API files

`api/backupApi.ts`. On sample data (the default) it reads sample backup records from `src/lib/mock-db/`, which has no scheduler and reports one that runs; on the real API (ADR-080) it shows and runs the backend's real backups.

## Printouts and tests

No printout. Tests: `AccessAndBackup.test.tsx`.

## Not built yet

- The data retention policy's purge-tooling threshold (Project Plan, Section 5.3). Real backups and the `.cliniq` folder structure on each location are built in the backend (phase B10).

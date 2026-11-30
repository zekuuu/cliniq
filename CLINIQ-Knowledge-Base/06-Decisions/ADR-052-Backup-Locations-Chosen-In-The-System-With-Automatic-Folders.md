> **Note, Tuesday, December 01, 2026 — 00:38 PHT:** Zean, defense-readiness request ("Dated note, no code"): a backup holds the database dump (`cliniq.sql`) and `manifest.json` with its SHA-256 checksum, and nothing else. There are no uploaded files to copy: profile pictures are data URLs in `users.profile_picture` (the only picture column), the student and staff imports send rows as JSON, and `storage/app/private` and `public` are empty. Where this ADR says a backup also holds "the uploaded files", read it as the dump and the manifest. The same request made the add, enable and folder routes Staff only in the API (ADR-101). Session: [2026-12-01-defense-readiness](../08-Logs/Agent-Sessions/2026-12-01-defense-readiness.md)

> **Note, Monday, November 30, 2026 — 21:02 PHT:** Zean, in chat, answering the open item of the docs sync: backup locations are managed by Staff only ("Staff only"), as item 1 says and as the screen has done since it was built (`BackupLocationsPanel.tsx`, `canManage`); the Admin sees the list read-only and can still run and verify backups (ADR-037). The API's add and enable routes do not yet refuse the Admin (Backend-Issues-and-TODOs, FIX). Session: [2026-11-30-open-items-backup-locations-adr-095-erd](../08-Logs/Agent-Sessions/2026-11-30-open-items-backup-locations-adr-095-erd.md)

> **Note, Thursday, November 19, 2026 — 20:20 PHT:** Zean, in chat: the time in `cliniq-2026-11-19_2014.zip` read like a year ("why is the zip file name 2014", "make it clear"). Backup files are now named `cliniq-YYYY-MM-DD_at_HH-mm.zip`, for example `cliniq-2026-11-19_at_20-19.zip`. Older files keep their names; the oldest-first cleanup still sorts both correctly.

> **Note, Saturday, November 07, 2026 — 06:37 PHT:** professor's consultation of Friday, November 6, 2026 (run by Zean, "Prompt-Frontend-Consultation-Round-3-Nov7", P2.7): a backup location is **never edited**. To change one, add a new location and disable the old one; old backups stay where they were, and each backup run keeps the names of the locations it used, even after one is disabled. "The last enabled location cannot be disabled" (R32) stands. Session: [2026-11-07-consultation-part-2-ux-dashboard-reports-backup](../08-Logs/Agent-Sessions/2026-11-07-consultation-part-2-ux-dashboard-reports-backup.md)

> **Note, Tuesday, November 03, 2026 — 19:49 PHT:** Zean, frontend review round 2, R32: "Block it (Recommended)", and in the review prompt: "much better that they cannot both be disabled". The last enabled backup location can no longer be disabled: the data layer refuses with "Enable another backup location before disabling the last one.", and the Backup page shows its Disable button off with "The only enabled location. Enable another one first." The warning for no enabled location stays for an old saved copy that has none. Session: [2026-11-03-frontend-review-round-2-part-3](../08-Logs/Agent-Sessions/2026-11-03-frontend-review-round-2-part-3.md)

# ADR-052: Backup locations are chosen in the system and the folders are created automatically

**Date:** Thursday, October 29, 2026 — 22:18 PHT
**Status:** Accepted (Zean, in chat, Thursday, October 29, 2026 — 22:15 PHT). Amends ADR-039 (the backup stays local; still no cloud and no extra copy). **Built** Friday, October 30, 2026 — 03:36 PHT on `build/decisions-sheet-answers-oct29` ([Part 6 session](../08-Logs/Agent-Sessions/2026-10-30-decisions-build-part-6-staff-wording-complaints-and-backup.md)) in the mock frontend (writing the files to the drives is backend work, `LATER`).

## Context
The Backup screen assumes one "designated external drive". The open decision "Additional backup layer beyond local + external drive" asked whether to add more. Zean answered: keep the internal and external drives, but let the clinician choose, add and edit which locations are backed up, and have the system create the folders itself in a sensible structure, as most apps do.

## Decision
1. **Backup locations are a list the clinician manages** on the Backup screen: a label (Internal drive, External drive or a name), a path, a status (found, not found, not writable), the last backup time and result, and an enabled switch. Add, edit and disable are audit-logged. A location is never deleted, only disabled. The screen warns when none is enabled.
2. **A backup runs to every enabled location** and shows each result. "Back up now", the nightly backup and the backup at sign-out (ADR-037) all use the same list.
3. **The system creates the folders.** On each location it creates, if missing:
```
<location>\.cliniq\
    cliniq.json                          marker: app, school, structure version, created on
    backups\YYYY\MM\cliniq-YYYY-MM-DD_HHmm.zip
    logs\backup-YYYY-MM.log
```
   Each zip holds the database dump, the uploaded files and a manifest (app version, time, checksum). The oldest backups beyond the latest 60 per location are removed (a starting value in `config`, `backupKeepLast`).
4. **Still local, as in ADR-039:** no cloud, no copy held by the Principal, no extra layer. The locations are the same internal and external drives, now chosen in the system.
5. **A browser cannot write to a drive.** The mock keeps the locations in a PROVISIONAL `backupLocations` list and only draws the screen; the backend lists the drives, creates the folders and writes the files.

## Alternatives Considered
- **A fixed path in code or settings files.** Rejected: the drive letter of an external drive changes.
- **A visible folder named "CLINIQ Backups".** Possible; Zean's example was `.cliniq`. It is hidden by default only on macOS and Linux, so on a Windows clinic computer it stays visible.
- **A cloud or off-site copy.** Rejected earlier (ADR-039) and not reopened.

## Consequences
- The Backup screen gains a locations panel; its text stops saying "the external drive".
- The backend needs a job that creates the folders, writes and checks each backup, and prunes old ones (`LATER` entry).
- The "stale backup" warning reads the newest successful backup across enabled locations.
- Session: [2026-10-29-open-decisions-answered](../08-Logs/Agent-Sessions/2026-10-29-open-decisions-answered.md)

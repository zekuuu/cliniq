# ADR-098: A missed nightly backup is caught up, and the schedule is visible

**Date:** Monday, November 30, 2026 — 05:25 PHT
**Status:** Accepted by Zean in the request: "in everyday, i should be able to know when's the next auto backup, and if it was skip it should automatically back up when the computer open right? what do you think, add implicit that i might have forgotten". From the proposals, Zean chose the next-backup display with catch-up, the "scheduler not running" warning and the per-drive warning, and first kept 18:00. Then: "make the auto backup earlier, since school hours are usually 7am - 5pm" (Monday, November 30, 2026 — 05:37 PHT), so the time is 16:00, an hour before closing. The sidebar badge change was not chosen.
**Amends:** [ADR-037](ADR-037-Backup-And-Audit-Log-For-Both-Roles-Retention-And-Password-Re-entry.md) item 4 and [ADR-052](ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md) item 2; neither is reversed.

**Note (Tuesday, December 01, 2026 — 10:05 PHT):** the every-minute check now uses `withoutOverlapping(10)`, and a backup holds its own 60-minute lock so a long backup never starts twice; see [ADR-102](ADR-102-Sync-Holidays-From-Settings.md), follow-up answer 2. Nothing here is reversed.

## Decision

1. **Catch-up.** The scheduler checks every minute (`cliniq:backup --if-due`). A backup is due when none has run, with any result, since the latest 16:00 that has passed. So the daily backup runs once after 16:00. If the clinic PC was off at 16:00, it runs within a minute of the PC starting again. A sign-out or "Back up now" backup after 16:00 counts, so the PC never backs up twice for the same night. A failed run also counts, so a broken backup is not retried every minute; the Dashboard shows the failure.
2. **The next automatic backup is shown.** The Backup page reads "Next automatic backup: <date · time>". The Staff Dashboard has a chip "Next backup <date · time>" that links to the Backup page. While a missed backup is waiting for its minute, both say so.
3. **A stopped scheduler is reported.** Each check is a heartbeat. With no heartbeat for a day, or none ever, the Backup page and the Staff Dashboard say "Automatic backups are not running". The nightly backup needs the Windows Task Scheduler task of Environment-Setup.md.
4. **A drive that misses backups is named.** An enabled location with no successful backup within the stale limit (`stale_backup_hours`, 48) is marked on the Backup page ("No successful backup here since …. Connect this drive, then choose Back up now."). While the other locations are fine, it also gets a Dashboard chip ("External drive: no backup since …"). A run counts as `ok` when any one location worked, so before this an unplugged external drive went unnoticed.
5. **The time is 16:00** (since ADR-099 the `backup_time` setting), an hour before school closes at 5 PM, instead of 18:00, when the PC may already be off. The Dashboard chip names only the time when the backup is today ("Next backup 4:00 PM"), or "tomorrow 4:00 PM".

## Alternatives Considered

- **Retrying until a backup succeeds.** Rejected: a drive that is always missing would run a backup every minute.
- **The sidebar badge also using the 48-hour rule.** Proposed, not chosen.
- **Keeping 18:00.** Chosen first, then moved to 16:00 so the backup runs during school hours.
- **A setting for the time.** Added by ADR-099 the same day.

## Consequences

The backup status and Dashboard summary carry `schedule`/`backupSchedule`, `laggingBackupLocations`, and each location's `lastSuccessAt` and `lagging` (API-Contract.md). The mock layer has no scheduler and reports one that runs. The canonical Modules & Features (Module 10) and Frontend Context Brief (Backup and Dashboard screens) should mention the catch-up, the next-backup line and the two warnings at their next review.

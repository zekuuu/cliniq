# ADR-099: The backup time and sign-out backup are settings, and backups follow a GFS rotation

**Date:** Monday, November 30, 2026 — 06:05 PHT
**Status:** Accepted by Zean in the request: "the backup time should also be customizable in settings right? and what else, add implicit requests that I might have forgotten". From the proposals, Zean chose the backup time in Settings, retention by days and a switch for the sign-out backup. Zean chose "Any time" for the allowed times and "Both Staff and Admin" for who edits. Asked what common practice is for retention, Zean chose GFS: every backup of 2 days, 30 daily, 12 weekly, 12 monthly.
**Amends:** [ADR-052](ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md) item 3 (the latest 60 backups per location), [ADR-098](ADR-098-Catch-Up-And-Visible-Nightly-Backup.md) item 5 (the time was fixed in `config`), and [ADR-037](ADR-037-Backup-And-Audit-Log-For-Both-Roles-Retention-And-Password-Re-entry.md) (the backup at every sign-out can be turned off). It is an exception to [ADR-091](ADR-091-Editable-Operational-Warning-Periods.md)'s "Staff edit, Admin reads" for the other settings.

## Decision

1. **The daily backup time is a setting** (`system_settings.backup_time`, default 16:00), on the Settings page under "Automatic backup". Any time from 00:00 to 23:59 is accepted. A time when the clinic PC is off becomes a catch-up when it starts (ADR-098). A change takes effect at the next minute's check; a new time that has already passed today with no backup since counts as missed, so the backup runs within a minute.
2. **The backup at sign-out can be turned off** (`sign_out_backup`, on by default): "Also back up at every sign-out".
3. **Both roles change these two settings**, as both run backups (ADR-037). Each change writes an audit entry naming the changed fields (`settings/backup`), never the values. Save offers Undo (ADR-089).
4. **GFS retention replaces "the latest 60 files".** Each location keeps every backup of the last 2 days, then the newest backup of each day for 30 days, of each week for 12 weeks and of each month for 12 months. With sign-out backups, the latest 60 files covered about two weeks; now history reaches back a year in about 55 to 70 files (about 1.2 GB per drive at 18 MB a backup). A file whose name carries no date is never deleted. The rule is fixed in code (`BackupRetention`), not a setting. `backup_keep_last` is removed.
5. **The Backup page** links "Change time" to Settings and states the retention rule.

## Alternatives Considered

- **Only school hours (07:00 to 17:00).** Proposed; Zean chose any time.
- **Staff edits, Admin reads (as ADR-091).** Proposed; Zean chose both roles.
- **Keep every backup for 60 days, or one per day for 60 days.** Offered; GFS keeps a year of history in about the same space.
- **The stale-warning hours as a setting.** Proposed, not chosen; it stays 48.

## Consequences

A data migration adds `backup_time` and `sign_out_backup` and removes `backup_keep_last` (Reference-Schema.sql follows). `GET /api/backups/locations` no longer returns `keepLast`. The canonical Modules & Features (Module 10) and Frontend Context Brief (Settings, Backup) need the settings and the retention rule. The groupmate-owned SRS NFR-05 states the old "latest backups" retention and needs the GFS rule at its next review.

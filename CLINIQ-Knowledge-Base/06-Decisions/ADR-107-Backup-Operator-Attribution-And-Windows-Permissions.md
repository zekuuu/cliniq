# ADR-107 Backup operator attribution and Windows permissions

**Date** Wednesday, December 16, 2026 — 16:30:47 PHT

**Status** Accepted

## Decision

Manual CLI backups and successful restore commands record the Windows process account and SID when available. Web backups use the signed-in CLINIQ account. Scheduled jobs use system attribution. The sign-out worker uses system attribution and a reference linking its backup to the authenticated logout. A worker claims a short-lived ticket once through standard input. The in-process fallback uses the authenticated request's logout reference.

The clinic handover includes Windows effective access checks for the deployed accounts. IT can enable Windows permissions enforcement after rehearsing with those accounts. Enforcement requires a local NTFS directory with approved access rules before CLINIQ writes plaintext backup or restore work, temporary MariaDB credentials, or a new private key. The read-only readiness command checks the app work folders while enforcement is enabled. See [Environment Setup](../04-Development/Environment-Setup.md#check-windows-permissions-at-handover).

The Project Plan's backup and security procedures and the SRS audit trail and backup requirements need review by their owner.

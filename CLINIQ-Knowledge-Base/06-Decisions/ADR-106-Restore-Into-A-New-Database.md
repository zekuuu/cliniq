# ADR-106: Restore encrypted backups into a new database

**Date:** Wednesday, December 16, 2026 — 10:36:38 PHT
**Status:** Accepted by Zean through the question pop-ups, Wednesday, December 16, 2026 — 11:08:01 PHT (recorded).
**Follows:** [ADR-105](ADR-105-Encrypted-Backups-And-Command-Line-Restore.md)

## Request

Zean, Wednesday, December 16, 2026 — 10:15 PHT:

> After the encrypted backups were built, I asked whether the system can restore a backup. It cannot yet: the commit `fecc0c9f` has `cliniq:backup-key-check` (it proves the private key matches the newest backup) but **no restore**.

## Confirmed scope

- “Restore is **command line on the clinic PC only**. **No restore button or screen anywhere in the app.**”
- “**Default behaviour:** restore into a **new, empty database** (never the live one) so it can be inspected first. Replacing live data is a separate, explicit mode.”
- “An old plain `.zip` backup is recognised and refused with a clear message (‘This backup is not encrypted’), not a crash.”
- “Backups use libsodium” and the CLQB v1 format. Restore uses the fingerprint in the file header to identify the required key. The backup's SHA-256 manifest covers the SQL dump.
- The Principal is the primary offline key holder and IT is the alternate. The key has no passphrase (“rely on offline custody”), and they keep old private keys for backups from before a rotation.
- “No field or column encryption; the database stays plain.” Protection comes from BitLocker and encrypted backups.
- “A restore on a fresh PC means: reinstall CLINIQ, put back the original `APP_KEY`, bring the encrypted backup and the private key, run the command.”

## Restore choices

Zean selected these answers:

1. “Prompt for a privileged username and hidden password, then import through a temporary account limited to the new database.” MariaDB diagnostics show the error number, SQLSTATE, and SQL line with safe explanatory text.
2. “Allow an atomic swap only for schemas containing base tables and no views, triggers, routines, or events.” Use maintenance mode and a fresh encrypted safety backup first. Keep the prior database under a dated name and display rollback SQL on a post-swap failure.
3. “REPLACE <live database> WITH <backup name without .zip.enc>.”
4. “Keep regular restores for inspection. Have --drill report counts and the newest visit date, then drop the temporary database.”
5. “Write storage/logs/restore.log and one audit row using the existing update / backup values.”
6. “Clear sessions and personal_access_tokens so everyone signs in again.” The standard file session store is cleared too.
7. “List pending migrations and ask before applying them on an older backup. Refuse a backup containing unknown newer migrations.”
8. “Warn clearly and keep the restored database” if the current APP_KEY cannot decrypt a restored authenticator secret.
9. “Build it and list it. Require sodium, plus ZIP support only for --extract.”
10. “Record them in ADR-106 only.” “Leave the page as it is and document the command.” “Keep the roles in the docs and confirm the names at handover.”

On a disposable MariaDB 10.11.16 instance, a single cross-schema table rename preserved foreign keys. The server refused a cross-schema view rename (1450) and a table move when the table had a trigger (1435). Routines stayed in their original schema. The checked-in CLINIQ migrations define no views, triggers or routines, so live replacement rejects schemas containing these objects. The file cache lock and file maintenance mode survive the database swap.

The Project Plan and SRS are Ghenly's to update. Suggested wording is in the [session log](../08-Logs/Agent-Sessions/2026-12-16-backend-backup-restore-command.md). The deployment acceptance drill is in [Backup and Recovery Flow](../02-Architecture/Backup-And-Recovery-Flow.md#monthly-drill-and-deployment-acceptance).

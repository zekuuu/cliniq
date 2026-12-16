# Build the backup restore command and portable decrypt tool

**Date/Day/Time:** Wednesday, December 16, 2026 — 11:14:02 PHT

**Agent:** Codex

**Task:** Deliver the clinic-PC CLI restore, the drill and live cutover modes, and the offline decrypt tool.

**Status:** Completed in the local checkout. Clinic-PC acceptance with the custody USB stays with IT and the Principal.

**Prompt/Request:** Zean asked to “Build the backup restore command (and a standalone decrypt script)” and to “Ask me about everything that is not already decided below. Never guess.” He answered the access, replacement, phrase, drill, audit, sessions, migrations, APP_KEY, portable script, diagnostics, ADR, Backup page and custody questions in the pop-ups. The accepted answers are in [ADR-106](../../06-Decisions/ADR-106-Restore-Into-A-New-Database.md).

**Files modified:** The BackupVerification command, archive and database import services, backup key reader and safety backup, Artisan registration, backend config, restore and portable-script tests, the portable PHP script and its builder, recovery and deployment documentation, ADR-106 and its index/summary, Changelog, and Issues files.

**Changes made:** Added `cliniq:backup-restore` with new-database mode, a drill that cleans up the schema, and an explicit live swap. The command prompts for the privileged account and imports as a temporary, schema-limited account. Live replacement takes the shared backup lock, enters maintenance mode, requires an encrypted safety backup, uses a single MariaDB table rename, clears sessions, writes outside and in-database audit records, and prints rollback SQL after a cutover failure. Added a portable decrypt script that bundles the same CLQB format code as the app.

**Reason:** Let IT verify an encrypted backup before any change to the live clinic database and rehearse recovery with the Principal's offline key.

**Testing performed:** Windows XAMPP PHP 8.5.12 with sodium and ZIP, and disposable MariaDB 10.11.16 on loopback. Verified a seeded encrypted backup against the pre-backup checksums for all 47 tables. Covered wrong and rotated keys, bad archives, destination and lock guards, migration confirmation, APP_KEY warning, drill cleanup, live replacement and a post-swap audit failure with manual rollback instructions. Portable tests exercised ZIP output, SQL extraction, fingerprints, overwrite protection, and an independently made CLQB header. Full Pest reported 314 passed and one skipped. PHPStan passed. Full Pint flagged existing formatting in VisitController. Frontend checks passed in the preparation session.

**Known issues:** The previous safety backup and old database are retained for IT. The readiness check and wider security review remain open. The live clinic and demo databases were outside the test instance. The disposable schemas were dropped and the MariaDB lab process was shut down. The synthetic-data directory in Windows Temp remains after the command runner blocked recursive deletion.

**Next steps:** Record the Principal and IT custodian names at handover. Run the deployment acceptance drill with the real USB key, test sign-in against an isolated restored copy, and rehearse live replacement and rollback on a spare copy. [Recovery procedure](../../02-Architecture/Backup-And-Recovery-Flow.md)

**Needs her decision:** Proposed Project Plan/SRS wording for Ghenly: “IT restores an encrypted CLINIQ backup from the clinic PC command line into a new database for verification. The Principal holds the private key offline, and IT is the alternate custodian.” Proposed UAT: create a real encrypted backup, restore it to a disposable database, confirm the counts and newest visit date, test authenticator sign-in on an isolated copy with the original APP_KEY, remove the drill database, and return the key to offline custody.

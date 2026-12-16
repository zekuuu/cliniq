# Prepare the encrypted-backup restore

**Date/Day/Time:** Wednesday, December 16, 2026 — 10:39:01 PHT

**Agent:** Codex

**Task:** Restore an encrypted CLINIQ backup into a new MariaDB database from the clinic PC.

**Status:** Partial. The archive and import services were verified. The Artisan command, optional modes and standalone script await the operator workflow decisions.

**Prompt/Request:** Zean, Wednesday, December 16, 2026 — 10:15 PHT:

> After the encrypted backups were built, I asked whether the system can restore a backup. It cannot yet: the commit `fecc0c9f` has `cliniq:backup-key-check` (it proves the private key matches the newest backup) but **no restore**. ADR-105 and `Backup-And-Recovery-Flow.md` describe a restore that is "pending implementation and verification". I said: "yes do" to a prompt for the restore command and the standalone decrypt script.

Zean asked to stay on `feat/backup-encryption-security`, leave new changes uncommitted, use disposable databases and ask before deciding credentials, live replacement, drill, restore logging, sessions, migrations, authenticator-key handling, script packaging, ADR-105 wording and Backup checklist copy.

**Files modified:** RestoreFiles and RestoreImport in the BackupVerification services, RestoreFilesTest, backend config and .env.example, Module Overview, functional and nonfunctional requirements, Backup and Recovery Flow, Environment Setup, API Contract, Test Strategy, ADR-106, ADR Index, Decisions Summary, Backend Changelog, and both Issues and TODOs files.

**Changes made:** Added CLQB filename and fingerprint checks, private work folders, disk-space checks and a 4 GiB ceiling for expanded SQL, exact ZIP entry and manifest verification, bounded table inventory, and streamed import through XAMPP's MariaDB client with an isolated options file. Recorded the approved new-database default in [ADR-106](../../06-Decisions/ADR-106-Restore-Into-A-New-Database.md).

**Reason:** Prepare the archive and import steps independently of the restore credential workflow and live cutover decision.

**Testing performed:** Used PHP 8.5.12 with sodium and ZIP and a separate MariaDB 10.11.16 process on loopback. An application backup of a Simulation-seeded database restored through the services into a new disposable database, matching the manifest and all 47 pre-backup table checksums. A 32 MiB SQL fixture loaded with a 32 MiB PHP memory limit. A duplicate-row error showed the code, SQLSTATE and line without exposing the fixture value or password. An atomic table rename preserved foreign keys. The server refused cross-schema moves for views and tables with triggers, and routines stayed in their original schema. Backend Pest reported 303 passed and one skipped. PHPStan passed. Pint passed for the changed PHP files. The full Pint run reported formatting in the pre-existing VisitController. Frontend type-check and 1,331 tests passed. Lint reported three existing Fast Refresh warnings and zero errors.

**Known issues:** Full CLI verification still needs an agreed credential workflow and implemented command. A generic live swap cannot carry every type of database object. The ADR-105 wording choice, BitLocker/readiness and the wider security review remain open. The test MariaDB process was shut down. The command runner blocked recursive removal of its synthetic-data directory in Windows Temp (`cliniq-restore-test-5d8658df0c5d478bb2f85315a1af1ed3`).

**Next steps:** Finish through the CLI once Zean answers the pop-up questions. During deployment, make an encrypted backup on the clinic PC, bring the real offline key, restore into a new database, compare counts and newest visit date, verify sign-in on a disposable copy with the original APP_KEY, remove the drill database after checking it, and return the key to offline custody. If live replacement is approved, rehearse the selected process and rollback on a spare copy before using it at the clinic.

**Needs her decision:** Ghenly can add this proposed wording to the Project Plan and SRS: “IT restores an encrypted CLINIQ backup from the command line on the clinic PC into a new database for verification. The Principal holds the private key offline, and IT is the alternate custodian.” Proposed UAT: “Create an encrypted backup, restore it into a disposable database using the real offline key, verify counts and sign-in using the original APP_KEY on the disposable copy, remove the drill database, and return the private key to offline custody.” The canonical documents were left to Ghenly for review.

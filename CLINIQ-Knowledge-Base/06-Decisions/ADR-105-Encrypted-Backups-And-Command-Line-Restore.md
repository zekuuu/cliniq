# ADR-105: Encrypted backups, command-line restore and machine readiness

**Date:** Wednesday, December 16, 2026 — 00:15:17 PHT
**Status:** Accepted by Zean. Backup encryption and custody choices confirmed Wednesday, December 16, 2026 — 00:45:11 PHT. Restore, readiness and security-review follow-up choices are pending.
**Amends:** [ADR-039](ADR-039-Backup-Stays-Local-No-Cloud-No-Extra-Copy-Planned.md) now requires encryption on both local backup drives. [ADR-052](ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md), [ADR-098](ADR-098-Catch-Up-And-Visible-Nightly-Backup.md) and [ADR-099](ADR-099-Backup-Settings-And-GFS-Retention.md) gain an encryption step in the existing backup flow. [ADR-079](ADR-079-Clinic-PC-Only-Principal-Gets-Monthly-PDF.md) gains a read-only machine readiness check.

## Request

Zean's December 15, 2026 post-defense notes:

> data/backup encryption  
> any security to be added if there is

## Decisions

Zean listed these decisions in the follow-up request:

1. “Backups are encrypted. Every backup file is encrypted before it is copied to any location (internal drive, external drive).”
2. “A public/private key pair. The clinic PC holds only the public key, so it can encrypt but cannot decrypt. The private key is held offline by the school's data privacy officer or the school's IT provider, and is needed only to restore.”
3. “No field-level encryption in the database. Search, sorting and report grouping stay unchanged. Protection comes from BitLocker on the PC's drive plus encrypted backups.”
4. “A restore command, run on the clinic PC from the command line only. No restore button anywhere in the app.”
5. “A BitLocker readiness check (no app feature for turning it on; it is a Windows setting).”
6. “A security review: audit and fix the clear items. Fix the low-risk, local, reversible items without asking; ask me before anything risky or behaviour-changing.”
7. “No old backups matter. Only demo data exists, so no migration of old backup files is needed. The restore command should still recognise an old unencrypted `.zip` and say so, not crash.”
8. Zean later answered “Principal and IT.” The Principal is the primary offline holder and IT is the alternate.

### Encryption answers

Zean chose libsodium and asked IT to enable it in XAMPP. Each ZIP is encrypted in chunks with a fresh secretstream key sealed to the public key. Files use the original date and time with `.zip.enc` and a `CLQB` header carrying the format version and key fingerprint. Another file in the same minute gets a numeric suffix. The public key file is `backend/storage/app/keys/backup-public.key`.

Without a public key, log the failed run and say “Add the backup key first.” The explicit local development and test override is the sole plain-file path. Zean said “Rely on offline custody without a passphrase” and “Show the warning on Backup only.” Keep the old private key offline during rotation for files with the old fingerprint.

**Handover clarification, Wednesday, December 16, 2026 — 09:51:49 PHT.** Zean said “it should be just one computer that cliniq will run.” Generate and install the pair from the clinic PC's existing backend. Write the private key directly to the holder's removable drive, then eject it for offline custody after the key check. The clinic PC stores the installed public key on its own drive.

**Handover simplification, Wednesday, December 16, 2026 — 09:59:50 PHT.** Zean asked to minimize the setup commands and remove PowerShell variable steps. First-time handover uses `cliniq:backup-key-setup` on the clinic PC. It asks for only the private-key path on removable storage and installs the matching public key automatically. The separate generate and install commands remain for rotation.

Encryption protects health records if an external drive is lost or stolen or if a backup file is copied, emailed or shared by mistake. The live database remains readable on the running, unlocked workstation. BitLocker, the Windows password and the screen lock protect the workstation in different situations.

## Alternatives considered

- Field or column encryption was considered and not chosen. The clinic keeps its existing search, sorting and reports.
- InnoDB tablespace encryption was considered and not chosen. The project uses workstation disk protection and encrypted backup files.
- A second off-site copy stays outside the scope under ADR-039.

## Consequences

- Module 10 needs encryption for nightly, manual and sign-out backups. Staff and Admin will see the encryption status and key fingerprint on Backup. Restore requires the offline private key.
- The approved scope is recorded in Non-Functional-Requirements.md, Functional-Requirements.md and Module-Overview.md. Backup-And-Recovery-Flow.md and the database and API references must track the implementation.
- Restore privileges and modes, readiness output and detection, and the security-review follow-up still need Zean's answers.
- Ghenly owns the Project Plan and SRS updates. Her proposed wording is in the [session log](../08-Logs/Agent-Sessions/2026-12-16-backend-backup-encryption-security.md).

# Backup operator attribution and Windows permissions

**Date and time** Wednesday, December 16, 2026 — 16:30:47 PHT

**Request** “Design stronger operator attribution for both commands,” “as well as design command enforcement for a fallback,” followed by “do.”

**Status** Completed.

**Changes** Added Windows process attribution to manual CLI backup and restore. The sign-out worker uses a five-minute, single-use ticket and links its system audit event to the authenticated logout. Added opt-in Windows permissions enforcement for backup work, restore work and new private-key destinations, plus read-only work-folder checks in the readiness command. The deployment guide identifies the folders and accounts for IT to verify at handover.

**Verification** The native Windows guard accepted a restricted NTFS folder and rejected a folder granting Everyone access and a missing directory. The running Windows account SID matched backup and restore attribution. The Windows child process created an encrypted backup with a linked system audit event. The disposable restore drill verified 47 tables, dropped the drill database and removed its work files. Focused Pest completed with 295 assertions and no failures. Pest reported the omitted environment example file in each test. PHPStan passed. All database access was on a separate loopback MariaDB instance.

**Handover** Verify the actual clinic accounts and permissions and run the manual USB drill before enabling enforcement. Review the associated Project Plan and SRS sections with their owner.

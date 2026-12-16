# Windows readiness and backup security review

**Date and time** Wednesday, December 16, 2026 — 16:09:09 PHT

**Request** “what are still open in this convo, what about those B, C, D ask me all”. Zean chose a read-only Windows readiness report, a scoped backup security review with approval before security edits, manual USB drills, and an uncommitted working tree.

**Changes** Added `cliniq:security-check` for the Windows system and CLINIQ storage volumes, the installed public key, and the Windows task state. Updated the commands and deployment guide. Closed the proposal to automatically restore backups while retaining the offline USB drill.

**Verification** The actual Windows read-only run reported two unknown volume results, a missing public key and a missing scheduled task. Simulated Windows probe responses verified protected and ready, protection off and disabled, and unknown protection. The focused Pint check passed. No database connection was required.

**Security review** Windows access to decrypted restore artifacts, options files and key files depends on the directory or drive ACL. The code requests Unix-style file permissions and does not enforce an NTFS ACL. Zean approved a clinic handover check identifying the Windows accounts that need access. The guide now records that check. Zean also requested designs for stronger operator attribution and for ACL enforcement as a fallback.

**Operator attribution design** Keep the authenticated CLINIQ actor on the logout event that the web request already writes. Have the background worker claim an expiring, single-use job registered by the logout handler. Link the backup result to the job and original logout, and record the automated worker as the executing actor. Ignore identity claims from CLI arguments. Record manual backups and restores against the Windows process account and SID obtained through a Windows identity API. If Windows cannot supply that identity, record it as unavailable. Keep the Windows operator and authenticated MariaDB account separate from CLINIQ application users. This keeps a shared workstation login from being mistaken for individual identity inside CLINIQ.

**Windows enforcement fallback design** IT configures and verifies restricted folders before deployment. An enforcement mode would check the Windows filesystem, resolve each destination and reject unexpected reparse points, and read the ACL before writing a private key, plaintext dump, or temporary MariaDB options file. Evaluate access against the approved operator and service account SIDs, honoring inherited permissions and relevant group grants. If protection cannot be confirmed, stop before writing sensitive data and identify the path and failed check. The readiness command can report the same preflight in read-only mode. Enabling enforcement would follow a clinic rehearsal with Apache, the scheduler, and the restore operator accounts. These designs do not change command behavior yet.

**Handover** The real clinic drill, names of the key custodians, and Ghenly’s canonical-document review remain with their owners.

# One-command backup key setup

**Date/Day/Time:** Wednesday, December 16, 2026 — 09:59:50 PHT  
**Agent:** Codex  
**Task:** Simplify first-time encrypted backup key handover.  
**Status:** Completed.  
**Prompt/Request:** Zean said, “minimize running commands like these to keep them simple and one command,” referring to the PowerShell `$privateKey` and `$publicKey` steps.  
**Files Modified:** `backend/app/Modules/BackupVerification/Services/BackupKeys.php`, `backend/routes/console.php`, `backend/tests/Unit/BackupArchiveTest.php`, `CLINIQ-Knowledge-Base/04-Development/Environment-Setup.md`, `COMMANDS.md`, ADR-105, and Backend-Changelog.md.  
**Changes Made:** Added `cliniq:backup-key-setup`, which prompts once for a new private-key path on the dedicated USB drive, writes the private key there, installs the public key in the clinic backend, and prints its fingerprint. It refuses an existing installed key and removes a newly written private key if public-key installation fails. Updated the handover instructions to use this command.  
**Reason:** First-time setup previously required two Artisan commands and remembering two file paths.  
**Testing Performed:** Targeted Pest test passed, 4 tests and 49 assertions. Targeted Pint passed. No clinic key or backup was generated.  
**Known Issues:** The operator still needs to identify the USB drive letter and enter its path. A custody check after the first backup remains a separate command.  
**Next Steps:** During clinic deployment, IT enables sodium, runs the setup on the clinic PC, creates the first encrypted backup, checks the custody key, and hands off the USB drive.

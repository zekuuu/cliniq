# Backup key handover on the clinic PC

**Date/Day/Time:** Wednesday, December 16, 2026 — 09:51:49 PHT  
**Agent:** Codex  
**Task:** Clarify where to generate and install the backup keys.  
**Status:** Completed.  
**Prompt/Request:** Zean said “it should be just one computer that cliniq will run.”  
**Files Modified:** ADR-105, Environment-Setup.md, COMMANDS.md, backend/routes/console.php and Backend-Changelog.md.  
**Changes Made:** Documented running the existing key commands on the clinic PC, with the private key written directly to removable storage for the Principal and IT. Updated the key-generation error to point to the clinic database setup.  
**Reason:** The earlier handover wording suggested that a second computer needed its own copy of CLINIQ.  
**Testing Performed:** Checked the instructions against the Artisan registration and key path validation.  
**Known Issues:** The clinic PC's actual USB drive letter is assigned by Windows.  
**Next Steps:** Follow the handover on the clinic PC after setting up its database and enabling sodium.

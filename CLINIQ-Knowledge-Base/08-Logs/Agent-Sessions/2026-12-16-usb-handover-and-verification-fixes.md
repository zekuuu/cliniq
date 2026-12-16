# Disposable USB handover simulation

**Date and time** Wednesday, December 16, 2026 — 16:02:22 PHT

**Task** Run the clinic handover on a real USB with disposable data and apply the four approved verification fixes.

**Request** “A real simulation of the clinic handover, but everything disposable” using the clinic commands and a real USB for the private key. Zean confirmed the scratch instance, isolation from the real location settings, fixes 1–4, and each USB action.

**Status** Complete. The scratch app reported `127.0.0.1:56575`, an independent MariaDB 10.11.16 process with its own data folder. The test key existed at `E:\cliniq-usb-sim-24ba643e.key` until the approved deletion. The installed public key belonged to the scratch copy. The real key path was absent before and after. No connection was made to `cliniq_dev`.

**Handover verification** Setup and key check printed the same fingerprint, and a wrong key was rejected. The encrypted backup had the CLQB header and no plaintext output remained in its work or destination folders. Backup succeeded after the first ejection and restore refused the missing key. On reinsertion, the inspection restore matched all 49 table row counts, and the drill reported a newest visit date and removed its database. Live replacement rejected an incorrect phrase and a held backup lock. The successful swap kept the previous schema, cleared sessions and tokens, wrote the restore log and one audit row, and made an encrypted safety backup. Rollback recovered the previous live test row. The standalone script verified its extracted SQL against the manifest SHA-256. All four damaged inputs were rejected without leftovers. The fresh-PC rehearsal restored without an installed public key using the original synthetic APP_KEY. A different APP_KEY produced a warning and kept the restored data.

**Fixes** Removed unused imports from VisitController through Pint, supplied the key setup test with a backup-location query fixture, and updated the Windows backup commands and sodium diagnostic to name XAMPP PHP. Removed simulated input delays from the locked-account and two visit date-range tests. The longer post-save Back test has a ten-second limit. No production frontend code changed.

**Tests** Pint reported passed. PHPStan reported no errors. The backend suite exited 0 with 2,282 assertions and 315 warnings from the missing .env.example in the isolated copy. The changed key setup test passed alone against an empty scratch schema. The three frontend files passed all 37 tests and the full run passed 1,331 tests.

**Cleanup** Dropped ten scratch databases and shut down the disposable MariaDB instance. The secret scan found no test password, APP_KEY or key bytes in nine captures and logs. Deleted the only USB file created and verified ejection. Removed the entire new scratch folder, including the test public key and all backup artifacts. The earlier verification folder still exists for Zean to delete.

**Next steps** Run the real clinic handover with the designated custody USB, the clinic's APP_KEY and its approved backup destinations. Test the restore into a new database first.

# Backup and Recovery Flow

Added Tuesday, November 10, 2026 — 17:27 PHT. Sources: [ADR-037](../06-Decisions/ADR-037-Backup-And-Audit-Log-For-Both-Roles-Retention-And-Password-Re-entry.md), [ADR-039](../06-Decisions/ADR-039-Backup-Stays-Local-No-Cloud-No-Extra-Copy-Planned.md), [ADR-052](../06-Decisions/ADR-052-Backup-Locations-Chosen-In-The-System-With-Automatic-Folders.md), [ADR-079](../06-Decisions/ADR-079-Clinic-PC-Only-Principal-Gets-Monthly-PDF.md), Screen Inventory #32, [Environment Setup](../04-Development/Environment-Setup.md) ("Clinic PC only", "Scheduler on Windows"). The backup run itself is [Activity diagram 9](Database/Activity-Diagram.md#9-backup-run). Exports: [`Database/Diagrams/Backup-Recovery.svg`](Database/Diagrams/Backup-Recovery.svg), [`.png`](Database/Diagrams/Backup-Recovery.png).

**Figure: from daily backup to restored clinic.** The backup runs daily at the `backup_time` setting (16:00 by default; caught up within a minute of start-up when the PC was off, ADR-098, ADR-099), after a sign-out, or on "Back up now", to every enabled location; at least one is a drive kept away from the room. Each location keeps every backup of the last 2 days, then one a day for 30 days, a week for 12 weeks and a month for 12 months (GFS, ADR-099). The Dashboard warns after 48 hours without a good backup, and the Backup page names a drive that missed backups (ADR-098). The guided checklist on the Backup screen verifies a backup. The backend makes real backups (built in B10); on sample data (the default) the screen shows sample records, and on the real API (ADR-080) it shows and runs the backend's backups. Updated Monday, November 30, 2026 — 18:26 PHT.

```mermaid
flowchart TD
    A([Daily time or catch-up, sign-out, or Back up now]) --> B[Encrypt the ZIP and copy it to each enabled location]
    B --> C[".cliniq/backups/YYYY/MM; GFS rotation kept"]
    C --> D[Status on the Backup screen and Dashboard]
    D --> E{Good backup in the last 48 hours?}
    E -- No --> F[Warning chip; Staff back up now] --> A
    E -- Yes --> G([Normal work])
    G --> H[Guided recovery checklist]
    H --> I[Confirm the file exists in .cliniq/backups on each location]
    I --> J[Check the size is plausible against the previous one]
    J --> K{Anything missing?}
    K -- No --> L[Record the verification] --> G
    K -- Yes --> M[Notify the School Clinician] --> A
```

The three checklist steps are the ones on the Backup screen today. Production backup files use `.zip.enc`. The Principal or IT can check a copy of the offline private key against the newest backup with `C:\xampp\php\php.exe artisan cliniq:backup-key-check --private-key=E:\private.key`. The check opens the header and verifies the first encrypted block. A full restore drill also exercises the remaining file, ZIP manifest and database import.

## Restore on the clinic PC

[ADR-105](../06-Decisions/ADR-105-Encrypted-Backups-And-Command-Line-Restore.md) covers key custody. [ADR-106](../06-Decisions/ADR-106-Restore-Into-A-New-Database.md) covers the restore command. The figure above shows daily backup verification.

1. On a fresh clinic PC, reinstall CLINIQ and restore the original `APP_KEY` from its separately protected copy. A new key cannot read the existing authenticator secrets. See [Authenticator recovery](../04-Development/Environment-Setup.md#authenticator-recovery-the-encryption-key-and-the-administrators-break-glass).
2. Bring the selected encrypted backup and have the Principal or IT provide the private key matching the header fingerprint. Keep keys from earlier rotations for backups that still use them.
3. Open PowerShell in the CLINIQ `backend` folder. Use XAMPP's PHP with sodium and ZIP enabled. Run the command below using the actual backup and key paths. Enter a privileged local MariaDB username and its hidden password when prompted.
4. Compare the summary with the expected backup date and counts. Use an isolated CLINIQ installation connected to the restored copy to test sign-in, including the authenticator. Review the newest visits and relevant clinic and inventory records there. Keep the restored database for inspection or remove it when IT finishes. Return the USB key to offline custody.

```powershell
C:\xampp\php\php.exe artisan cliniq:backup-restore "D:\.cliniq\backups\2026\12\cliniq-2026-12-14_at_16-00.zip.enc" --private-key="F:\backup-private.key"
```

The default database name is `cliniq_restore_YYYYMMDD_HHMM`. Add `--into=cliniq_restore_inspection` to select another unused name. The command asks before applying pending migrations and refuses a backup with migration names this installation does not recognize.

## Monthly drill and deployment acceptance

Run a real encrypted backup on the clinic PC, then repeat the restore command with `--drill` and the offline USB key. Verify the backup date, table and row counts, and newest visit date. The drill drops its temporary database after reporting. To test sign-in, also perform an inspection restore and use a disposable CLINIQ setup with the original APP_KEY; delete that copy after the test. Record the drill date, result and custodians. Eject the USB drive and return the key to offline custody.

```powershell
C:\xampp\php\php.exe artisan cliniq:backup-restore "D:\.cliniq\backups\2026\12\cliniq-2026-12-14_at_16-00.zip.enc" --private-key="F:\backup-private.key" --drill
```

## Replace the live database after inspection

Rehearse on a spare installation first. Close the clinic browser and finish any work. Repeat the restore with `--replace-live`. For the example backup, type `REPLACE cliniq WITH cliniq-2026-12-14_at_16-00` if the configured live database is `cliniq`. IT can enter maintenance mode in advance with `php artisan down`, or agree when prompted. The command holds the backup lock across staging and cutover, verifies the restored tables, and requires a successful encrypted safety backup. The swap is limited to InnoDB tables and rejects views, triggers, routines, events and cross-database foreign keys.

The previous tables stay in `cliniq_before_restore_YYYYMMDD_HHMM` on the same MariaDB server. Keep that database until IT verifies the replacement. The command clears sessions and tokens and appends a restore audit row. The outside log is `backend\storage\logs\restore.log` and records the Windows process account and SID when available. Successful inspection restores and drills also write to that log. If cutover fails, leave maintenance mode on and have IT use the displayed rollback SQL. Sign in again after reopening and verify the backup destination settings.

## When it fails

| Message | Meaning | What to do |
|---|---|---|
| This backup is not encrypted | The selected file is an old ZIP. | Locate the matching encrypted backup. |
| The CLINIQ backup private key file could not be opened | The key path is incorrect, the drive is disconnected, or the file cannot be read. | Connect the custody USB drive and check the path. |
| Provided key does not match | The selected key belongs to a different fingerprint. | Ask the Principal or IT for the offline key matching the printed fingerprint. |
| Damaged or truncated backup, or invalid checksum | The selected copy failed validation. | Try the other configured backup location or an earlier encrypted backup. |
| Unsupported format or unknown migrations | The clinic installation cannot read this version. | Install the CLINIQ version that created the backup, or a compatible newer version. |
| Database already exists or is reserved | The target cannot be used as a fresh restore database. | Pick an unused name with `--into`. |
| Not enough disk space or unsafe expanded size | The SQL or ZIP would exceed the restore work limit. | Free disk space on the work and database volumes, then retry. Contact IT if the expanded SQL exceeds 4 GiB. |
| MariaDB login or import failed | The credentials, privileges, MariaDB service, or SQL import need attention. | Check the local maintenance account and the MariaDB diagnostic in the terminal. |
| APP_KEY could not read an authenticator secret | The database imported, but authenticator sign-in may fail. | Restore the original APP_KEY from its protected copy before testing sign-in. |
| The encrypted safety backup failed | MariaDB kept the live tables. | Fix the key or backup destination, then repeat the rehearsal. |

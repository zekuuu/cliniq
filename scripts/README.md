# Decrypt a CLINIQ backup offline

Include `decrypt-backup.php` in the clinic deployment kit. IT can copy this one file to an offline machine running PHP with sodium. Use a folder outside the managed backup locations, on a protected drive.

```powershell
C:\xampp\php\php.exe .\decrypt-backup.php "D:\.cliniq\backups\2026\12\cliniq-2026-12-14_at_16-00.zip.enc" "F:\backup-private.key" --out="C:\IT\Recovery\cliniq.zip"
```

Use `--info` with the encrypted file alone to print the format version and required key fingerprint. If the fingerprint does not match, ask the Principal or IT for the offline key with that fingerprint. Use `--extract --out="C:\IT\Recovery\cliniq.sql"` to write the verified SQL file directly. That option also needs PHP ZIP. Return the key to offline custody and remove the decrypted output when finished.

For changes to the shared format or archive readers, regenerate this file with `C:\xampp\php\php.exe scripts/build-decrypt-backup.php` from the repository root. The tests check the generated code against the shared PHP sources.

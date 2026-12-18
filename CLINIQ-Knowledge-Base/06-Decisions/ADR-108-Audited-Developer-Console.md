# ADR-108 Audited Developer Console

**Date:** Wednesday, December 16, 2026 — 22:49:13 PHT
**Status:** Accepted. Developer Console implemented on the feature branch; clinic-PC acceptance remains pending.

## Request

> I wanted to have a dev user account that can control everything, access everything like the commands that stays as cli for others but I'll have a gui for it

Zean approved a Developer Console for operational commands, backup and restore, diagnostics, account security, read-only View as, and first-install setup. The later answers below control where they refine the original prompt.

## Decisions

- This **amends ADR-105 and ADR-106 for the Developer Console only**. Backup restore remains command-line only for ordinary roles. The Developer Console reuses the clinic-PC restore workflow, keeps its live-replacement confirmation and fresh safety backup, and accepts the offline restore key from a validated local removable drive. The developer joins the Principal and IT as an authorized offline backup-key custodian. The backup key and the developer sign-in key are separate.
- This **amends ADR-038 for the separately provisioned, audited developer account**. The console can run approved account-management operations. The ordinary Staff, Admin and Principal access rules still apply. Developer access to clinical information is read-only through View as and keeps LRN masking.
- The developer identity is outside `users`, uses browser-side USB key signing at localhost and an authenticator code, and uses a five-minute idle limit and 30-minute absolute limit. The authenticator secret is encrypted with a separate machine-held secret. The provisioned account is enabled by default. Recovery uses PC-side key replacement by the designated Windows account. Live replacement keeps clinic routes offline while authenticated localhost developer routes remain available for session, status and restore progress.
- The console audits developer actions and health-data access. Free-text reason values are optional and omitted from the audit record. A separate file holds the complete activity chain. MariaDB mirrors events where existing action and target types fit, using a Developer marker and null actor user ID. The two designated reader accounts can see and export Developer activity under Audit Log.
- Operational writes use a typed verb and target. The existing restore confirmation retains its wording. Diagnostics display and export structured allow-listed fields and safe error identifiers. The reviewed ZIP downloads through the browser. Developer flags live in a protected file outside the database and web root.
- First Admin creation has its own confirmation and cancellation. Windows scheduler and backup setup are separate steps. The console checks the scheduler and guides IT through the established elevated installer. The CLI first-Admin path stays available.
- Include a developer banner, session listing and revocation, Principal activity export, and a setup self-check. Move Test toasts to the developer area. Demo reset is omitted.
- View as lasts five minutes at most and ends sooner if the developer session ends. Designated activity readers supply a fresh authenticator code when opening or exporting the journal. A developer operation that would lock out a designated reader requires another ready reader. The school retains an independent recovery path.
- The browser can send the privileged MariaDB password to an isolated local restore worker in memory. The password stays out of files, process arguments, responses and logs.
- **Confirmed Friday, December 18, 2026 — 11:34:33 PHT.** For Apply pending migrations, the developer enters the separate migration account username and password on every run. The local worker uses those credentials only in memory, rechecks the exact reviewed migration list and applies it to the configured local clinic schema. The ordinary app account keeps its restricted grants. The developer may select a validated encrypted archive by a local fixed or removable drive path when backup history is unavailable. The existing archive format, offline-key validation, restore confirmation and live-replacement safety backup requirements still apply.

## Implementation record

The console has a separate protected frontend build, file-based identity and sessions, an activity journal with a keyed chain and checkpoint, account-security tools, background maintenance and restore operations, diagnostics, read-only View as and first-install setup. The Principal and privacy officer use their designated clinic accounts and fresh authenticator proofs. The journal and checkpoint must be retained independently under school control because a Windows administrator with access to all local files could otherwise remove or replace both. Update the Project Plan and SRS with the approved scope and acceptance cases after implementation review.

Date/Day/Time: Friday, December 18, 2026 — 11:22:19 PHT
Agent: Coding agent
Task: Developer account and Developer Console (ADR-108)
Status: Partial — feature implemented and automated checks completed; two recovery choices and actual clinic-PC acceptance pending.

## Prompt/Request

Zean, Wednesday, December 16, 2026 — 16:36 PHT:

> I wanted to have a dev user account that can control everything, access everything like the commands that stays as cli for others but I'll have a gui for it, everything what a dev user must haves, etc. Add implicit requests. DO NOT GUESS, ASK ME ANYTHING.

The supplied Developer Console prompt asked for a branch from the backup encryption work, a developer identity outside the database with a USB key and authenticator, maintenance and backup/restore controls, technical logs and health, account security, restricted clinical reads, diagnostics, first-install setup, oversight and documentation. Zean prohibited committing, pushing, merging, accessing the demo database or editing Ghenly's Project Plan and SRS.

Confirmed decisions: GUI restore is Developer-only; existing CLI restore remains. The developer signs in at localhost with a browser-side signature and TOTP encrypted under a separate machine secret. Idle and maximum session limits are five and 30 minutes; recovery is by key replacement from the designated Windows account. The provisioned account is enabled. Reasons are optional and omitted from the activity journal. Zean subsequently explicitly chose the full audited console with developer operations and health-record access recorded. Use typed verb/target phrases and retain the existing live-replacement confirmation; use structured safe diagnostic fields and a browser-downloaded ZIP. Flags live in a protected file. Omit demo reset. Include banner, session list/revocation, designated reader export, self-check and Test toasts. Add the Developer-only exception to ADR-038, keep the authenticated localhost console's status/session/polling available during maintenance, add the developer as an offline backup-key custodian, and keep first Admin creation separate from scheduler/backup setup. View as is limited to five minutes. Designated readers prove a fresh authenticator code, and another ready reader must exist before a developer operation locks out one reader. The school retains recovery. Zean approved the privileged restore password handoff in memory.

## Files modified and changes

- `backend/app/DeveloperConsole/`, `backend/routes/developer.php`, bootstrap and configuration: separate local authentication, file-backed credentials and sessions, protected bundle routes, typed confirmations, allow-listed commands, encrypted worker handoff, job status and history, account security and onboarding, View as, oversight journal and structured diagnostics.
- BackupVerification, UserManagement, shared audit and HTTP middleware: reusable restore command adapter, Windows permission checks, nullable developer audit actor marker, ordinary account revocation version and mandatory authenticator enrollment for a first Admin created through the console. Two additive migrations and matching reference schema changes.
- `frontend/src/features/developer-console/`, `frontend/developer.html`, `frontend/vite.developer.config.ts`, `scripts/prod.mjs`: separately built and protected UI, synthetic mock mode, developer session and operation progress, status, accounts, restore, command and setup panels, diagnostics, View as and Test toasts.
- `frontend/src/features/audit-log/DeveloperActivityPanel.tsx`, `frontend/src/features/auth/RequiredAuthenticatorSetup.tsx`, ordinary auth API and routes: designated activity reader and required setup flow.
- ADR-108, requirements, roles, API contract, system architecture, backup/recovery flow, environment/setup and test strategy, command reference, ERD, role and use-case diagram sources and corresponding SVG/PNG exports, changelogs and issues. The Developer's identity never enters the clinic user table. The journal stores fixed identifiers and outcomes, with database mirroring when available.

Reason: make the developer's approved operational access available at the clinic PC while retaining the established restore safety workflow, ordinary role boundaries, clinical data masking and independent school oversight.

## Testing performed

- Windows XAMPP PHP Pint and PHPStan passed. Frontend type-check, both builds and ESLint passed; ESLint reported three existing Fast Refresh warnings.
- Full Pest run on verified separate disposable MariaDB instance: 331 passed, one skipped, 2,455 assertions. The skipped existing test inspects production-style grants; the disposable account had no grant-table read permission. CLI restore integration tests ran using the disposable port.
- Additional DeveloperAccountsTest after the suite started: five passed, 59 assertions, including ZIP redaction and recent job state. Earlier focused route/access tests passed after fixing the route expectations and reader test's SPA session handling.
- Full Vitest: 164 files, 1,332 tests passed. The developer mock flow also passed a focused rerun after job-history changes.
- Synthetic Chromium rehearsal on a temporary localhost server: browser signing and TOTP, private bundle gate, protected status, mobile-width layout, actual Windows background worker encrypted handoff and expected failure on an intentionally unavailable archive, persistent job state and no fixture password in the job file. No physical USB, installed-clinic Apache, clinic data or live cutover was used. 
- The role matrix, use-case and access/operations ERD Mermaid diagrams rendered successfully with Chrome. No Microsoft Edge used.
- The initial test invocation `--filter=Developer` accidentally included two database-backed tests and ran RefreshDatabase against the configured `cliniq_testing` schema. This may have cleared existing test fixtures. Zean was informed immediately. Subsequent database runs used verified disposable MariaDB instances and explicitly created/dropped scratch schemas. The demo database `cliniq_dev` was untouched. The temporary MariaDB servers were stopped; two disposable data folders remain because cleanup was blocked by automatic approval review.

## Known issues and next steps

- Needs Zean's call: the clinic app DB account cannot apply schema migrations. Confirm whether the GUI requests separate migration credentials for each run or schema migrations remain CLI-only. A GUI command currently uses the configured connection and may fail under the restricted clinic account. Also confirm whether the GUI may accept a validated local encrypted archive path if the database cannot supply its backup history. The CLI remains available for both workflows.
- Clinic-PC acceptance: provision directories and verify NTFS ACLs and actual Windows identities, generate/enroll the USB key, enroll both designated activity readers, exercise the authenticated GUI backup and drill with the custody USB and the permitted MariaDB account, and rehearse recovery independently of the production data. Follow Environment-Setup and COMMANDS.
- The journal integrity chain and checkpoint are local. A Windows administrator who can replace all local files can remove or replace both. Maintain school-controlled copies and a recovery procedure. Loss or corruption of the machine key or journal may block sign-in until repaired.
- The ordinary app's production database grants, installed scheduler, actual drive protection and actual backup locations were not verified on the clinic PC.
- Changes are uncommitted on `feat/developer-console`. No commit, push, tag, merge or deployment.

## Needs her decision — suggested wording for Ghenly

Project Plan/SRS functional requirement: “CLINIQ shall provide a separate localhost Developer Console for an authorized developer who authenticates with a USB signing key and authenticator code. The console shall allow approved maintenance, backup and recovery, first-install setup, account security and redacted diagnostics. Clinical records shall be read-only through timed, masked and individually audited View as access. Ordinary clinic roles shall retain the existing permissions and command-line restore workflow. Designated Principal and data privacy officer accounts shall be able to read and export verified developer activity after fresh authenticator proof.”

Role row: Developer — separately provisioned, locally authenticated operational administrator, with authorized account and recovery tools and audited read-only clinical access.

Suggested UAT cases:

- Sign in with the authorized USB key and authenticator, fail with wrong/replayed proofs, reject non-localhost requests, and verify idle and maximum session expiry.
- Check that an ordinary Staff or Admin session cannot open the Developer routes or their bundle. Verify that the Developer is absent from the clinic account list.
- Run a recovery drill against an encrypted backup using offline key custody; verify the result, counts and journal entry. Rehearse live replacement on a disposable installation, including the existing confirmation, safety backup, previous tables and session clearing.
- Create a first Admin on an empty installation, cancel before submission, and verify forced password change/enrollment and rejection of duplicate first-Admin creation.
- Open a clinical record in read-only View as, confirm masked LRN, denied mutation and matching activity record. Confirm expiration after five minutes.
- Verify that the Principal and privacy officer can open and export Developer activity using a fresh authenticator code, that non-designated accounts cannot, and that the last ready oversight reader cannot be locked out by a developer account change.
- Review and export the diagnostics ZIP, check the expected files, and verify it contains no patient records, account secrets or private keys.

These are proposed additions for Ghenly's review. Her Project Plan and SRS and their combined copies were not modified. The canonical Modules & Features and Frontend Context Brief also need corresponding updates.

## Proposed privacy agreement wording

CLINIQ includes a separately authorized Developer account for necessary technical maintenance, security, account recovery, backups and restoration. The developer signs in on the clinic computer using an offline USB signing key and an authenticator code. Clinical information may be viewed only during a time-limited, read-only session when needed for authorized work. The system records developer sign-ins, operational actions, account changes and clinical-record access in a protected activity journal; optional reason text and secret credentials are not recorded. The designated Principal and data privacy officer can review and export this activity after verifying their identities with an authenticator code. The school retains independent oversight and recovery arrangements.

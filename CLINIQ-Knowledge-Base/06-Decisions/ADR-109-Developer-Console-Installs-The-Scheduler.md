# ADR-109 Developer Console Installs the Scheduler

**Date:** Friday, December 18, 2026 — 21:43 PHT
**Status:** Accepted. Amends ADR-108 for the Windows scheduler only. ADR-103 (one command installs the scheduler task) stays in force.

## Request

> also this should also let dev run it. The Windows scheduler is installed from a terminal, not here: IT runs npm run scheduler:install as administrator in the CLINIQ folder. add to dev console

Asked whether this reversed ADR-108, Zean answered: "yes add scheduler install to dev console with ADR".

## Context

ADR-108 kept Windows scheduler and backup setup as separate steps. The console checked the scheduler and pointed IT to the elevated installer of ADR-103 (`npm run scheduler:install`, which runs `scripts/scheduler.ps1 install`). In practice the developer sets up the clinic PC and has to switch to an administrator terminal for this one step.

## Decision

- The Developer Console's Commands section gets **Install the Windows scheduler**. It is one more typed-phrase command (`INSTALL SCHEDULER`), audited like the others, and it runs in the existing background worker.
- The worker runs the **same installer** IT runs: `scripts/scheduler.ps1 install -PhpPath <configured php.exe>`. Nothing about the task changes: it is the same "CLINIQ Scheduler" task, running every minute as the clinician's Windows account with no stored password (S4U), exactly as ADR-103 describes.
- The task account is the person signed in at the clinic PC's screen, or a `PC-NAME\name` the developer types. The server accepts only that form. When the installer runs as SYSTEM and nobody is signed in at the screen, it stops with a clear message instead of falling back to the computer account.
- It works only when Apache has administrator rights, that is, when Apache runs as a Windows service, which INSTALL-COMMANDS.md step 8 already requires. Otherwise the installer refuses, the job fails with that reason, and IT uses `npm run scheduler:install` in an administrator terminal as before. The Setup step offers both.
- Removing the task stays terminal-only (`npm run scheduler:remove`). It asks for confirmation and is rare.

## Consequences

- One fewer terminal step in a normal installation.
- The web console can now create one specific Windows scheduled task. That is a step up in privilege for the developer identity. It is bounded: the command, its arguments and the task are fixed; only the account name varies; and every use is recorded in the developer activity log the Principal and the privacy officer review.
- Canonical documents: the SRS and Project Plan sections that describe the Developer Console should mention this command. Flagged for Ghenly's review, like ADR-108's suggested wording.

## Implementation record

- `DeveloperOperationsController`: `install-scheduler` with phrase `INSTALL SCHEDULER`, job label "Install the Windows scheduler", and an optional `account` matching `DOMAIN\name`.
- `DeveloperMaintenanceOperations::installScheduler()` runs the script through Windows PowerShell with a 2-minute limit and copies its output lines into the job.
- `scripts/scheduler.ps1`: `Get-DefaultUser` refuses to fall back to the computer account when running as SYSTEM.
- Console: a Commands card showing Running or Not running, the optional account field with the service requirement, and an "Install it" button on the Setup step, with the terminal command kept as the fallback.
- Tests: `DeveloperAccountsTest` checks the account validation and the exact installer arguments.

# Settings

## What it is

The Settings page, `/settings`: how long each role may be idle before it is signed out (ADR-078), the upcoming follow-up and approaching-expiry days (ADR-091), the daily backup time and the backup at sign-out (ADR-099), and the holiday list's status with **Sync holidays now** (ADR-102).

## Screens and who can use them

- Settings: Staff edit; the Admin sees the fields disabled, except the two backup settings, which both roles change (ADR-099). Two whole-minute idle fields, Staff and Admin, each 10 to 240 (defaults 60 and 30); the backup time (any time, 16:00 by default) and "Also back up at every sign-out" (on by default). Changes are audited by field name.
- Holidays (ADR-102): both roles. Last synced, the source in plain words, years and count, a failed attempt, the automatic sync and its next fetch (or a scheduler warning). **Sync holidays now** fetches this year and next; toast with the counts, no Undo; disabled with the reason when no source is set.

## Rules that matter

- Keys, pointer, scroll, touch and API calls count as activity. A "Still there?" warning with a live countdown comes two minutes before the sign-out (`hooks/useIdleSignOut.ts`).
- The 7-day session maximum stays (ADR-015, ADR-057).

## Data and API files

`SettingsPage.tsx`; the settings functions in `src/lib/data`, which uses the mock or the API (ADR-080).

## Printouts and tests

No printouts. Tests: `../idle-signout.test.tsx`, `HolidaySync.test.tsx`.

## Not built yet

Nothing decided is waiting here: the backend stores the values in `system_settings` and enforces the idle minutes (`session.idle`).

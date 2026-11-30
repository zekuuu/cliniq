# ADR-100: Screens show the middle initial; printouts, profile headings and forms the full name

**Date:** Monday, November 30, 2026 — 10:06 PHT
**Status:** Accepted by Zean in the request: "for displaying names, make middle name into middle initial except for those need it like printing etc". Zean chose where the full middle name stays (printouts, the profile heading, forms) and the initial of a two-word middle name ("Dela Cruz" becomes "D.", the first letter only).
**Amends:** [ADR-064](ADR-064-Names-Stored-As-First-Last-And-Middle-Name.md) (names stored as parts, the full name built on read); the full name is unchanged and still built the same way.

## Decision

1. **Screens show "First M. Last"** (`displayName`): lists, the Archive, pickers and their suggestions, visit and incident screens, the Incomplete Records queues, duplicate-name warnings, confirm dialogs and accessible button names. The initial is the middle name's first letter, upper-cased, with a period: "Maria Angela Dela Cruz Santos" with middle name "Dela Cruz" reads "Maria Angela D. Santos". No middle name, no initial.
2. **The full name stays** (`fullName`) on every printout and document page (the excuse letter, the incident report, the PE/sports referral, the parent notification, the sports report), on the Student and Staff Profile headings and their "Full name" field, in forms (edit, import, the sports report form), and in search: a middle name typed in full still finds the person.
3. **Both are built from the parts on read**, never stored: `PersonName::short()` and `formatShortName()` beside the existing `format()` and `formatPersonName()`. The API returns `displayName` next to `fullName` on `Student`, `Personnel`, `StudentListRow`, `StudentSearchResult`, `PersonnelSearchResult`, the duplicate-name matches and the Archive rows.

## Alternatives Considered

- **Full middle name in the profile heading as well as forms and printouts only.** Chosen.
- **The initial everywhere on screen, profile headings included.** Offered; the heading confirms who the record is for.
- **"DC." for a two-word middle name.** Offered; Zean chose the first letter only.

## Consequences

`cliniq-display-privacy` records the rule for new screens. The canonical Frontend Context Brief and Frontend Design Reference should state the display convention at their next review.

Date/Day/Time: Sunday, November 29, 2026 — 11:29 PHT
Agent: Claude Code (Opus 5.5)
Task: Fix the Inventory Attention filter that stayed on "Has expired stock"
Status: Completed
Prompt/Request: Zean asked to "continue building the rest of the scenes" of the scripted demo video. The inventory scene switches Attention to "Has expired stock" and back to "All stock", then searches; the search found nothing. The demo prompt says to stop, tell Zean and log an app bug instead of working around it; Zean had already said "fix it now" for the first bug of this kind in the same session.
Files Modified:
- `frontend/src/features/inventory/InventoryListPage.tsx`
- `frontend/src/features/inventory/InventoryListPage.test.tsx`
- `CLINIQ-Knowledge-Base/08-Logs/Issues-Done-Archive.md`, `Frontend-Issues-and-TODOs.md` (Done count), `Frontend-Changelog.md`
Changes Made:
- Cause: "Has expired stock" sets the `hasExpiredStock` flag and leaves `attention` empty, so the Attention `Select` kept the value "" and read "All stock". Choosing "All stock" then picked the value it already had, so `onChange` never ran and the flag stayed on: only the expired items showed, and a search inside them found nothing until a reload.
- Fix: the `Select` value is `has_expired` while the flag is on, otherwise `attention`. No other behaviour changed.
Reason: the filter must do what it says; on the demo video the list looked empty after "All stock".
Testing Performed:
- New test "shows every item again after Has expired stock is switched back to All stock": failed before the fix (1 row instead of 14), passes after. `src/features/inventory`: 7 files, 40 tests passed. ESLint clean on both files.
- `npm run prod` rebuilt `backend/public`; the demo recorder's inventory scene on 8081 then ran through restock and adjust.
Known Issues: Prettier `--check` reports the CRLF line endings of this Windows checkout (`core.autocrlf=true`) on untouched files too; not changed here.
Next Steps: review, commit and push are Zean's (branch `feat/demo-video-issues`, uncommitted).

Follow-up, Sunday, November 29, 2026 — 11:53 PHT
Prompt/Request: the full demo take's frames showed Adjust Stock failing on Throat lozenges ("Stock can't go below 0. 0 pieces in this batch."). Asked whether to log or fix, Zean answered "Fix it now"; batch for the demo: "12 pieces (expires Jun 2, 2028)".
Files Modified: `frontend/src/features/inventory/StockModals.tsx`, `frontend/src/features/inventory/defaultAdjustBatch.ts` (new), `frontend/src/features/inventory/defaultAdjustBatch.test.ts` (new), the three 08-Logs files.
Changes Made: the default batch rule moved to `defaultAdjustBatchId` (own file, so React fast refresh keeps working): an expired batch with stock, else the first batch with stock, else the first batch. The old rule took the first expired batch, empty or not.
Testing Performed: `defaultAdjustBatch.test.ts` 3 passed; `src/features/inventory` 8 files, 43 tests passed; ESLint, `tsc -b` and Prettier (new files) clean; `npm run prod` rebuilt `backend/public`.


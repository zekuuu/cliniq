Date/Day/Time: Sunday, November 29, 2026 — 10:22 PHT
Agent: Claude Code (Opus 5.5)
Task: Fix the stale screen after Undo, found while scripting the full system demo video
Status: Completed
Prompt/Request: Zean asked for a scripted, self-recorded full system demo ("make a flow and then record it itself", a visible, slow cursor, "always ask me everything"), with a follow-up for plain on-brand overlays. The prompt says: "If the app has a bug that breaks the flow, stop, tell me, and log it in the Issues file instead of working around it silently." The add-student scene's Undo showed the bug. Asked how to handle it, Zean answered "fix it now", on a new branch `feat/demo-video-issues` from `main`.
Files Modified:
- `frontend/src/lib/notify.ts`
- `frontend/src/hooks/useAsyncData.ts`
- `frontend/src/hooks/useAsyncData.test.tsx` (new)
- `CLINIQ-Knowledge-Base/08-Logs/Issues-Done-Archive.md`, `Frontend-Issues-and-TODOs.md` (Done count), `Frontend-Changelog.md`
Changes Made:
- Symptom: Edit Student, Save (Section Sampaguita to Rosal), the form returns to the profile, Undo. The toast said "Undone: student record restored" and the database held Sampaguita, but the profile kept showing Rosal until a reload (checked at 1 s and 5 s).
- Cause: `notify.undoable` sends the reverse request but refreshes nothing; each caller must pass `onUndone`. Edit Student passed none, and the page that offered the Undo had already left. Edit Staff, Visit Details and New Visit also pass none.
- Fix, in the one place every screen loads through: after a successful Undo, `notify.undoable` dispatches `cliniq:undone` on `window` (`UNDONE_EVENT`); `useAsyncData` reloads on it, keeping the old data on screen while it refetches (no skeleton flash). Existing `onUndone` callbacks are unchanged.
Reason: Undo must show its result; on the demo video the edit would have looked not undone. The 2026-11-22 Undo session already described a reload after Undo.
Testing Performed:
- `useAsyncData.test.tsx`: fails without the fix, passes with it.
- Full Vitest (run from `D:\`): 161 files, 1,311 tests passed. `tsc -b` clean; ESLint clean on the three files.
- `npm run prod` rebuilt `backend/public`; Playwright Chromium on 8081 (`cliniq_dev`): the profile reads Sampaguita 1 s after Undo.
Known Issues: none from this change. The demo recorder itself lives outside the repo (`D:\zeank\Desktop\cliniq-demo-recorder\`), as Zean chose; nothing of it is in the repository.
Next Steps: review, commit and push are Zean's. Then the demo test clip is recorded by Zean.

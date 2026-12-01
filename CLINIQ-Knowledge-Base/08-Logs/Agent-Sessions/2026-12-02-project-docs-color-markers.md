Date/Day/Time: Wednesday, December 02, 2026 — 07:15 PHT
Agent: Codex
Task: Fix Project Plan and SRS Markdown color markers that GitHub displayed as raw text.
Status: Completed
Prompt/Request: “fix some md color markers aren't displaying color”
Files Modified: Project Plan sections 06, 09, 10; SRS sections 09, 10, 11; `10-Project-Documents/WHAT-CHANGED.md`; `04-Development/tools/docs-markers.mjs`; this session log; `08-Logs/Frontend-Changelog.md`.
Changes Made: Moved word boundaries outside markers, padded marked HTML table cells, encoded the colon in marked localhost URLs, and split a word that GitHub's math renderer skipped. The clean-copy builder decodes these display-only forms.
Reason: GitHub rendered some red and green markers as literal LaTeX, especially next to words, in HTML cells, and around URLs.
Testing Performed: GitHub Markdown API rendered every marker in the marked Plan and SRS sections and `WHAT-CHANGED.md` (647/647); `npm run docs:documents -- --check` and `npm run docs:check` passed. Rebuilt combined copies have no diff from HEAD.
Known Issues: None found in the checked color markers.
Next Steps: Review the marked source files on GitHub after publishing the changes.

# Clarify the unavailable backup key message

**Date and time** Wednesday, December 16, 2026 — 16:05:33 PHT

**Request** “fix need my call” refers to the USB rehearsal finding that restore reported an invalid private key when the USB was disconnected.

**Result** The shared private key reader now points operators to the path and drive when it cannot open the file. Invalid key data keeps the existing format error. The standalone script was regenerated, and the recovery guide records the new message.

**Verification** XAMPP PHP exercised both cases through the shared reader and standalone script. Each was rejected with the expected message, and the standalone script produced no output file. The generated script synchronization check passed.

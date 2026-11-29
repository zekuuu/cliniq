// A tab opened before an update (or restored by the browser from its cache) asks for screen
// files the update removed (ADR-097). These helpers reload it once and recognise the error.

const RELOADED_AT = 'cliniq-reloaded-for-update'

/**
 * Vite's `vite:preloadError` listener: reload to get the new files (the session cookie
 * survives). At most once per 10 seconds, so a file that is really missing shows the error
 * page instead of reloading forever.
 */
export function reloadOnceForUpdate(event: Event, now = Date.now()): void {
  if (now - Number(sessionStorage.getItem(RELOADED_AT)) < 10_000) return
  sessionStorage.setItem(RELOADED_AT, String(now))
  event.preventDefault()
  window.location.reload()
}

/** The browser's "a screen file could not be loaded" error (Chromium, Firefox, Safari). */
export function isStaleBuildError(error: unknown): boolean {
  return (
    error instanceof Error &&
    /dynamically imported module|Importing a module script failed/i.test(error.message)
  )
}

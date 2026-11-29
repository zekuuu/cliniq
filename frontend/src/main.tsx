import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
import { apiMode, logModes } from './lib/api/mode'
import { bootstrapApiSession } from './lib/api/http/auth'
import { preventLabelActivation } from './lib/labelActivation'

logModes()

// Visible labels still name their fields, but only the field itself responds to a click.
document.addEventListener('click', preventLabelActivation, true)

// Chrome leaves a keyboard-focused element where it is when it is already partly visible (a table
// cell past a horizontal scroller's edge, a tall textarea at the fold), so its focus ring is cut
// off. Reveal it fully; `scroll-padding` on each scroller keeps room for the ring.
document.addEventListener('focusin', (event) => {
  const target = event.target
  if (target instanceof Element && target.matches(':focus-visible')) {
    target.scrollIntoView?.({ block: 'nearest', inline: 'nearest' })
  }
})

// A tab opened before an update asks for screen files the update removed. Reload to get the new
// ones (the session cookie survives). At most once per 10 seconds, so a file that is really
// missing shows the error instead of reloading forever.
window.addEventListener('vite:preloadError', (event) => {
  const key = 'cliniq-reloaded-for-update'
  if (Date.now() - Number(sessionStorage.getItem(key)) < 10_000) return
  sessionStorage.setItem(key, String(Date.now()))
  event.preventDefault()
  window.location.reload()
})

// API mode: restore the session from the server's cookie before the first screen (ADR-080). A
// server that does not answer leaves nobody signed in; Login then says it cannot reach it.
// Past the API limit (rapid refreshing), it waits and says so here; React replaces the line.
const ready =
  apiMode('AUTH') === 'api'
    ? bootstrapApiSession((seconds) => {
        document.getElementById('root')!.textContent =
          `Too many requests at once. CLINIQ will open in about ${seconds} seconds.`
      }).catch(() => undefined)
    : null

void Promise.resolve(ready).then(() =>
  createRoot(document.getElementById('root')!).render(
    <StrictMode>
      <App />
    </StrictMode>,
  ),
)

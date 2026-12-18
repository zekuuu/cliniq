import { useEffect, useState } from 'react'
import { Button, Skeleton } from '../../components'
import { Toaster } from '../../components/ui/Toaster'
import {
  developerRequest,
  DeveloperRequestError,
  mockConsole,
  type Deadlines,
  type ViewAs,
} from './developerApi'
import { date, message } from './developerDisplay'
import { InlineError } from './DeveloperPanel'
import { AccountsPanel, SessionsPanel, ViewAsPanel } from './DeveloperAccountPanels'
import { BackupLocationsPanel, CommandsPanel, RestorePanel } from './DeveloperMaintenancePanels'
import { DiagnosticsPanel, SetupPanel, TechnicalPanel } from './DeveloperStatusPanels'

type Section =
  'Status' | 'Setup' | 'Accounts' | 'Restore' | 'Commands' | 'Diagnostics' | 'View as' | 'Sessions'
const sections: Section[] = [
  'Status',
  'Setup',
  'Accounts',
  'Restore',
  'Commands',
  'Diagnostics',
  'View as',
  'Sessions',
]

export function DeveloperConsole() {
  const [session, setSession] = useState<Deadlines>()
  const [section, setSection] = useState<Section>('Status')
  const [view, setView] = useState<ViewAs | null>(null)
  const [job, setJob] = useState('')
  const [error, setError] = useState('')

  function expired() {
    setSession(undefined)
    setError('Your developer session has ended.')
  }

  useEffect(() => {
    if (!view) return
    const timer = setTimeout(() => setView(null), Math.max(0, view.expiresAt * 1000 - Date.now()))
    return () => clearTimeout(timer)
  }, [view])

  useEffect(() => {
    let current = true
    let lastActivity = Date.now()
    function activity() {
      lastActivity = Date.now()
    }
    async function refresh() {
      try {
        const state = await developerRequest<{ viewAs: ViewAs | null }>('view-as')
        const method = !state.viewAs && Date.now() - lastActivity < 30_000 ? 'POST' : 'GET'
        const deadline = await developerRequest<Deadlines>('session', method)
        if (current) {
          setSession(deadline)
          setView(state.viewAs)
          setError('')
        }
      } catch (failure) {
        if (!current) return
        if (failure instanceof DeveloperRequestError && failure.status === 401) expired()
        else setError(message(failure))
      }
    }
    window.addEventListener('pointerdown', activity)
    window.addEventListener('keydown', activity)
    void refresh()
    const timer = setInterval(() => void refresh(), 15_000)
    return () => {
      current = false
      clearInterval(timer)
      window.removeEventListener('pointerdown', activity)
      window.removeEventListener('keydown', activity)
    }
  }, [])

  return (
    <main className="min-h-dvh bg-surface text-text-primary">
      <Toaster />
      <header className="border-b border-border bg-background px-5 py-5 sm:px-9">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-sm font-medium text-text-secondary">
              CLINIQ · {mockConsole ? 'Sample data' : 'Local workstation'}
            </p>
            <h1 className="text-2xl font-semibold">Developer Console</h1>
          </div>
          {session && (
            <div className="flex flex-wrap items-center gap-3">
              <span className="text-sm text-text-secondary">
                Session ends by {date(session.maximumExpiresAt)}
              </span>
              <Button
                onClick={() =>
                  void developerRequest('sign-out', 'POST').then(expired, (failure) =>
                    setError(message(failure)),
                  )
                }
              >
                Sign out
              </Button>
            </div>
          )}
        </div>
      </header>
      <div className="mx-auto max-w-6xl space-y-4 px-5 py-5 sm:px-9">
        <InlineError error={error} />
        {!session ? (
          error ? (
            <a className="underline" href="/api/dev/console">
              Back to developer sign-in
            </a>
          ) : (
            <Skeleton className="h-40" />
          )
        ) : (
          <>
            <p
              role="status"
              className="rounded-md border border-border bg-background px-4 py-3 text-sm font-medium"
            >
              {view
                ? 'Read-only View as is active. End View as before making changes.'
                : 'Signed in as Developer. Developer activity is audited.'}
            </p>
            <nav aria-label="Developer Console" className="flex flex-wrap gap-2">
              {sections.map((tab) => (
                <Button
                  key={tab}
                  aria-pressed={section === tab}
                  variant={section === tab ? 'primary' : 'secondary'}
                  onClick={() => setSection(tab)}
                >
                  {tab}
                </Button>
              ))}
            </nav>
            {section === 'Status' && <TechnicalPanel />}
            {section === 'Setup' && <SetupPanel open={setSection} />}
            {section === 'Accounts' && <AccountsPanel />}
            {section === 'Restore' && (
              <>
                <BackupLocationsPanel />
                <RestorePanel job={job} setJob={setJob} />
              </>
            )}
            {section === 'Commands' && <CommandsPanel />}
            {section === 'Diagnostics' && <DiagnosticsPanel />}
            {section === 'View as' && <ViewAsPanel view={view} setView={setView} />}
            {section === 'Sessions' && <SessionsPanel onExpired={expired} />}
          </>
        )}
      </div>
    </main>
  )
}

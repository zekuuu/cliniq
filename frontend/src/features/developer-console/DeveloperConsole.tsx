import { useEffect, useState } from 'react'
import { Badge, Button, Icon, Skeleton, type IconName } from '../../components'
import { Toaster } from '../../components/ui/Toaster'
import { cn } from '../../lib/cn'
import {
  developerRequest,
  DeveloperRequestError,
  mockConsole,
  type Account,
  type Deadlines,
  type ViewAs,
} from './developerApi'
import { message, remaining } from './developerDisplay'
import { InlineError, SectionHeading } from './DeveloperPanel'
import { AccountsPanel, SessionsPanel, ViewAsPanel } from './DeveloperAccountPanels'
import { BackupLocationsPanel, CommandsPanel, RestorePanel } from './DeveloperMaintenancePanels'
import { DiagnosticsPanel, SetupPanel, TechnicalPanel } from './DeveloperStatusPanels'

export type Section =
  'status' | 'setup' | 'accounts' | 'view-as' | 'sessions' | 'commands' | 'backups' | 'diagnostics'

const groups: { label: string; items: { key: Section; label: string; icon: IconName }[] }[] = [
  {
    label: 'Overview',
    items: [
      { key: 'status', label: 'Status', icon: 'activity' },
      { key: 'setup', label: 'Setup', icon: 'clipboardList' },
    ],
  },
  {
    label: 'People',
    items: [
      { key: 'accounts', label: 'Accounts', icon: 'users' },
      { key: 'view-as', label: 'View as', icon: 'eye' },
      { key: 'sessions', label: 'Developer sessions', icon: 'lock' },
    ],
  },
  {
    label: 'Maintenance',
    items: [
      { key: 'commands', label: 'Commands', icon: 'refresh' },
      { key: 'backups', label: 'Backup & restore', icon: 'archive' },
      { key: 'diagnostics', label: 'Diagnostics', icon: 'fileText' },
    ],
  },
]
const sectionKeys = groups.flatMap((group) => group.items.map((item) => item.key))

/** Back to sign-in, which shows the reason. The sample-data console has no sign-in page. */
function signInAgain(reason: 'ended' | 'out') {
  if (mockConsole) return false
  window.location.replace(`/cliniq-dev?signin=${reason}`)
  return true
}

function sectionFromHash(): Section {
  const key = window.location.hash.slice(1) as Section
  return sectionKeys.includes(key) ? key : 'status'
}

/** Ticks once a second, for the session countdown. */
function useNow() {
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [])
  return now
}

export function DeveloperConsole() {
  const [session, setSession] = useState<Deadlines>()
  const [section, setSectionState] = useState<Section>(sectionFromHash)
  const [view, setView] = useState<ViewAs | null>(null)
  const [viewed, setViewed] = useState<{ userId: number; account?: Account }>()
  const [error, setError] = useState('')
  const [signingOut, setSigningOut] = useState(false)
  const now = useNow()

  function open(next: Section) {
    if (window.location.hash.slice(1) !== next) window.history.pushState(null, '', `#${next}`)
    setSectionState(next)
    document.getElementById('console-main')?.focus()
  }

  useEffect(() => {
    const onHash = () => setSectionState(sectionFromHash())
    window.addEventListener('hashchange', onHash)
    return () => window.removeEventListener('hashchange', onHash)
  }, [])

  /** Back to sign-in with the reason shown there. The sample-data console has no sign-in page. */
  function leave(reason: 'ended' | 'out') {
    setSession(undefined)
    if (!signInAgain(reason))
      setError(reason === 'out' ? 'You signed out.' : 'Your developer session has ended.')
  }

  function expired() {
    leave('ended')
  }

  async function endView() {
    try {
      await developerRequest('view-as/end', 'POST')
      setView(null)
    } catch (failure) {
      setError(message(failure))
    }
  }

  async function signOut() {
    setSigningOut(true)
    try {
      await developerRequest('sign-out', 'POST')
      leave('out')
    } catch (failure) {
      setError(message(failure))
    } finally {
      setSigningOut(false)
    }
  }

  useEffect(() => {
    if (!view) return
    const timer = setTimeout(() => setView(null), Math.max(0, view.expiresAt * 1000 - Date.now()))
    return () => clearTimeout(timer)
  }, [view])

  useEffect(() => {
    if (!view) return
    let current = true
    developerRequest<{ data: Account[] }>('accounts').then(
      (result) =>
        current &&
        setViewed({
          userId: view.userId,
          account: result.data.find((account) => Number(account.id) === view.userId),
        }),
      () => undefined,
    )
    return () => {
      current = false
    }
  }, [view])
  const viewing = view && viewed?.userId === view.userId ? viewed.account : undefined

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
        if (failure instanceof DeveloperRequestError && failure.status === 401) {
          setSession(undefined)
          if (!signInAgain('ended')) setError('Your developer session has ended.')
        } else setError(message(failure))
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

  const deadline = session ? Math.min(session.idleExpiresAt, session.maximumExpiresAt) : 0
  const ending = session !== undefined && deadline - now / 1000 < 120

  if (!session) {
    return (
      <main className="flex min-h-dvh items-center justify-center bg-surface px-4">
        <div className="w-full max-w-md rounded-xl border border-border bg-background p-8 text-center shadow-raised">
          <img src="/brand/mca-logo.webp" alt="" className="mx-auto size-14 object-contain" />
          <p className="mt-3 font-brand text-xl font-bold tracking-wide text-brand-green-dark">
            CLINIQ
          </p>
          {error ? (
            <>
              <h1 className="mt-4 text-xl font-semibold text-text-primary">Signed out</h1>
              <p className="mt-2 text-sm text-text-secondary">{error}</p>
              <a
                href="/cliniq-dev"
                className="mt-6 inline-flex min-h-10 items-center justify-center rounded-md bg-brand-green-dark px-4 text-sm font-semibold text-white hover:brightness-125 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green-dark"
              >
                Sign in again
              </a>
            </>
          ) : (
            <div className="mt-5 space-y-3" aria-label="Loading the Developer Console">
              <Skeleton className="h-5" />
              <Skeleton className="h-5" />
            </div>
          )}
        </div>
      </main>
    )
  }

  return (
    <>
      <Toaster />
      <a
        href="#console-main"
        className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-background focus:px-3 focus:py-2 focus:text-sm focus:font-semibold"
      >
        Skip to main content
      </a>
      <div className="min-h-dvh bg-surface lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside className="sticky top-0 hidden h-dvh flex-col gap-6 border-r border-border bg-background px-4 pt-5 pb-4 lg:flex">
          <div className="flex items-center gap-2.5 pl-2">
            <img src="/brand/mca-logo.webp" alt="" className="size-10 shrink-0 object-contain" />
            <span className="flex flex-col leading-tight">
              <span className="font-brand text-xl font-bold tracking-wide text-brand-green-dark">
                CLINIQ
              </span>
              <span className="text-xs font-medium text-text-secondary">Developer Console</span>
            </span>
          </div>
          <nav aria-label="Developer Console" className="flex flex-col gap-5 overflow-y-auto">
            {groups.map((group) => (
              <div key={group.label}>
                <h2 className="px-1.5 pb-1 text-xs font-medium text-text-secondary uppercase">
                  {group.label}
                </h2>
                <ul className="flex flex-col gap-0.5">
                  {group.items.map((item) => (
                    <li key={item.key}>
                      <a
                        href={`#${item.key}`}
                        onClick={(event) => {
                          event.preventDefault()
                          open(item.key)
                        }}
                        aria-current={section === item.key ? 'page' : undefined}
                        className={cn(
                          'flex h-10 cursor-pointer items-center gap-3 rounded-md px-3.5 text-sm transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green-dark motion-reduce:transition-none',
                          section === item.key
                            ? 'bg-brand-green-dark font-semibold text-white shadow-raised hover:brightness-90'
                            : 'font-medium text-text-primary hover:bg-surface',
                        )}
                      >
                        <Icon name={item.icon} />
                        {item.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </nav>
          <p className="mt-auto px-1.5 text-xs text-text-secondary">
            Every developer action is recorded in the developer activity log, which the Principal
            and the privacy officer review.
          </p>
        </aside>

        <div className="flex min-w-0 flex-col">
          <header className="sticky top-0 z-30 border-b border-border bg-background">
            <div className="flex h-16 items-center gap-3 px-4 sm:px-8">
              <span className="flex items-center gap-2 lg:hidden">
                <img src="/brand/mca-logo.webp" alt="" className="size-9 object-contain" />
                <span className="font-brand text-lg font-bold tracking-wide text-brand-green-dark">
                  CLINIQ
                </span>
              </span>
              {mockConsole && (
                <Badge tone="accent" icon={null}>
                  Sample data
                </Badge>
              )}
              <div className="ml-auto flex items-center gap-3">
                <span
                  className={cn(
                    'hidden items-center gap-1.5 text-sm sm:flex',
                    ending ? 'font-semibold text-warning-text' : 'text-text-secondary',
                  )}
                  title="Your developer session ends after inactivity or at its fixed limit, whichever is first."
                >
                  <Icon name="clock" size={16} />
                  Signs out in {remaining(deadline, now)}
                </span>
                <Button icon="logout" onClick={() => void signOut()} loading={signingOut}>
                  Sign out
                </Button>
              </div>
            </div>
            <nav
              aria-label="Developer Console sections"
              className="flex gap-1 overflow-x-auto border-t border-border px-4 py-2 [scrollbar-width:none] lg:hidden"
            >
              {groups
                .flatMap((group) => group.items)
                .map((item) => (
                  <a
                    key={item.key}
                    href={`#${item.key}`}
                    onClick={(event) => {
                      event.preventDefault()
                      open(item.key)
                    }}
                    aria-current={section === item.key ? 'page' : undefined}
                    className={cn(
                      'flex h-9 shrink-0 items-center gap-2 rounded-md px-3 text-sm whitespace-nowrap',
                      section === item.key
                        ? 'bg-brand-green-dark font-semibold text-white'
                        : 'font-medium text-text-primary hover:bg-surface',
                    )}
                  >
                    <Icon name={item.icon} size={16} />
                    {item.label}
                  </a>
                ))}
            </nav>
            {view && (
              <div
                role="region"
                aria-label="View as"
                className="flex flex-wrap items-center gap-3 border-t border-warning/50 bg-warning-fill px-4 py-2.5 text-sm text-text-primary sm:px-8"
              >
                <Icon name="eye" size={18} className="text-warning-text" />
                <span className="min-w-0 flex-1">
                  <strong>Viewing as {viewing?.name ?? 'another account'}</strong> · read only,
                  changes are blocked · {remaining(view.expiresAt, now)} left
                </span>
                <Button size="sm" variant="neutral" onClick={() => void endView()}>
                  End View as
                </Button>
              </div>
            )}
          </header>

          <main
            id="console-main"
            tabIndex={-1}
            className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 focus:outline-none sm:px-8"
          >
            <InlineError error={error} />
            {section === 'status' && <TechnicalPanel open={open} />}
            {section === 'setup' && <SetupPanel open={open} />}
            {section === 'accounts' && <AccountsPanel readOnly={Boolean(view)} />}
            {section === 'view-as' && (
              <ViewAsPanel view={view} setView={setView} viewing={viewing} />
            )}
            {section === 'sessions' && (
              <SessionsPanel onExpired={expired} readOnly={Boolean(view)} />
            )}
            {section === 'commands' && <CommandsPanel readOnly={Boolean(view)} />}
            {section === 'backups' && (
              <div className="space-y-6">
                <SectionHeading
                  title="Backup & restore"
                  description="Choose where backups are saved, and restore the database from a backup."
                />
                <BackupLocationsPanel readOnly={Boolean(view)} />
                <RestorePanel readOnly={Boolean(view)} />
              </div>
            )}
            {section === 'diagnostics' && <DiagnosticsPanel readOnly={Boolean(view)} />}
          </main>
        </div>
      </div>
    </>
  )
}

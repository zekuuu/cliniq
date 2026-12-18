import { useState, type FormEvent } from 'react'
import { Button, Input } from '../../components'
import { notify } from '../../lib/notify'
import { developerRequest, type Account, type DeveloperSession, type ViewAs } from './developerApi'
import { date, inputClass, message, useRead } from './developerDisplay'
import { InlineError, Panel } from './DeveloperPanel'

const accountActions = {
  unlock: 'UNLOCK ACCOUNT ',
  'reset-password': 'RESET PASSWORD FOR ACCOUNT ',
  'reset-authenticator': 'RESET AUTHENTICATOR FOR ACCOUNT ',
  disable: 'DISABLE ACCOUNT ',
  enable: 'ENABLE ACCOUNT ',
  'force-sign-out': 'SIGN OUT ACCOUNT ',
} as const

export function AccountsPanel() {
  const [refresh, setRefresh] = useState(0)
  const [account, setAccount] = useState('')
  const [operation, setOperation] = useState<keyof typeof accountActions>('unlock')
  const [creating, setCreating] = useState(false)
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { data, error } = useRead<{ data: Account[] }>('accounts', refresh)
  const selected = data?.data.find((item) => item.id === account)
  const phrase = creating ? 'CREATE FIRST ADMIN' : `${accountActions[operation]}${account}`

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const fields = Object.fromEntries(new FormData(form))
    setBusy(true)
    setFailure('')
    try {
      await developerRequest(
        creating ? 'accounts/first-admin' : `accounts/${account}/${operation}`,
        'POST',
        fields,
      )
      form.reset()
      setCreating(false)
      setRefresh((value) => value + 1)
      notify.success('Account changes saved')
    } catch (error) {
      setFailure(message(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel title="Accounts and security">
      <InlineError error={error || failure} />
      {data && !data.data.some((item) => item.role === 'admin') && !creating && (
        <Button onClick={() => setCreating(true)}>Create first Admin</Button>
      )}
      {creating || data?.data.length ? (
        <form onSubmit={submit} className="mt-4 grid max-w-xl gap-4">
          {creating ? (
            <>
              <Input label="Full name" name="name" required maxLength={120} />
              <Input label="Username" name="username" required maxLength={50} />
              <p className="text-sm text-text-secondary">
                The new Admin changes this temporary password and enrolls an authenticator at first
                sign-in.
              </p>
            </>
          ) : (
            <>
              <label className="grid gap-1">
                Account
                <select
                  className={inputClass}
                  required
                  value={account}
                  onChange={(event) => setAccount(event.target.value)}
                >
                  <option value="">Select an account</option>
                  {data?.data.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.name} · {item.role === 'admin' ? 'Admin / Principal' : 'Staff'}
                      {item.deactivatedAt ? ' · Disabled' : ''}
                    </option>
                  ))}
                </select>
              </label>
              <label className="grid gap-1">
                Action
                <select
                  className={inputClass}
                  value={operation}
                  onChange={(event) =>
                    setOperation(event.target.value as keyof typeof accountActions)
                  }
                >
                  <option value="unlock">Unlock account</option>
                  <option value="reset-password">Reset password</option>
                  <option value="reset-authenticator">Reset authenticator</option>
                  <option value="force-sign-out">Force sign-out</option>
                  <option value="disable">Disable account</option>
                  <option value="enable">Enable account</option>
                </select>
              </label>
            </>
          )}
          {(creating || operation === 'reset-password') && (
            <Input
              label="Temporary password"
              name="temporaryPassword"
              type="password"
              autoComplete="new-password"
              minLength={8}
              required
            />
          )}
          {(creating || selected) && (
            <Input
              label={`Type ${phrase}`}
              name="confirmation"
              key={phrase}
              required
              autoComplete="off"
            />
          )}
          <div className="flex flex-wrap gap-2">
            <Button
              type="submit"
              variant="primary"
              disabled={!creating && !selected}
              loading={busy}
            >
              {creating ? 'Create Admin' : 'Confirm account action'}
            </Button>
            {creating && (
              <Button onClick={() => setCreating(false)} disabled={busy}>
                Cancel
              </Button>
            )}
          </div>
        </form>
      ) : null}
      {!creating && selected && (
        <AccountSecurity key={selected.id} account={selected.id} refresh={refresh} />
      )}
    </Panel>
  )
}

interface AccountSecurityMetadata {
  failedAttempts: number
  lockedUntil: string | null
  authenticator: boolean
  recentLockouts: string[]
  tokens: { createdAt: string | null; expiresAt: string | null; lastUsedAt: string | null }[]
  sessions: { available: boolean; sessions: { signedInAt: number; lastActivityAt: number }[] }
}

function AccountSecurity({ account, refresh }: { account: string; refresh: number }) {
  const { data, error } = useRead<AccountSecurityMetadata>(`accounts/${account}/security`, refresh)
  return (
    <section key={account} className="mt-5 space-y-3 border-t border-border pt-4">
      <h3 className="font-semibold">Account security details</h3>
      <InlineError error={error} />
      {data && (
        <>
          <dl className="grid gap-3 text-sm sm:grid-cols-3">
            <div>
              <dt className="text-text-secondary">Failed attempts</dt>
              <dd>{data.failedAttempts}</dd>
            </div>
            <div>
              <dt className="text-text-secondary">Authenticator</dt>
              <dd>{data.authenticator ? 'Enrolled' : 'Not enrolled'}</dd>
            </div>
            <div>
              <dt className="text-text-secondary">Locked until</dt>
              <dd>
                {data.lockedUntil ? new Date(data.lockedUntil).toLocaleString() : 'Not locked'}
              </dd>
            </div>
          </dl>
          <div>
            <h4 className="font-medium">Active sessions</h4>
            {!data.sessions.available ? (
              <p className="text-sm text-text-secondary">
                This session store does not provide inspectable metadata.
              </p>
            ) : data.sessions.sessions.length ? (
              <ul className="text-sm">
                {data.sessions.sessions.map((session, index) => (
                  <li key={index}>
                    Signed in {date(session.signedInAt)} · Last active{' '}
                    {date(session.lastActivityAt)}
                  </li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-text-secondary">No active sessions found.</p>
            )}
          </div>
          <div>
            <h4 className="font-medium">Personal access tokens</h4>
            {data.tokens.length ? (
              <ul className="text-sm">
                {data.tokens.map((token, index) => (
                  <li key={index}>
                    Created {token.createdAt ?? 'Unknown'} · Last used {token.lastUsedAt ?? 'Never'}
                  </li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-text-secondary">No personal access tokens.</p>
            )}
          </div>
          <div>
            <h4 className="font-medium">Recent account lockouts</h4>
            {data.recentLockouts.length ? (
              <ul className="text-sm">
                {data.recentLockouts.map((time, index) => (
                  <li key={index}>{new Date(time).toLocaleString()}</li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-text-secondary">No recorded lockouts.</p>
            )}
          </div>
        </>
      )}
    </section>
  )
}

export function SessionsPanel({ onExpired }: { onExpired: () => void }) {
  const [refresh, setRefresh] = useState(0)
  const [selected, setSelected] = useState<DeveloperSession>()
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { data, error } = useRead<{ sessions: DeveloperSession[] }>('sessions', refresh)

  async function revoke(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (!selected) return
    const confirmation = new FormData(event.currentTarget).get('confirmation')
    setBusy(true)
    setFailure('')
    try {
      await developerRequest(`sessions/${selected.id}`, 'DELETE', { confirmation })
      if (selected.current) onExpired()
      setSelected(undefined)
      setRefresh((value) => value + 1)
    } catch (error) {
      setFailure(message(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel title="Developer sessions">
      <InlineError error={error || failure} />
      <ul className="divide-y divide-border">
        {data?.sessions.map((session) => (
          <li key={session.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
            <span>
              {session.current ? 'This session' : `Session ${session.id.slice(0, 12)}`} · Started{' '}
              {date(session.startedAt)} · Last active {date(session.lastActivityAt)}
            </span>
            <Button onClick={() => setSelected(session)}>Sign out session</Button>
          </li>
        ))}
      </ul>
      {selected && (
        <form className="mt-4 grid max-w-lg gap-3" onSubmit={revoke}>
          <Input
            label={`Type SIGN OUT SESSION ${selected.id.slice(0, 12)}`}
            key={selected.id}
            name="confirmation"
            required
          />
          <div className="flex gap-2">
            <Button type="submit" variant="primary" loading={busy}>
              Confirm sign-out
            </Button>
            <Button onClick={() => setSelected(undefined)}>Cancel</Button>
          </div>
        </form>
      )}
    </Panel>
  )
}

export function ViewAsPanel({
  view,
  setView,
}: {
  view: ViewAs | null
  setView: (view: ViewAs | null) => void
}) {
  const { data: accounts, error: accountError } = useRead<{ data: Account[] }>('accounts')
  const [resource, setResource] = useState('students')
  const [records, setRecords] = useState<unknown>()
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const actor = accounts?.data.find((account) => Number(account.id) === view?.userId)

  async function open(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const userId = Number(new FormData(event.currentTarget).get('account'))
    setBusy(true)
    setError('')
    try {
      const result = await developerRequest<{ viewAs: ViewAs }>('view-as/start', 'POST', { userId })
      setView(result.viewAs)
      setRecords(undefined)
    } catch (failure) {
      setError(message(failure))
    } finally {
      setBusy(false)
    }
  }

  async function read(path: string) {
    setBusy(true)
    setError('')
    try {
      setRecords((await developerRequest<{ data: unknown }>(`view-as/${path}`)).data)
    } catch (failure) {
      setError(message(failure))
      setRecords(undefined)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel title="View as">
      <InlineError error={error || accountError} />
      {!view ? (
        <form className="grid max-w-lg gap-4" onSubmit={open}>
          <label className="grid gap-1">
            Account
            <select name="account" className={inputClass} required>
              <option value="">Select an active account</option>
              {accounts?.data
                .filter((account) => !account.deactivatedAt)
                .map((account) => (
                  <option key={account.id} value={account.id}>
                    {account.name}
                  </option>
                ))}
            </select>
          </label>
          <Button loading={busy} type="submit" variant="primary">
            Start read-only view
          </Button>
        </form>
      ) : (
        <div className="space-y-4">
          <p className="font-medium">
            Viewing as {actor?.name ?? 'the selected account'} until {date(view.expiresAt)}.
          </p>
          <div className="flex flex-wrap items-end gap-3">
            <label className="grid gap-1">
              Records
              <select
                className={inputClass}
                value={resource}
                onChange={(event) => {
                  setRecords(undefined)
                  setResource(event.target.value)
                }}
              >
                <option value="students">Students</option>
                <option value="incidents">Incidents</option>
                {actor?.role !== 'admin' && (
                  <>
                    <option value="visits">Visits</option>
                    <option value="letters">Excuse letters</option>
                  </>
                )}
              </select>
            </label>
            <Button onClick={() => void read(resource)} loading={busy}>
              Open records
            </Button>
            <Button
              onClick={() =>
                void developerRequest('view-as/end', 'POST').then(
                  () => {
                    setRecords(undefined)
                    setView(null)
                  },
                  (failure) => setError(message(failure)),
                )
              }
            >
              End View as
            </Button>
          </div>
          {Array.isArray(records) ? (
            <ul className="divide-y divide-border">
              {records.map((record, index) => {
                if (!record || typeof record !== 'object') return null
                const row = record as Record<string, unknown>
                const id = row.id
                const label = String(
                  row.fullName ?? row.complaint ?? row.lrn ?? `Record ${String(id ?? index + 1)}`,
                )
                return (
                  <li
                    key={String(id ?? index)}
                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                  >
                    <span>{label}</span>
                    {typeof id === 'string' && /^\d+$/.test(id) && (
                      <Button loading={busy} onClick={() => void read(`${resource}/${id}`)}>
                        Open
                      </Button>
                    )}
                  </li>
                )
              })}
            </ul>
          ) : records && typeof records === 'object' ? (
            <dl className="grid gap-3 sm:grid-cols-2">
              {Object.entries(records)
                .filter(([, value]) => value !== null && value !== '')
                .map(([key, value]) => (
                  <div key={key}>
                    <dt className="text-sm text-text-secondary">
                      {key.replace(/([a-z])([A-Z])/g, '$1 $2')}
                    </dt>
                    <dd className="break-words text-sm">
                      {typeof value === 'object' ? (
                        <pre className="whitespace-pre-wrap font-sans">
                          {JSON.stringify(value, null, 2)}
                        </pre>
                      ) : (
                        String(value)
                      )}
                    </dd>
                  </div>
                ))}
            </dl>
          ) : null}
        </div>
      )}
    </Panel>
  )
}

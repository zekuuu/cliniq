import { useState } from 'react'
import {
  ActionMenu,
  Badge,
  Button,
  DataTable,
  EmptyState,
  Input,
  Modal,
  Select,
  type ActionMenuItem,
  type DataTableColumn,
} from '../../components'
import { notify } from '../../lib/notify'
import { developerRequest, type Account, type DeveloperSession, type ViewAs } from './developerApi'
import { humanize, message, remaining, useRead, when } from './developerDisplay'
import {
  ConfirmDialog,
  Fact,
  InlineError,
  LoadingRows,
  Note,
  Panel,
  SectionHeading,
} from './DeveloperPanel'

type Operation =
  'unlock' | 'reset-password' | 'reset-authenticator' | 'force-sign-out' | 'disable' | 'enable'

/** The typed verb and target of each account action (ADR-108); the account ID follows. */
const operations: Record<
  Operation,
  {
    phrase: string
    label: string
    title: string
    done: string
    description: string
    destructive?: boolean
  }
> = {
  unlock: {
    phrase: 'UNLOCK ACCOUNT ',
    label: 'Unlock',
    title: 'Unlock account',
    done: 'Account unlocked',
    description: 'Clears the failed sign-in count so the account can sign in again now.',
  },
  'reset-password': {
    phrase: 'RESET PASSWORD FOR ACCOUNT ',
    label: 'Reset password',
    title: 'Reset password',
    done: 'Password reset',
    description: 'Sets a temporary password. The person must change it at their next sign-in.',
  },
  'reset-authenticator': {
    phrase: 'RESET AUTHENTICATOR FOR ACCOUNT ',
    label: 'Reset authenticator',
    title: 'Reset authenticator',
    done: 'Authenticator reset',
    description:
      'Removes the authenticator app and its recovery codes. The person sets it up again from their account menu.',
    destructive: true,
  },
  'force-sign-out': {
    phrase: 'SIGN OUT ACCOUNT ',
    label: 'Sign out everywhere',
    title: 'Sign out everywhere',
    done: 'Account signed out',
    description: 'Ends every open CLINIQ session of this account.',
  },
  disable: {
    phrase: 'DISABLE ACCOUNT ',
    label: 'Disable account',
    title: 'Disable account',
    done: 'Account disabled',
    description:
      'The person can no longer sign in. Their records stay, and the account can be enabled again.',
    destructive: true,
  },
  enable: {
    phrase: 'ENABLE ACCOUNT ',
    label: 'Enable account',
    title: 'Enable account',
    done: 'Account enabled',
    description: 'The person can sign in again.',
  },
}

function roleLabel(account: Account) {
  return account.role === 'admin' ? 'Admin / Principal' : 'Staff'
}

function AccountStatus({ account }: { account: Account }) {
  return (
    <span className="flex flex-wrap gap-1.5">
      {account.deactivatedAt ? (
        <Badge tone="neutral" variant="soft">
          Disabled
        </Badge>
      ) : (
        <Badge tone="success" variant="soft">
          Active
        </Badge>
      )}
      {account.locked && (
        <Badge tone="error" variant="soft">
          Locked
        </Badge>
      )}
      {account.passwordChangePending && (
        <Badge tone="info" variant="soft" icon={null}>
          Password change pending
        </Badge>
      )}
      {account.authenticator === false && !account.deactivatedAt && (
        <Badge tone="warning" variant="soft">
          No authenticator
        </Badge>
      )}
    </span>
  )
}

export function AccountsPanel({ readOnly }: { readOnly: boolean }) {
  const [refresh, setRefresh] = useState(0)
  const { data, error, loading, reload } = useRead<{ data: Account[] }>('accounts', refresh)
  const [action, setAction] = useState<{ account: Account; operation: Operation }>()
  const [creating, setCreating] = useState(false)
  const [details, setDetails] = useState<Account>()
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const accounts = data?.data ?? []
  const hasAdmin = accounts.some((account) => account.role === 'admin')

  async function submit(path: string, fields: Record<string, string>, done: string) {
    setBusy(true)
    setFailure('')
    try {
      await developerRequest(path, 'POST', fields)
      setAction(undefined)
      setCreating(false)
      setRefresh((value) => value + 1)
      notify.success(done)
    } catch (problem) {
      setFailure(message(problem))
    } finally {
      setBusy(false)
    }
  }

  function start(account: Account, operation: Operation) {
    setFailure('')
    setAction({ account, operation })
  }

  function items(account: Account): ActionMenuItem[] {
    const blocked = readOnly ? 'End View as first' : undefined
    const list: ActionMenuItem[] = [
      {
        key: 'details',
        label: 'Security details',
        icon: 'eye',
        onSelect: () => setDetails(account),
      },
    ]
    const add = (operation: Operation, icon: ActionMenuItem['icon'], dividerBefore = false) =>
      list.push({
        key: operation,
        label: operations[operation].label,
        icon,
        dividerBefore,
        variant: operations[operation].destructive ? 'destructive' : 'default',
        disabled: readOnly,
        disabledReason: blocked,
        onSelect: () => start(account, operation),
      })
    if (account.locked) add('unlock', 'lock', true)
    add('reset-password', 'pencil', !account.locked)
    if (account.authenticator) add('reset-authenticator', 'shieldPlus')
    if (!account.deactivatedAt) add('force-sign-out', 'logout')
    add(
      account.deactivatedAt ? 'enable' : 'disable',
      account.deactivatedAt ? 'checkCircle' : 'xCircle',
      true,
    )
    return list
  }

  const columns: DataTableColumn<Account>[] = [
    {
      key: 'name',
      header: 'Name',
      rowHeader: true,
      cell: (account) => (
        <span className="flex flex-col">
          <span className="font-medium text-text-primary">{account.name}</span>
          <span className="text-xs text-text-secondary">
            {account.username} · ID {account.id}
          </span>
        </span>
      ),
    },
    { key: 'role', header: 'Role', cell: roleLabel, width: '10rem' },
    { key: 'status', header: 'Status', cell: (account) => <AccountStatus account={account} /> },
    {
      key: 'lastLogin',
      header: 'Last sign-in',
      width: '12rem',
      cell: (account) => when(account.lastLogin, 'Never'),
    },
    {
      key: 'actions',
      header: <span className="sr-only">Actions</span>,
      width: '4rem',
      align: 'right',
      cell: (account) => (
        <ActionMenu label={`More actions for ${account.name}`} items={items(account)} />
      ),
    },
  ]

  const current = action && operations[action.operation]

  return (
    <>
      <SectionHeading
        title="Accounts"
        description="Clinic accounts and their sign-in security. Every change asks for a typed confirmation and is recorded in the developer activity log."
      />
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={4} />}
      {data && !hasAdmin && (
        <div className="mb-5">
          <Note tone="warning">
            <p className="font-semibold">There is no Admin / Principal account yet.</p>
            <p className="mt-0.5">
              Create it here. The Principal changes the temporary password and sets up an
              authenticator app at their first sign-in.
            </p>
            <Button
              className="mt-3"
              variant="primary"
              icon="plus"
              disabled={readOnly}
              onClick={() => {
                setFailure('')
                setCreating(true)
              }}
            >
              Create the first Admin
            </Button>
          </Note>
        </div>
      )}
      {data &&
        (accounts.length ? (
          <Panel title={`${accounts.length} ${accounts.length === 1 ? 'account' : 'accounts'}`}>
            <DataTable
              caption="Clinic accounts"
              hideCaption
              columns={columns}
              rows={accounts}
              rowKey={(account) => account.id}
            />
          </Panel>
        ) : (
          <EmptyState icon="users" title="No clinic accounts yet" />
        ))}

      <ConfirmDialog
        open={creating}
        title="Create the first Admin"
        phrase="CREATE FIRST ADMIN"
        confirmLabel="Create Admin"
        busy={busy}
        error={failure}
        description="Give the temporary password to the Principal in person."
        onClose={() => setCreating(false)}
        onConfirm={(fields) => void submit('accounts/first-admin', fields, 'First Admin created')}
      >
        <Input data-autofocus label="Full name" name="name" required maxLength={120} />
        <Input label="Username" name="username" required maxLength={50} autoComplete="off" />
        <Input
          label="Temporary password"
          name="temporaryPassword"
          type="password"
          autoComplete="new-password"
          minLength={8}
          required
          hint="At least 8 characters."
        />
      </ConfirmDialog>

      <ConfirmDialog
        open={Boolean(action)}
        title={current ? `${current.title}: ${action?.account.name}` : ''}
        phrase={action && current ? `${current.phrase}${action.account.id}` : ''}
        confirmLabel={current?.label ?? ''}
        destructive={current?.destructive}
        busy={busy}
        error={failure}
        description={current?.description}
        onClose={() => setAction(undefined)}
        onConfirm={(fields) =>
          action &&
          current &&
          void submit(`accounts/${action.account.id}/${action.operation}`, fields, current.done)
        }
      >
        {action?.operation === 'reset-password' && (
          <Input
            data-autofocus
            label="Temporary password"
            name="temporaryPassword"
            type="password"
            autoComplete="new-password"
            minLength={8}
            required
            hint="At least 8 characters. Tell the person in private."
          />
        )}
      </ConfirmDialog>

      <Modal
        open={Boolean(details)}
        title={details ? `Security details: ${details.name}` : ''}
        onClose={() => setDetails(undefined)}
      >
        {details && <AccountSecurity account={details.id} refresh={refresh} />}
      </Modal>
    </>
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
  const { data, error, reload } = useRead<AccountSecurityMetadata>(
    `accounts/${account}/security`,
    refresh,
  )
  if (error) return <InlineError error={error} onRetry={reload} />
  if (!data) return <LoadingRows rows={4} />
  return (
    <div className="space-y-5">
      <dl className="-my-3 divide-y divide-border">
        <Fact
          label="Authenticator app"
          value=""
          tone={data.authenticator ? 'success' : 'warning'}
          state={data.authenticator ? 'Set up' : 'Not set up'}
        />
        <Fact label="Failed sign-in attempts" value={String(data.failedAttempts)} />
        <Fact
          label="Locked until"
          value={data.lockedUntil ? when(data.lockedUntil) : 'Not locked'}
        />
      </dl>
      <section>
        <h3 className="text-sm font-semibold text-text-primary">Open sessions</h3>
        {!data.sessions.available ? (
          <p className="mt-1 text-sm text-text-secondary">
            This session store does not show session details.
          </p>
        ) : data.sessions.sessions.length ? (
          <ul className="mt-1 space-y-1 text-sm text-text-primary">
            {data.sessions.sessions.map((session, index) => (
              <li key={index}>
                Signed in {when(session.signedInAt)} · last active {when(session.lastActivityAt)}
              </li>
            ))}
          </ul>
        ) : (
          <p className="mt-1 text-sm text-text-secondary">No open sessions.</p>
        )}
      </section>
      <section>
        <h3 className="text-sm font-semibold text-text-primary">Recent lockouts</h3>
        {data.recentLockouts.length ? (
          <ul className="mt-1 space-y-1 text-sm text-text-primary">
            {data.recentLockouts.map((time, index) => (
              <li key={index}>{when(time)}</li>
            ))}
          </ul>
        ) : (
          <p className="mt-1 text-sm text-text-secondary">None recorded.</p>
        )}
      </section>
      {data.tokens.length > 0 && (
        <section>
          <h3 className="text-sm font-semibold text-text-primary">Access tokens</h3>
          <ul className="mt-1 space-y-1 text-sm text-text-primary">
            {data.tokens.map((token, index) => (
              <li key={index}>
                Created {when(token.createdAt, 'unknown')} · last used{' '}
                {when(token.lastUsedAt, 'never')}
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  )
}

export function SessionsPanel({
  onExpired,
  readOnly,
}: {
  onExpired: () => void
  readOnly: boolean
}) {
  const [refresh, setRefresh] = useState(0)
  const [selected, setSelected] = useState<DeveloperSession>()
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { data, error, loading, reload } = useRead<{ sessions: DeveloperSession[] }>(
    'sessions',
    refresh,
  )

  async function revoke(fields: Record<string, string>) {
    if (!selected) return
    setBusy(true)
    setFailure('')
    try {
      await developerRequest(`sessions/${selected.id}`, 'DELETE', fields)
      if (selected.current) onExpired()
      setSelected(undefined)
      setRefresh((value) => value + 1)
    } catch (problem) {
      setFailure(message(problem))
    } finally {
      setBusy(false)
    }
  }

  const columns: DataTableColumn<DeveloperSession>[] = [
    {
      key: 'session',
      header: 'Session',
      rowHeader: true,
      cell: (session) =>
        session.current ? (
          <span className="flex items-center gap-2 font-medium">
            This browser
            <Badge tone="success" variant="soft" icon={null}>
              Current
            </Badge>
          </span>
        ) : (
          <code className="text-sm">{session.id.slice(0, 12)}</code>
        ),
    },
    { key: 'started', header: 'Signed in', cell: (session) => when(session.startedAt) },
    { key: 'active', header: 'Last active', cell: (session) => when(session.lastActivityAt) },
    {
      key: 'action',
      header: <span className="sr-only">Actions</span>,
      align: 'right',
      cell: (session) => (
        <Button
          size="sm"
          variant={session.current ? 'neutral' : 'secondary'}
          disabled={readOnly}
          title={readOnly ? 'End View as first' : undefined}
          onClick={() => {
            setFailure('')
            setSelected(session)
          }}
        >
          {session.current ? 'Sign out here' : 'Sign out'}
        </Button>
      ),
    },
  ]

  return (
    <>
      <SectionHeading
        title="Developer sessions"
        description="Browsers signed in to this console. Sign out any you do not recognise."
      />
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={2} />}
      {data && (
        <Panel title="Signed-in browsers">
          <DataTable
            caption="Developer sessions"
            hideCaption
            columns={columns}
            rows={data.sessions}
            rowKey={(session) => session.id}
          />
        </Panel>
      )}
      <ConfirmDialog
        open={Boolean(selected)}
        title={selected?.current ? 'Sign out of this browser' : 'Sign out a session'}
        phrase={selected ? `SIGN OUT SESSION ${selected.id.slice(0, 12)}` : ''}
        confirmLabel="Sign out"
        destructive
        busy={busy}
        error={failure}
        description={
          selected?.current
            ? 'This is the browser you are using. You will need the USB key and a code to sign in again.'
            : 'That browser must sign in again with the USB key and a code.'
        }
        onClose={() => setSelected(undefined)}
        onConfirm={(fields) => void revoke(fields)}
      />
    </>
  )
}

const resources = [
  { value: 'students', label: 'Students' },
  { value: 'incidents', label: 'Incidents' },
  { value: 'visits', label: 'Visits', staffOnly: true },
  { value: 'letters', label: 'Excuse letters', staffOnly: true },
]

function recordLabel(row: Record<string, unknown>, index: number) {
  return String(row.fullName ?? row.complaint ?? row.lrn ?? `Record ${String(row.id ?? index + 1)}`)
}

export function ViewAsPanel({
  view,
  setView,
  viewing,
}: {
  view: ViewAs | null
  setView: (view: ViewAs | null) => void
  viewing?: Account
}) {
  const { data: accounts, error: accountError, reload } = useRead<{ data: Account[] }>('accounts')
  const [account, setAccount] = useState('')
  const [resource, setResource] = useState('students')
  const [records, setRecords] = useState<unknown>()
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function start() {
    setBusy(true)
    setError('')
    try {
      const result = await developerRequest<{ viewAs: ViewAs }>('view-as/start', 'POST', {
        userId: Number(account),
      })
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

  async function end() {
    try {
      await developerRequest('view-as/end', 'POST')
      setRecords(undefined)
      setView(null)
    } catch (failure) {
      setError(message(failure))
    }
  }

  const options = resources
    .filter((item) => !(item.staffOnly && viewing?.role === 'admin'))
    .map(({ value, label }) => ({ value, label }))
  const list = Array.isArray(records)
    ? records.filter(
        (row): row is Record<string, unknown> => Boolean(row) && typeof row === 'object',
      )
    : undefined
  const record =
    records && !Array.isArray(records) && typeof records === 'object'
      ? (records as Record<string, unknown>)
      : undefined

  return (
    <>
      <SectionHeading
        title="View as"
        description="See what one clinic account sees, read-only, for at most five minutes. Student LRNs stay masked, and every record you open is recorded."
      />
      <InlineError error={error || accountError} onRetry={accountError ? reload : undefined} />
      {!view ? (
        <Panel title="Start a read-only view">
          <div className="flex flex-wrap items-end gap-3">
            <div className="w-full max-w-sm">
              <Select
                label="Account"
                value={account}
                placeholder="Choose an active account"
                options={(accounts?.data ?? [])
                  .filter((item) => !item.deactivatedAt)
                  .map((item) => ({ value: item.id, label: `${item.name} · ${roleLabel(item)}` }))}
                onChange={setAccount}
              />
            </div>
            <Button
              variant="primary"
              icon="eye"
              loading={busy}
              disabled={!account}
              onClick={() => void start()}
            >
              Start read-only view
            </Button>
          </div>
        </Panel>
      ) : (
        <Panel
          title={`Viewing as ${viewing?.name ?? 'the selected account'}`}
          description={`Ends in ${remaining(view.expiresAt)}. Changes are blocked everywhere in the console until it ends.`}
          actions={
            <Button size="sm" onClick={() => void end()}>
              End View as
            </Button>
          }
        >
          <div className="flex flex-wrap items-end gap-3">
            <div className="w-56">
              <Select
                label="Records"
                value={resource}
                options={options}
                onChange={(value) => {
                  setRecords(undefined)
                  setResource(value)
                }}
              />
            </div>
            <Button loading={busy} onClick={() => void read(resource)}>
              Open records
            </Button>
            {record && (
              <Button variant="neutral" icon="chevronLeft" onClick={() => void read(resource)}>
                Back to the list
              </Button>
            )}
          </div>
          <div className="mt-5">
            {list &&
              (list.length ? (
                <ul className="divide-y divide-border rounded-md border border-border">
                  {list.map((row, index) => {
                    const id = row.id
                    return (
                      <li
                        key={String(id ?? index)}
                        className="flex flex-wrap items-center justify-between gap-2 px-3 py-2"
                      >
                        <span className="text-sm text-text-primary">{recordLabel(row, index)}</span>
                        {typeof id === 'string' && /^\d+$/.test(id) && (
                          <Button
                            size="sm"
                            variant="neutral"
                            onClick={() => void read(`${resource}/${id}`)}
                          >
                            Open
                          </Button>
                        )}
                      </li>
                    )
                  })}
                </ul>
              ) : (
                <EmptyState icon="inbox" title="No records for this account" />
              ))}
            {record && (
              <dl className="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                {Object.entries(record)
                  .filter(([, value]) => value !== null && value !== '')
                  .map(([key, value]) => (
                    <div key={key} className="min-w-0">
                      <dt className="text-xs text-text-secondary">{humanize(key)}</dt>
                      <dd className="mt-0.5 text-sm break-words text-text-primary">
                        {typeof value === 'object' ? (
                          <pre className="rounded-md bg-surface p-2 font-mono text-xs whitespace-pre-wrap">
                            {JSON.stringify(value, null, 2)}
                          </pre>
                        ) : (
                          String(value)
                        )}
                      </dd>
                    </div>
                  ))}
              </dl>
            )}
          </div>
        </Panel>
      )}
    </>
  )
}

import { useMemo, useState } from 'react'
import {
  Badge,
  Button,
  DataTable,
  EmptyState,
  Icon,
  Input,
  Pagination,
  Select,
  type BadgeTone,
  type DataTableColumn,
} from '../../components'
import { notify } from '../../lib/notify'
import { cn } from '../../lib/cn'
import { APP_VERSION } from '../../config/appVersion'
import { developerRequest, mockConsole, type TechnicalStatus } from './developerApi'
import { bytes, humanize, message, useRead, when } from './developerDisplay'
import {
  ConfirmDialog,
  Fact,
  InlineError,
  LoadingRows,
  Note,
  Panel,
  SectionHeading,
} from './DeveloperPanel'
import type { Section } from './DeveloperConsole'
import { setupSteps, stepBadge, type SetupState } from './developerSetup'
import { useTable } from './developerTable'

interface Check {
  label: string
  value: string
  tone?: BadgeTone
  state?: string
}

function statusGroups(data: TechnicalStatus): { title: string; checks: Check[] }[] {
  const schedule = data.backupSchedule
  const free = data.disk.availableBytes
  const lowDisk = free !== null && data.disk.totalBytes ? free / data.disk.totalBytes < 0.1 : false
  return [
    {
      title: 'Clinic app',
      checks: [
        data.maintenance
          ? { label: 'Staff access', value: '', tone: 'warning', state: 'Paused for maintenance' }
          : { label: 'Staff access', value: '', tone: 'success', state: 'Open' },
        data.databaseVersion
          ? { label: 'Database', value: '', tone: 'success', state: 'Connected' }
          : { label: 'Database', value: '', tone: 'error', state: 'Not reachable' },
        {
          label: 'Free disk space',
          value: bytes(free),
          ...(lowDisk ? { tone: 'warning' as const, state: 'Low' } : {}),
        },
      ],
    },
    {
      title: 'Backups',
      checks: [
        !schedule
          ? { label: 'Automatic backups', value: '', tone: 'neutral', state: 'Unknown' }
          : schedule.schedulerRunning
            ? { label: 'Automatic backups', value: '', tone: 'success', state: 'Running' }
            : { label: 'Automatic backups', value: '', tone: 'error', state: 'Not running' },
        { label: 'Scheduler last ran', value: when(schedule?.schedulerLastSeenAt, 'Never') },
        {
          label: 'Next backup',
          value: when(schedule?.nextAt),
          ...(schedule?.missed ? { tone: 'warning' as const, state: 'Missed' } : {}),
        },
        data.backupKey.fingerprint
          ? { label: 'Backup key', value: '', tone: 'success', state: 'Installed' }
          : { label: 'Backup key', value: '', tone: 'warning', state: 'Not installed' },
      ],
    },
    {
      title: 'Software',
      checks: [
        { label: 'CLINIQ', value: APP_VERSION },
        { label: 'Laravel', value: data.laravelVersion },
        { label: 'PHP', value: data.phpVersion },
        { label: 'MariaDB', value: data.databaseVersion ?? 'Unavailable' },
        {
          label: 'Sodium extension',
          value: '',
          tone: data.sodium ? 'success' : 'error',
          state: data.sodium ? 'Loaded' : 'Missing',
        },
        {
          label: 'ZIP extension',
          value: '',
          tone: data.zip ? 'success' : 'error',
          state: data.zip ? 'Loaded' : 'Missing',
        },
      ],
    },
  ]
}

export function TechnicalPanel({ open }: { open: (section: Section) => void }) {
  const { data, error, loading, reload } = useRead<TechnicalStatus>('status')
  const groups = data ? statusGroups(data) : []
  const problems = groups.flatMap((group) =>
    group.checks.filter((check) => check.tone === 'error' || check.tone === 'warning'),
  )
  return (
    <>
      <SectionHeading
        title="Status"
        description="Is the clinic app working, and are backups being made?"
      />
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={6} />}
      {data && (
        <div className="space-y-6">
          {problems.length > 0 ? (
            <Note tone="warning">
              <p className="font-semibold">
                {problems.length === 1
                  ? '1 item needs attention'
                  : `${problems.length} items need attention`}
                : {problems.map((problem) => problem.label).join(', ')}.
              </p>
              <button
                type="button"
                onClick={() => open('setup')}
                className="mt-1 cursor-pointer font-medium text-brand-green-dark underline-offset-2 hover:underline"
              >
                Open the setup checklist
              </button>
            </Note>
          ) : (
            <Note>Everything checked here is working.</Note>
          )}
          <div className="grid gap-6 lg:grid-cols-3">
            {groups.map((group) => (
              <Panel key={group.title} title={group.title}>
                <dl className="-my-3 divide-y divide-border">
                  {group.checks.map((check) => (
                    <Fact key={check.label} {...check} />
                  ))}
                </dl>
              </Panel>
            ))}
          </div>
          <div>
            <Button icon="refresh" onClick={reload} loading={loading}>
              Refresh
            </Button>
          </div>
        </div>
      )}
    </>
  )
}

function CopyCommand({ command }: { command: string }) {
  const [copied, setCopied] = useState(false)
  return (
    <span className="mt-1.5 inline-flex max-w-full items-center gap-2 rounded-md border border-border bg-surface py-1 pr-1 pl-3">
      <code className="truncate text-xs">{command}</code>
      <Button
        size="sm"
        variant="neutral"
        done={copied}
        doneText="Copied"
        onClick={() => {
          void navigator.clipboard?.writeText(command).then(() => {
            setCopied(true)
            setTimeout(() => setCopied(false), 1500)
          })
        }}
      >
        Copy
      </Button>
    </span>
  )
}

export function SetupPanel({ open }: { open: (section: Section) => void }) {
  const { data, error, loading, reload } = useRead<SetupState>('setup')
  const steps = data ? setupSteps(data) : []
  const done = steps.filter((step) => step.state === 'done').length
  return (
    <>
      <SectionHeading
        title="Setup"
        description="What this PC needs before the clinic uses it, in order."
      />
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={7} />}
      {data && (
        <Panel
          title={done === steps.length ? 'Setup is complete' : `${done} of ${steps.length} done`}
          description={
            done === steps.length
              ? 'Real student records can be imported after the school signs the data privacy agreement.'
              : undefined
          }
          actions={
            <Button size="sm" icon="refresh" onClick={reload} loading={loading}>
              Check again
            </Button>
          }
        >
          <div
            className="mb-2 h-1.5 overflow-hidden rounded-full bg-surface"
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={steps.length}
            aria-valuenow={done}
            aria-label="Setup progress"
          >
            <div
              className="h-full rounded-full bg-brand-green transition-[width] duration-300 motion-reduce:transition-none"
              style={{ width: `${(done / steps.length) * 100}%` }}
            />
          </div>
          <ol className="divide-y divide-border">
            {steps.map((step, index) => {
              const badge = stepBadge[step.state]
              return (
                <li key={step.label} className="flex flex-wrap items-start gap-3 py-4">
                  <span
                    className={cn(
                      'flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                      step.state === 'done'
                        ? 'bg-success text-white'
                        : step.state === 'problem'
                          ? 'bg-error text-white'
                          : 'border border-border text-text-secondary',
                    )}
                    aria-hidden="true"
                  >
                    {step.state === 'done' ? (
                      <Icon name="check" size={16} />
                    ) : step.state === 'problem' ? (
                      <Icon name="x" size={16} />
                    ) : (
                      index + 1
                    )}
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="flex flex-wrap items-center gap-2 font-medium text-text-primary">
                      {step.label}
                      <Badge tone={badge.tone} variant="soft">
                        {badge.label}
                      </Badge>
                    </p>
                    <p className="mt-0.5 text-sm text-text-secondary">{step.detail}</p>
                    {step.checks && step.state !== 'done' && (
                      <ul className="mt-2 grid gap-1 text-sm sm:grid-cols-2">
                        {step.checks.map((check) => (
                          <li key={check.label} className="flex items-center gap-1.5">
                            <Icon
                              name={check.ok ? 'checkCircle' : 'xCircle'}
                              size={16}
                              className={check.ok ? 'text-success' : 'text-error'}
                            />
                            {check.label}
                            <span className="sr-only">
                              {check.ok ? ', working' : ', not working'}
                            </span>
                          </li>
                        ))}
                      </ul>
                    )}
                    {step.help && <p className="mt-2 text-sm text-text-primary">{step.help}</p>}
                    {step.command && <CopyCommand command={step.command} />}
                  </div>
                  {step.action && (
                    <Button size="sm" variant="primary" onClick={() => open(step.action!.section)}>
                      {step.action.label}
                    </Button>
                  )}
                </li>
              )
            })}
          </ol>
        </Panel>
      )}
    </>
  )
}

interface Diagnostics {
  contents: string[]
  tables: string[]
  browsableTables: string[]
  versionsAndConfig: Record<string, string | boolean>
  flags: { testToasts: boolean }
  recentTechnicalEvents: { time: string; action: string; outcome: string }[]
}

interface TableDetails {
  rowCount: number
  columns: { name: string; type: string; nullable: boolean }[]
  indexes: { name: string; columns: string[]; unique: boolean }[]
  rows: Record<string, unknown>[] | null
}

const outcomeTone: Record<string, BadgeTone> = {
  failed: 'error',
  completed: 'success',
  ok: 'success',
  started: 'info',
}

/** What each recorded developer action means, in plain words. Unknown codes fall back to the code. */
const eventLabels: Record<string, string> = {
  'sign-in': 'Signed in',
  'sign-out': 'Signed out',
  'technical-status': 'Opened Status',
  'first-install': 'Opened Setup',
  accounts: 'Opened the account list',
  'account-security': 'Opened an account’s security details',
  'create-first-admin': 'Created the first Admin',
  'configure-activity-readers': 'Chose the activity readers',
  'developer-sessions': 'Opened Developer sessions',
  'revoke-developer-session': 'Signed out a developer session',
  'view-as': 'Used View as',
  diagnostics: 'Opened Diagnostics',
  'diagnostics-export': 'Downloaded the diagnostic ZIP',
  'database-schema': 'Looked at a database table',
  'developer-self-check': 'Ran the self-check',
  'test-toasts-flag': 'Changed the test-toast setting',
  'maintenance-commands': 'Opened Commands',
  'operation-history': 'Opened the job list',
  'backup-locations': 'Opened the backup locations',
  'add-backup-location': 'Added a backup location',
  'change-backup-location': 'Turned a backup location on or off',
  'restore-options': 'Opened Backup & restore',
  'restore-request': 'Started a restore job',
  'previous-databases': 'Looked at kept databases',
  'browse-folders': 'Browsed folders on this PC',
  'backup-now': 'Ran Back up now',
  'sync-holidays': 'Ran Sync holidays',
  'close-missed-follow-ups': 'Ran Close missed follow-ups',
  'clear-compiled-caches': 'Ran Clear compiled caches',
  'apply-migrations': 'Ran Apply database updates',
  'setup-backup-key': 'Ran Set up backup key',
  'rotate-backup-key': 'Ran Rotate backup key',
  'check-backup-readiness': 'Ran Check backup readiness',
}

function eventLabel(action: string) {
  if (action.startsWith('view-as-'))
    return `View as: opened ${humanize(action.slice(8)).toLowerCase()}`
  return eventLabels[action] ?? humanize(action)
}

function cellText(value: unknown) {
  if (value === null || value === undefined) return '—'
  return typeof value === 'object' ? JSON.stringify(value) : String(value)
}

export function DiagnosticsPanel({ readOnly }: { readOnly: boolean }) {
  const [refresh, setRefresh] = useState(0)
  const { data, error, loading, reload } = useRead<Diagnostics>('diagnostics', refresh)
  const [table, setTable] = useState('')
  const [details, setDetails] = useState<TableDetails>()
  const [checks, setChecks] = useState<Record<string, string>>()
  const [checking, setChecking] = useState(false)
  const [failure, setFailure] = useState('')
  const [eventSearch, setEventSearch] = useState('')
  const [eventOutcome, setEventOutcome] = useState('')
  const [flagOpen, setFlagOpen] = useState(false)
  const [flagBusy, setFlagBusy] = useState(false)
  const [flagError, setFlagError] = useState('')

  async function inspect(name: string) {
    setTable(name)
    setDetails(undefined)
    setFailure('')
    if (!name) return
    try {
      setDetails(
        await developerRequest<TableDetails>(`diagnostics/schema/${encodeURIComponent(name)}`),
      )
    } catch (problem) {
      setFailure(message(problem))
    }
  }

  async function selfCheck() {
    setChecking(true)
    setFailure('')
    try {
      setChecks(
        (await developerRequest<{ checks: Record<string, string> }>('diagnostics/self-check'))
          .checks,
      )
    } catch (problem) {
      setFailure(message(problem))
    } finally {
      setChecking(false)
    }
  }

  async function changeFlag(fields: Record<string, string>) {
    setFlagBusy(true)
    setFlagError('')
    try {
      await developerRequest('diagnostics/flags/test-toasts', 'PUT', {
        enabled: !data?.flags.testToasts,
        confirmation: fields.confirmation,
      })
      setFlagOpen(false)
      setRefresh((value) => value + 1)
    } catch (problem) {
      setFlagError(message(problem))
    } finally {
      setFlagBusy(false)
    }
  }

  const events = useMemo(
    () =>
      (data?.recentTechnicalEvents ?? []).filter(
        (event) =>
          (!eventOutcome || event.outcome === eventOutcome) &&
          `${eventLabel(event.action)} ${event.action} ${event.outcome}`
            .toLowerCase()
            .includes(eventSearch.toLowerCase().trim()),
      ),
    [data, eventOutcome, eventSearch],
  )
  const eventTable = useTable<
    Diagnostics['recentTechnicalEvents'][number],
    'time' | 'action' | 'outcome'
  >(events, { key: 'time', direction: 'descending' }, (event, key) =>
    key === 'time'
      ? Date.parse(event.time)
      : key === 'action'
        ? eventLabel(event.action)
        : humanize(event.outcome),
  )
  const columnTable = useTable<TableDetails['columns'][number], 'name' | 'type'>(
    details?.columns ?? [],
    { key: 'name', direction: 'ascending' },
    (column, key) => (key === 'name' ? column.name : column.type),
  )
  const eventColumns: DataTableColumn<Diagnostics['recentTechnicalEvents'][number]>[] = [
    {
      key: 'time',
      header: 'Time',
      cell: (event) => when(event.time),
      width: '14rem',
      sort: eventTable.sortColumn('time', 'Time'),
    },
    {
      key: 'action',
      header: 'What happened',
      cell: (event) => eventLabel(event.action),
      sort: eventTable.sortColumn('action', 'What happened'),
    },
    {
      key: 'outcome',
      header: 'Result',
      width: '10rem',
      sort: eventTable.sortColumn('outcome', 'Result'),
      cell: (event) => (
        <Badge tone={outcomeTone[event.outcome] ?? 'neutral'} variant="soft">
          {humanize(event.outcome)}
        </Badge>
      ),
    },
  ]
  const sampleKeys = details?.rows?.length ? Object.keys(details.rows[0]) : []
  const flagPhrase = `${data?.flags.testToasts ? 'DISABLE' : 'ENABLE'} FLAG TEST TOASTS`

  return (
    <>
      <SectionHeading
        title="Diagnostics"
        description="Redacted technical details for troubleshooting. Health records and credentials never appear here."
      />
      <InlineError error={error || failure} onRetry={error ? reload : undefined} />
      {loading && !data && <LoadingRows rows={5} />}
      {data && (
        <div className="space-y-6">
          <div className="grid gap-6 lg:grid-cols-2">
            <Panel
              title="Self-check"
              description="Checks the protected developer folders, keys and runtime."
              actions={
                <Button
                  size="sm"
                  icon="refresh"
                  loading={checking}
                  onClick={() => void selfCheck()}
                >
                  Run self-check
                </Button>
              }
            >
              {checks ? (
                <dl className="-my-3 divide-y divide-border">
                  {Object.entries(checks).map(([key, value]) => (
                    <Fact
                      key={key}
                      label={humanize(key)}
                      value=""
                      tone={value === 'verified' || value === 'ok' ? 'success' : 'warning'}
                      state={humanize(value)}
                    />
                  ))}
                </dl>
              ) : (
                <p className="text-sm text-text-secondary">
                  Run the self-check to see the results.
                </p>
              )}
            </Panel>
            <Panel
              title="Diagnostic download"
              description="A reviewed ZIP for sending to support. It contains:"
            >
              <ul className="space-y-1 text-sm">
                {data.contents.map((file) => (
                  <li key={file} className="flex items-center gap-2">
                    <Icon name="fileText" size={16} className="text-text-secondary" />
                    <code>{file}</code>
                  </li>
                ))}
              </ul>
              {!mockConsole && (
                <a
                  className="mt-4 inline-flex min-h-10 items-center gap-2 rounded-md border border-border px-4 text-sm font-semibold text-text-primary hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green-dark"
                  href="/cliniq-dev/diagnostics/bundle"
                >
                  <Icon name="arrowDown" size={16} />
                  Download ZIP
                </a>
              )}
            </Panel>
          </div>

          <Panel
            title="Database schema"
            description="Columns, indexes and the row count of one table."
          >
            <div className="max-w-sm">
              <Select
                label="Table"
                value={table}
                placeholder="Choose a table"
                options={data.tables.map((name) => ({ value: name, label: name }))}
                onChange={(value) => void inspect(value)}
              />
            </div>
            {details && (
              <div className="mt-5 space-y-5">
                <p className="text-sm text-text-secondary">
                  {details.rowCount.toLocaleString()} {details.rowCount === 1 ? 'row' : 'rows'}
                </p>
                <DataTable
                  caption={`Columns of ${table}`}
                  columns={[
                    {
                      key: 'name',
                      header: 'Column',
                      cell: (column) => <code>{column.name}</code>,
                      rowHeader: true,
                      sort: columnTable.sortColumn('name', 'Column'),
                    },
                    {
                      key: 'type',
                      header: 'Type',
                      cell: (column) => column.type,
                      sort: columnTable.sortColumn('type', 'Type'),
                    },
                    {
                      key: 'nullable',
                      header: 'Empty allowed',
                      cell: (column) => (column.nullable ? 'Yes' : 'No'),
                    },
                  ]}
                  rows={columnTable.pageRows}
                  rowKey={(column) => column.name}
                />
                <Pagination {...columnTable.pagination} itemLabel="columns" />
                {details.indexes.length > 0 && (
                  <DataTable
                    caption={`Indexes of ${table}`}
                    columns={[
                      {
                        key: 'name',
                        header: 'Index',
                        cell: (index) => <code>{index.name}</code>,
                        rowHeader: true,
                      },
                      {
                        key: 'columns',
                        header: 'Columns',
                        cell: (index) => index.columns.join(', '),
                      },
                      {
                        key: 'unique',
                        header: 'Unique',
                        cell: (index) => (index.unique ? 'Yes' : 'No'),
                      },
                    ]}
                    rows={details.indexes}
                    rowKey={(index) => index.name}
                  />
                )}
                {details.rows && details.rows.length > 0 && (
                  <DataTable
                    caption={`Sample rows of ${table}`}
                    columns={sampleKeys.map((key) => ({
                      key,
                      header: key,
                      cell: (row: Record<string, unknown>) => cellText(row[key]),
                    }))}
                    rows={details.rows}
                    rowKey={(row) => JSON.stringify(row)}
                  />
                )}
              </div>
            )}
          </Panel>

          <Panel title="Recent technical events">
            <div className="mb-4 flex flex-wrap items-end gap-3">
              <div className="w-full max-w-xs">
                <Input
                  label="Search"
                  icon="search"
                  value={eventSearch}
                  onChange={(event) => {
                    setEventSearch(event.target.value)
                    eventTable.resetPage()
                  }}
                />
              </div>
              <div className="w-48">
                <Select
                  label="Outcome"
                  value={eventOutcome}
                  placeholder="All outcomes"
                  clearable
                  options={[
                    { value: 'failed', label: 'Failed' },
                    { value: 'completed', label: 'Completed' },
                    { value: 'ok', label: 'OK' },
                  ]}
                  onChange={(value) => {
                    setEventOutcome(value)
                    eventTable.resetPage()
                  }}
                />
              </div>
            </div>
            {events.length ? (
              <DataTable
                caption="Recent technical events"
                hideCaption
                columns={eventColumns}
                rows={eventTable.pageRows}
                rowKey={(event) => `${event.time}-${event.action}-${event.outcome}`}
              />
            ) : null}
            {events.length ? (
              <div className="mt-4">
                <Pagination {...eventTable.pagination} itemLabel="events" />
              </div>
            ) : (
              <EmptyState
                icon="inbox"
                title={
                  data.recentTechnicalEvents.length ? 'No events match' : 'No technical events yet'
                }
              />
            )}
          </Panel>

          <div className="grid gap-6 lg:grid-cols-2">
            <Panel title="Versions and configuration" description="Secrets are left out.">
              <dl className="-my-3 divide-y divide-border">
                {Object.entries(data.versionsAndConfig).map(([key, value]) => (
                  <Fact
                    key={key}
                    label={humanize(key)}
                    value={typeof value === 'boolean' ? (value ? 'Yes' : 'No') : value}
                  />
                ))}
              </dl>
            </Panel>
            <Panel
              title="Test toasts"
              description="Shows a button in the clinic app that displays a sample notification, for checking how notifications look on this PC."
            >
              <div className="flex flex-wrap items-center gap-3">
                <Badge tone={data.flags.testToasts ? 'success' : 'neutral'} variant="soft">
                  {data.flags.testToasts ? 'On' : 'Off'}
                </Badge>
                <Button
                  disabled={readOnly}
                  title={readOnly ? 'End View as first' : undefined}
                  onClick={() => {
                    setFlagError('')
                    setFlagOpen(true)
                  }}
                >
                  {data.flags.testToasts ? 'Turn off' : 'Turn on'}
                </Button>
                {data.flags.testToasts && (
                  <Button variant="neutral" onClick={() => notify.success('Developer toast test')}>
                    Show a test toast here
                  </Button>
                )}
              </div>
            </Panel>
          </div>
        </div>
      )}
      <ConfirmDialog
        open={flagOpen}
        title={data?.flags.testToasts ? 'Turn off test toasts' : 'Turn on test toasts'}
        phrase={flagPhrase}
        confirmLabel={data?.flags.testToasts ? 'Turn off' : 'Turn on'}
        busy={flagBusy}
        error={flagError}
        onClose={() => setFlagOpen(false)}
        onConfirm={(fields) => void changeFlag(fields)}
      />
    </>
  )
}

import { useMemo, useState } from 'react'
import {
  Badge,
  Button,
  DataTable,
  EmptyState,
  Icon,
  Input,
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
          ? {
              label: 'Clinic pages',
              value: 'Paused for maintenance',
              tone: 'warning',
              state: 'Paused',
            }
          : { label: 'Clinic pages', value: 'Open to staff', tone: 'success', state: 'Open' },
        { label: 'Application build', value: APP_VERSION },
        { label: 'Laravel', value: data.laravelVersion },
      ],
    },
    {
      title: 'Server',
      checks: [
        { label: 'PHP', value: `${data.phpVersion} · ${data.phpCliPath}` },
        data.databaseVersion
          ? { label: 'MariaDB', value: data.databaseVersion, tone: 'success', state: 'Connected' }
          : { label: 'MariaDB', value: 'Not reachable', tone: 'error', state: 'Down' },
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
        {
          label: 'Free storage',
          value: bytes(free),
          ...(lowDisk ? { tone: 'warning' as const, state: 'Low' } : {}),
        },
      ],
    },
    {
      title: 'Backups',
      checks: [
        !schedule
          ? { label: 'Scheduler', value: 'Unavailable', tone: 'warning', state: 'Unknown' }
          : schedule.schedulerRunning
            ? { label: 'Scheduler', value: '', tone: 'success', state: 'Running' }
            : { label: 'Scheduler', value: 'No recent heartbeat', tone: 'error', state: 'Stopped' },
        { label: 'Last scheduler heartbeat', value: when(schedule?.schedulerLastSeenAt) },
        {
          label: 'Next backup',
          value: when(schedule?.nextAt),
          ...(schedule?.missed ? { tone: 'warning' as const, state: 'Missed' } : {}),
        },
        data.backupKey.fingerprint
          ? {
              label: 'Public backup key',
              value: data.backupKey.fingerprint,
              tone: 'success',
              state: 'Installed',
            }
          : {
              label: 'Public backup key',
              value: humanize(data.backupKey.state),
              tone: 'warning',
              state: 'Not installed',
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
        description="The health of this clinic PC: the app, the server and the automatic backups."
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

type SetupState = Record<
  | 'phpCli'
  | 'sodium'
  | 'zip'
  | 'connected'
  | 'admin'
  | 'location'
  | 'backupKey'
  | 'backup'
  | 'scheduler',
  boolean
>

export function SetupPanel({ open }: { open: (section: Section) => void }) {
  const { data, error, loading, reload } = useRead<SetupState>('setup')
  const steps = data
    ? [
        {
          label: 'PHP, sodium, ZIP and MariaDB',
          done: data.phpCli && data.sodium && data.zip && data.connected,
          help: 'Run npm run xampp:config as administrator, then restart Apache and MySQL (INSTALL-COMMANDS.md, section B).',
        },
        {
          label: 'First Admin account',
          done: data.admin,
          action: { label: 'Create the first Admin', section: 'accounts' as const },
        },
        {
          label: 'Backup location enabled',
          done: data.location,
          action: { label: 'Add a backup location', section: 'backups' as const },
        },
        {
          label: 'Public backup key installed',
          done: data.backupKey,
          action: { label: 'Set up the backup key', section: 'commands' as const },
        },
        {
          label: 'Scheduler running',
          done: data.scheduler,
          help: 'IT runs npm run scheduler:install in an administrator terminal from the CLINIQ folder.',
        },
        {
          label: 'First encrypted backup made',
          done: data.backup,
          action: { label: 'Back up now', section: 'commands' as const },
        },
      ]
    : []
  const done = steps.filter((step) => step.done).length
  return (
    <>
      <SectionHeading
        title="Setup"
        description="What a new installation needs before the clinic uses it. Each step links to the place that finishes it."
      />
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={6} />}
      {data && (
        <Panel
          title={`${done} of ${steps.length} ready`}
          description={
            done === steps.length
              ? 'Setup is complete. Real student records can be imported after the school signs the data privacy agreement.'
              : 'Finish the remaining steps in order.'
          }
          actions={
            <Button size="sm" icon="refresh" onClick={reload} loading={loading}>
              Check again
            </Button>
          }
        >
          <div
            className="mb-4 h-2 overflow-hidden rounded-full bg-surface"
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
            {steps.map((step, index) => (
              <li key={step.label} className="flex flex-wrap items-start gap-3 py-3">
                <span
                  className={cn(
                    'flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                    step.done
                      ? 'bg-success text-white'
                      : 'border border-border text-text-secondary',
                  )}
                  aria-hidden="true"
                >
                  {step.done ? <Icon name="check" size={16} /> : index + 1}
                </span>
                <div className="min-w-0 flex-1">
                  <p className="font-medium text-text-primary">
                    {step.label}
                    <span className="sr-only">{step.done ? ', ready' : ', needs setup'}</span>
                  </p>
                  {!step.done && step.help && (
                    <p className="mt-0.5 text-sm text-text-secondary">{step.help}</p>
                  )}
                </div>
                {!step.done && step.action && (
                  <Button size="sm" variant="primary" onClick={() => open(step.action.section)}>
                    {step.action.label}
                  </Button>
                )}
              </li>
            ))}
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
          `${event.action} ${event.outcome}`
            .toLowerCase()
            .includes(eventSearch.toLowerCase().trim()),
      ),
    [data, eventOutcome, eventSearch],
  )
  const eventColumns: DataTableColumn<Diagnostics['recentTechnicalEvents'][number]>[] = [
    { key: 'time', header: 'Time', cell: (event) => when(event.time), width: '14rem' },
    { key: 'action', header: 'Action', cell: (event) => humanize(event.action) },
    {
      key: 'outcome',
      header: 'Outcome',
      width: '9rem',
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
                    },
                    { key: 'type', header: 'Type', cell: (column) => column.type },
                    {
                      key: 'nullable',
                      header: 'Empty allowed',
                      cell: (column) => (column.nullable ? 'Yes' : 'No'),
                    },
                  ]}
                  rows={details.columns}
                  rowKey={(column) => column.name}
                />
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
                  onChange={(event) => setEventSearch(event.target.value)}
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
                  onChange={setEventOutcome}
                />
              </div>
            </div>
            {events.length ? (
              <DataTable
                caption="Recent technical events"
                hideCaption
                columns={eventColumns}
                rows={events}
                rowKey={(event) => `${event.time}-${event.action}-${event.outcome}`}
              />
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

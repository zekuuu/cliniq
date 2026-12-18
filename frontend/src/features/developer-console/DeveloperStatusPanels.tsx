import { useState, type FormEvent } from 'react'
import { Button, Input, Skeleton } from '../../components'
import { notify } from '../../lib/notify'
import { APP_VERSION } from '../../config/appVersion'
import { developerRequest, mockConsole, type TechnicalStatus } from './developerApi'
import { inputClass, message, useRead } from './developerDisplay'
import { InlineError, Panel } from './DeveloperPanel'

export function TechnicalPanel() {
  const { data, error } = useRead<TechnicalStatus>('status')
  const lines = data
    ? [
        ['Maintenance', data.maintenance ? 'Clinic pages paused' : 'Clinic open'],
        ['Application build', APP_VERSION],
        ['PHP', `${data.phpVersion} · ${data.phpCliPath}`],
        ['Laravel', data.laravelVersion],
        ['MariaDB', data.databaseVersion ?? 'Unavailable'],
        [
          'Extensions',
          `Sodium ${data.sodium ? 'ready' : 'missing'} · ZIP ${data.zip ? 'ready' : 'missing'}`,
        ],
        [
          'Storage free',
          data.disk.availableBytes === null
            ? 'Unavailable'
            : `${(data.disk.availableBytes / 1024 ** 3).toFixed(1)} GB`,
        ],
        [
          'Backup scheduler',
          data.backupSchedule
            ? data.backupSchedule.schedulerRunning
              ? 'Running'
              : 'No recent heartbeat'
            : 'Unavailable',
        ],
        [
          'Next backup',
          data.backupSchedule?.nextAt
            ? new Date(data.backupSchedule.nextAt).toLocaleString()
            : 'Unavailable',
        ],
        ['Public backup key', data.backupKey.fingerprint ?? data.backupKey.state],
        [
          'Last scheduler heartbeat',
          data.backupSchedule?.schedulerLastSeenAt
            ? new Date(data.backupSchedule.schedulerLastSeenAt).toLocaleString()
            : 'Unavailable',
        ],
      ]
    : []
  return (
    <Panel title="Technical status">
      <InlineError error={error} />
      {!data && !error && <Skeleton className="h-40" />}
      <dl className="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
        {lines.map(([label, value]) => (
          <div key={label} className="space-y-1">
            <dt className="text-sm text-text-secondary">{label}</dt>
            <dd className="break-words font-medium">{value}</dd>
          </div>
        ))}
      </dl>
    </Panel>
  )
}

export function SetupPanel({
  open,
}: {
  open: (section: 'Accounts' | 'Restore' | 'Commands') => void
}) {
  const { data, error } =
    useRead<
      Record<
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
    >('setup')
  const steps = data
    ? [
        {
          label: 'PHP, sodium, ZIP, and MariaDB',
          done: data.phpCli && data.sodium && data.zip && data.connected,
        },
        { label: 'First Admin account', done: data.admin, section: 'Accounts' as const },
        { label: 'Enabled backup location', done: data.location, section: 'Restore' as const },
        { label: 'Public backup key', done: data.backupKey, section: 'Commands' as const },
        { label: 'Scheduler heartbeat', done: data.scheduler, section: 'Commands' as const },
        { label: 'First encrypted backup', done: data.backup, section: 'Commands' as const },
      ]
    : []
  return (
    <Panel title="First-install setup">
      <InlineError error={error} />
      {!data && !error && <Skeleton className="h-40" />}
      <ul className="divide-y divide-border">
        {steps.map(({ label, done, section }) => (
          <li className="flex flex-wrap items-center justify-between gap-2 py-3" key={label}>
            <span className="font-medium">
              {label}{' '}
              <span className="ml-2 text-sm font-normal text-text-secondary">
                {done ? 'Ready' : 'Needs setup'}
              </span>
            </span>
            {!done && section && <Button onClick={() => open(section)}>Open {section}</Button>}
          </li>
        ))}
      </ul>
      <p className="mt-4 text-sm text-text-secondary">
        Complete account creation, backup configuration, and Windows scheduler setup separately.
        Import real student records after the school signs the data privacy agreement.
      </p>
    </Panel>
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
  rows: unknown[] | null
}

export function DiagnosticsPanel() {
  const [refresh, setRefresh] = useState(0)
  const { data, error } = useRead<Diagnostics>('diagnostics', refresh)
  const [table, setTable] = useState('')
  const [details, setDetails] = useState<TableDetails>()
  const [checks, setChecks] = useState<Record<string, string>>()
  const [failure, setFailure] = useState('')
  const [eventSearch, setEventSearch] = useState('')
  const [eventOutcome, setEventOutcome] = useState('')

  async function inspect(name: string) {
    setTable(name)
    setDetails(undefined)
    setFailure('')
    if (!name) return
    try {
      setDetails(
        await developerRequest<TableDetails>(`diagnostics/schema/${encodeURIComponent(name)}`),
      )
    } catch (error) {
      setFailure(message(error))
    }
  }

  async function changeFlag(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const confirmation = new FormData(form).get('confirmation')
    try {
      await developerRequest('diagnostics/flags/test-toasts', 'PUT', {
        enabled: !data?.flags.testToasts,
        confirmation,
      })
      form.reset()
      setRefresh((value) => value + 1)
    } catch (error) {
      setFailure(message(error))
    }
  }

  return (
    <Panel title="Diagnostics">
      <InlineError error={error || failure} />
      {data && (
        <div className="grid gap-6">
          <details>
            <summary className="cursor-pointer font-semibold">
              Versions and redacted configuration
            </summary>
            <dl className="mt-2 grid gap-2 sm:grid-cols-2">
              {Object.entries(data.versionsAndConfig).map(([key, value]) => (
                <div key={key}>
                  <dt className="text-sm text-text-secondary">
                    {key.replace(/([a-z])([A-Z])/g, '$1 $2')}
                  </dt>
                  <dd>{String(value)}</dd>
                </div>
              ))}
            </dl>
          </details>
          <div className="space-y-2">
            <label className="grid max-w-md gap-1 font-semibold">
              Database schema
              <select
                className={inputClass}
                value={table}
                onChange={(event) => void inspect(event.target.value)}
              >
                <option value="">Select a table</option>
                {data.tables.map((name) => (
                  <option key={name}>{name}</option>
                ))}
              </select>
            </label>
            {details && (
              <div className="space-y-2 text-sm">
                <p>{details.rowCount} rows</p>
                <ul>
                  {details.columns.map((column) => (
                    <li key={column.name}>
                      <code>{column.name}</code> · {column.type}
                      {column.nullable ? ' · nullable' : ''}
                    </li>
                  ))}
                </ul>
                <ul>
                  {details.indexes.map((index) => (
                    <li key={index.name}>
                      Index <code>{index.name}</code> · {index.columns.join(', ')}
                      {index.unique ? ' · unique' : ''}
                    </li>
                  ))}
                </ul>
                {details.rows && (
                  <pre className="max-h-52 overflow-auto whitespace-pre-wrap">
                    {JSON.stringify(details.rows, null, 2)}
                  </pre>
                )}
              </div>
            )}
          </div>
          <div className="space-y-2">
            <h3 className="font-semibold">Diagnostic download contents</h3>
            <ul className="list-disc pl-5 text-sm">
              {data.contents.map((file) => (
                <li key={file}>{file}</li>
              ))}
            </ul>
            {!mockConsole && (
              <a className="font-medium underline" href="/cliniq-dev/diagnostics/bundle">
                Download reviewed ZIP
              </a>
            )}
          </div>
          <details>
            <summary className="cursor-pointer font-semibold">Recent technical events</summary>
            <div className="my-3 flex flex-wrap items-end gap-3">
              <Input
                label="Search technical events"
                value={eventSearch}
                onChange={(event) => setEventSearch(event.target.value)}
              />
              <label className="grid gap-1 text-sm">
                Outcome
                <select
                  className={inputClass}
                  value={eventOutcome}
                  onChange={(event) => setEventOutcome(event.target.value)}
                >
                  <option value="">All outcomes</option>
                  <option value="failed">Failed</option>
                  <option value="completed">Completed</option>
                  <option value="ok">OK</option>
                </select>
              </label>
            </div>
            <ul className="mt-2 space-y-1 text-sm">
              {data.recentTechnicalEvents
                .filter(
                  (event) =>
                    (!eventOutcome || event.outcome === eventOutcome) &&
                    `${event.action} ${event.outcome}`.includes(eventSearch.toLowerCase().trim()),
                )
                .map((event, index) => (
                  <li key={index}>
                    {new Date(event.time).toLocaleString()} · {event.action} · {event.outcome}
                  </li>
                ))}
            </ul>
          </details>
          <div className="space-y-2">
            <Button
              onClick={() =>
                void developerRequest<{ checks: Record<string, string> }>(
                  'diagnostics/self-check',
                ).then(
                  (result) => setChecks(result.checks),
                  (error: unknown) => setFailure(message(error)),
                )
              }
            >
              Run setup self-check
            </Button>
            {checks && (
              <ul className="text-sm">
                {Object.entries(checks).map(([key, value]) => (
                  <li key={key}>
                    {key} · {value}
                  </li>
                ))}
              </ul>
            )}
          </div>
          <form className="grid max-w-xl gap-3" onSubmit={changeFlag}>
            <h3 className="font-semibold">Test toasts</h3>
            <Input
              label={`Type ${data.flags.testToasts ? 'DISABLE' : 'ENABLE'} FLAG TEST TOASTS`}
              name="confirmation"
              required
            />
            <div className="flex flex-wrap gap-2">
              <Button type="submit">
                {data.flags.testToasts ? 'Disable' : 'Enable'} Test toasts
              </Button>
              {data.flags.testToasts && (
                <Button onClick={() => notify.success('Developer toast test')}>Test toast</Button>
              )}
            </div>
          </form>
        </div>
      )}
    </Panel>
  )
}

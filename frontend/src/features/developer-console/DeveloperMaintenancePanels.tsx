import { useState, type FormEvent } from 'react'
import {
  Badge,
  Button,
  EmptyState,
  Icon,
  Input,
  Select,
  type BadgeTone,
  type IconName,
} from '../../components'
import { notify } from '../../lib/notify'
import { cn } from '../../lib/cn'
import { developerRequest, type BackupArchive } from './developerApi'
import { bytes, humanize, message, useRead } from './developerDisplay'
import {
  ConfirmDialog,
  InlineError,
  JobStatus,
  LoadingRows,
  Note,
  Panel,
  RecentJobs,
  SectionHeading,
  type JobSummary,
} from './DeveloperPanel'
import { isFinished, useJob } from './developerJobs'
import { NewFileField, PathField, PathPicker } from './DeveloperPathPicker'
import type { SetupState } from './developerSetup'

const commandInfo: Record<string, { label: string; description: string; icon: IconName }> = {
  'backup-now': {
    label: 'Back up now',
    description: 'Makes an encrypted backup to every enabled location.',
    icon: 'archive',
  },
  'sync-holidays': {
    label: 'Sync holidays',
    description: 'Downloads the Philippine holidays for this year and next.',
    icon: 'calendar',
  },
  'close-missed-follow-ups': {
    label: 'Close missed follow-ups',
    description: 'Marks overdue follow-ups as Missed, as the nightly job does.',
    icon: 'calendarClock',
  },
  'clear-compiled-caches': {
    label: 'Clear compiled caches',
    description: 'Clears cached configuration, routes and views, for example after editing .env.',
    icon: 'refresh',
  },
  'apply-migrations': {
    label: 'Apply database updates',
    description:
      'Brings the database up to date after a CLINIQ update. Needs the migration account.',
    icon: 'table',
  },
  'setup-backup-key': {
    label: 'Set up backup key',
    description: 'Creates the offline backup key on a USB drive and installs its public half here.',
    icon: 'lock',
  },
  'rotate-backup-key': {
    label: 'Rotate backup key',
    description: 'Replaces the backup key. Keep the old key: older backups still need it.',
    icon: 'repeat',
  },
  'install-scheduler': {
    label: 'Install the Windows scheduler',
    description:
      'Creates the Windows task that runs automatic backups and daily jobs every minute. Running it again repairs it.',
    icon: 'clock',
  },
  'check-backup-readiness': {
    label: 'Check backup readiness',
    description: 'Checks disk protection and the Windows scheduler task.',
    icon: 'checkCircle',
  },
}

const order = [
  'backup-now',
  'check-backup-readiness',
  'install-scheduler',
  'apply-migrations',
  'setup-backup-key',
  'rotate-backup-key',
  'sync-holidays',
  'close-missed-follow-ups',
  'clear-compiled-caches',
]

function commandOrder(keys: string[]) {
  const rank = (key: string) => (order.includes(key) ? order.indexOf(key) : order.length)
  return [...keys].sort((a, b) => rank(a) - rank(b))
}

/** A status label and, when the command cannot run yet, the plain reason why. */
function commandState(
  key: string,
  pending: number,
  setup?: SetupState,
): { badge?: { label: string; tone: BadgeTone }; blocked?: string } {
  switch (key) {
    case 'apply-migrations':
      return pending
        ? { badge: { label: `${pending} waiting`, tone: 'warning' } }
        : { badge: { label: 'Up to date', tone: 'success' }, blocked: 'Nothing to apply.' }
    case 'setup-backup-key':
      return setup?.backupKey
        ? {
            badge: { label: 'Installed', tone: 'success' },
            blocked: 'A key is already installed. Use Rotate backup key to replace it.',
          }
        : { badge: { label: 'Not installed', tone: 'warning' } }
    case 'rotate-backup-key':
      return setup && !setup.backupKey ? { blocked: 'Set up a backup key first.' } : {}
    case 'install-scheduler':
      return setup?.scheduler
        ? { badge: { label: 'Running', tone: 'success' } }
        : { badge: { label: 'Not running', tone: 'warning' } }
    case 'backup-now':
      if (setup && !setup.location) return { blocked: 'Add a backup location first.' }
      if (setup && !setup.backupKey) return { blocked: 'Set up the backup key first.' }
      return {}
    default:
      return {}
  }
}

function useJobs(refresh: number) {
  return useRead<{ jobs: JobSummary[] }>('restore/jobs', refresh).data?.jobs ?? []
}

export function CommandsPanel({ readOnly }: { readOnly: boolean }) {
  const [refresh, setRefresh] = useState(0)
  const { data, error, loading, reload } = useRead<{
    commands: Record<string, string>
    pendingMigrations: string[]
  }>('commands', refresh)
  const [operation, setOperation] = useState('')
  const [job, setJob] = useState('')
  const [jobTitle, setJobTitle] = useState('')
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { status, error: jobError } = useJob(job, () => setRefresh((value) => value + 1))
  const jobs = useJobs(refresh)
  const setup = useRead<SetupState>('setup', refresh).data
  const running = Boolean(job) && !isFinished(status)

  async function run(fields: Record<string, string>) {
    setBusy(true)
    setFailure('')
    try {
      const reply = await developerRequest<{ job: string }>(`commands/${operation}`, 'POST', {
        ...fields,
        ...(operation === 'apply-migrations'
          ? { approvedMigrations: data?.pendingMigrations }
          : {}),
      })
      setJobTitle(commandInfo[operation]?.label ?? humanize(operation))
      setJob(reply.job)
      setOperation('')
    } catch (problem) {
      setFailure(message(problem))
    } finally {
      setBusy(false)
    }
  }

  const info = commandInfo[operation]
  return (
    <>
      <SectionHeading
        title="Commands"
        description="Jobs that run in the background on this PC, one at a time. Each one asks you to type a confirmation first."
      />
      <InlineError error={error} onRetry={reload} />
      {job && (
        <div className="mb-6">
          <JobStatus
            title={jobTitle || 'Earlier job'}
            status={status}
            error={jobError}
            onDismiss={() => setJob('')}
          />
        </div>
      )}
      {loading && !data && <LoadingRows rows={4} />}
      {data && (
        <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {commandOrder(Object.keys(data.commands)).map((key) => {
            const command = commandInfo[key] ?? {
              label: humanize(key),
              description: '',
              icon: 'refresh',
            }
            const { badge, blocked } = commandState(key, data.pendingMigrations.length, setup)
            const reason = readOnly
              ? 'End View as first.'
              : running
                ? 'Wait for the running job to finish.'
                : blocked
            return (
              <li
                key={key}
                className="flex flex-col rounded-lg border border-border bg-background p-4 shadow-sm"
              >
                <div className="flex items-start gap-3">
                  <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-brand-green-fill text-brand-green-dark">
                    <Icon name={command.icon} size={18} />
                  </span>
                  <div className="min-w-0 flex-1">
                    <h2 className="flex flex-wrap items-center gap-2 font-semibold text-text-primary">
                      {command.label}
                      {badge && (
                        <Badge tone={badge.tone} variant="soft">
                          {badge.label}
                        </Badge>
                      )}
                    </h2>
                    <p className="mt-0.5 text-sm text-text-secondary">{command.description}</p>
                  </div>
                </div>
                <div className="mt-4 flex flex-1 items-end justify-between gap-3">
                  <p className="text-xs text-text-secondary">{reason}</p>
                  <Button
                    size="sm"
                    className="shrink-0"
                    disabled={Boolean(reason)}
                    onClick={() => {
                      setFailure('')
                      setOperation(key)
                    }}
                  >
                    Run
                  </Button>
                </div>
              </li>
            )
          })}
        </ul>
      )}
      <RecentJobs
        jobs={jobs}
        current={job}
        onOpen={(id) => {
          setJobTitle('')
          setJob(id)
        }}
      />

      <ConfirmDialog
        open={Boolean(operation)}
        title={info?.label ?? ''}
        phrase={(operation && data?.commands[operation]) || ''}
        confirmLabel="Run"
        busy={busy}
        error={failure}
        description={info?.description}
        onClose={() => setOperation('')}
        onConfirm={(fields) => void run(fields)}
      >
        {operation === 'apply-migrations' && data && (
          <>
            <div>
              <p className="text-sm font-medium text-text-primary">These migrations will run:</p>
              <ul className="mt-1 max-h-40 overflow-y-auto rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs">
                {data.pendingMigrations.map((name) => (
                  <li key={name}>{name}</li>
                ))}
              </ul>
            </div>
            <Input
              data-autofocus
              label="Migration account username"
              name="username"
              required
              autoComplete="off"
            />
            <Input
              label="Migration account password"
              name="password"
              type="password"
              required
              autoComplete="off"
              hint="Used for this run only and never saved."
            />
          </>
        )}
        {operation === 'install-scheduler' && (
          <>
            <Input
              data-autofocus
              label="Windows account (optional)"
              name="account"
              autoComplete="off"
              spellCheck={false}
              placeholder="PC-NAME\\clinician"
              hint="Leave empty to use the person signed in at this PC. The task runs as this account, with no stored password."
            />
            <Note tone="warning">
              This works only when Apache runs as a Windows service (Svc ticked in the XAMPP Control
              Panel). Otherwise the job fails, and IT runs <code>npm run scheduler:install</code> in
              an administrator terminal instead.
            </Note>
          </>
        )}
        {(operation === 'setup-backup-key' || operation === 'rotate-backup-key') && (
          <NewFileField
            name="keyPath"
            label="Folder on the offline USB for the new private key"
            defaultName="backup-private.key"
          />
        )}
      </ConfirmDialog>
    </>
  )
}

interface Location {
  id: string
  label: string
  path: string
  enabled: boolean
  status: string
}

export function BackupLocationsPanel({ readOnly }: { readOnly: boolean }) {
  const [refresh, setRefresh] = useState(0)
  const [selected, setSelected] = useState<Location>()
  const [adding, setAdding] = useState(false)
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { data, error, loading, reload } = useRead<{ locations: Location[] }>(
    'restore/locations',
    refresh,
  )

  async function save(fields: Record<string, string>) {
    setBusy(true)
    setFailure('')
    try {
      await (selected
        ? developerRequest(`restore/locations/${selected.id}`, 'PUT', {
            ...fields,
            enabled: !selected.enabled,
          })
        : developerRequest('restore/locations', 'POST', fields))
      notify.success(
        selected ? (selected.enabled ? 'Location disabled' : 'Location enabled') : 'Location added',
      )
      setSelected(undefined)
      setAdding(false)
      setRefresh((value) => value + 1)
    } catch (problem) {
      setFailure(message(problem))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel
      title="Backup locations"
      description="Where encrypted backups are written. At least one should be a drive that leaves the room."
      actions={
        <Button
          size="sm"
          icon="plus"
          disabled={readOnly}
          title={readOnly ? 'End View as first' : undefined}
          onClick={() => {
            setFailure('')
            setSelected(undefined)
            setAdding(true)
          }}
        >
          Add location
        </Button>
      }
    >
      <InlineError error={error} onRetry={reload} />
      {loading && !data && <LoadingRows rows={2} />}
      {data &&
        (data.locations.length ? (
          <ul className="divide-y divide-border">
            {data.locations.map((location) => (
              <li
                key={location.id}
                className="flex flex-wrap items-center justify-between gap-3 py-3"
              >
                <div className="min-w-0">
                  <p className="flex flex-wrap items-center gap-2 font-medium text-text-primary">
                    {location.label}
                    <Badge
                      tone={
                        !location.enabled
                          ? 'neutral'
                          : location.status === 'ok'
                            ? 'success'
                            : 'warning'
                      }
                      variant="soft"
                    >
                      {!location.enabled
                        ? 'Disabled'
                        : location.status === 'ok'
                          ? 'Ready'
                          : humanize(location.status)}
                    </Badge>
                  </p>
                  <p className="font-mono text-xs break-all text-text-secondary">{location.path}</p>
                </div>
                <Button
                  size="sm"
                  variant="neutral"
                  disabled={readOnly}
                  onClick={() => {
                    setFailure('')
                    setAdding(false)
                    setSelected(location)
                  }}
                >
                  {location.enabled ? 'Disable' : 'Enable'}
                </Button>
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState icon="folder" title="No backup locations yet" />
        ))}
      <ConfirmDialog
        open={adding || Boolean(selected)}
        title={
          selected
            ? `${selected.enabled ? 'Disable' : 'Enable'} ${selected.label}`
            : 'Add a backup location'
        }
        phrase={
          selected
            ? `${selected.enabled ? 'DISABLE' : 'ENABLE'} BACKUP LOCATION ${selected.id}`
            : 'ADD BACKUP LOCATION'
        }
        confirmLabel={selected ? (selected.enabled ? 'Disable' : 'Enable') : 'Add location'}
        destructive={selected?.enabled}
        busy={busy}
        error={failure}
        onClose={() => {
          setAdding(false)
          setSelected(undefined)
        }}
        onConfirm={(fields) => void save(fields)}
      >
        {adding && !selected && (
          <>
            <Input
              data-autofocus
              label="Name"
              name="label"
              required
              maxLength={80}
              placeholder="Backup USB drive"
            />
            <PathField
              label="Folder"
              kind="folder"
              name="path"
              required
              hint="A drive on this PC or plugged into it. Network shares are not supported."
            />
          </>
        )}
      </ConfirmDialog>
    </Panel>
  )
}

type Mode = 'drill' | 'key-check' | 'restore' | 'replace'

const modes: { value: Mode; label: string; description: string; verb: string }[] = [
  {
    value: 'drill',
    label: 'Restore drill',
    description: 'Restores into a temporary database, checks it, then removes it. Nothing changes.',
    verb: 'DRILL',
  },
  {
    value: 'key-check',
    label: 'Check backup key',
    description: 'Confirms the offline key opens this backup. No database is touched.',
    verb: 'CHECK KEY',
  },
  {
    value: 'restore',
    label: 'Restore to a new database',
    description: 'Restores beside the live database, for inspection. The clinic keeps running.',
    verb: 'RESTORE',
  },
  {
    value: 'replace',
    label: 'Replace the live database',
    description:
      'Pauses the clinic, takes a fresh safety backup, swaps in this backup and signs everyone out.',
    verb: 'REPLACE',
  },
]

export function RestorePanel({ readOnly }: { readOnly: boolean }) {
  const archives = useRead<{ data: BackupArchive[]; historyAvailable: boolean }>('restore/archives')
  const [backup, setBackup] = useState('')
  const [source, setSource] = useState<'history' | 'path'>('history')
  const [archivePath, setArchivePath] = useState('')
  const [keyPath, setKeyPath] = useState('')
  const [mode, setMode] = useState<Mode>('drill')
  const [job, setJob] = useState('')
  const [refresh, setRefresh] = useState(0)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [approved, setApproved] = useState<string[]>([])
  const [pendingFields, setPendingFields] = useState<Record<string, string>>()
  const { status, error: jobError } = useJob(job, () => setRefresh((value) => value + 1))
  const jobs = useJobs(refresh)
  const previous = useRead<{ live: string; previous: string[]; available: boolean }>(
    'restore/previous',
    refresh,
  )
  const archive = archives.data?.data.find((item) => String(item.id) === backup)
  const historyUnavailable = archives.data?.historyAvailable === false || Boolean(archives.error)
  const usePath = source === 'path' || historyUnavailable
  const archiveName = usePath ? archivePath.split(/[\\/]/).at(-1) : archive?.name
  const archiveTarget = archiveName?.endsWith('.zip.enc') ? archiveName.slice(0, -8) : undefined
  const migrations =
    status?.progress?.filter((line) => /^\d{4}_\d\d_\d\d_[a-z0-9_]+$/.test(line)) ?? []
  const running = job !== '' && !isFinished(status)
  const current = modes.find((item) => item.value === mode) ?? modes[0]
  const phrase =
    mode === 'replace'
      ? `REPLACE ${previous.data?.live ?? ''} WITH ${archiveTarget ?? ''}`
      : `${current.verb} ${archiveTarget ?? ''}`

  function review(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setError('')
    if (!archiveTarget) {
      setError('Choose a CLINIQ backup that ends in .zip.enc.')
      return
    }
    if (!keyPath) {
      setError('Choose the offline backup key file.')
      return
    }
    const fields: Record<string, string> = {}
    new FormData(event.currentTarget).forEach((value, key) => {
      if (typeof value === 'string') fields[key] = value
    })
    setPendingFields(fields)
  }

  async function start(confirmed: Record<string, string>) {
    setBusy(true)
    setError('')
    try {
      const result = await developerRequest<{ job: string }>('restore/jobs', 'POST', {
        ...pendingFields,
        ...confirmed,
        ...(usePath ? { archivePath } : { backupId: Number(backup) }),
        mode,
        approvedMigrations: approved,
      })
      setJob(result.job)
      setApproved([])
      setPendingFields(undefined)
    } catch (failure) {
      setError(message(failure))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel
      title="Restore from a backup"
      description="Every option needs the offline backup key. Start with a drill if you are unsure."
    >
      {job && (
        <div className="mb-5">
          <JobStatus
            title="Restore job"
            status={status}
            error={jobError}
            onDismiss={() => setJob('')}
          />
        </div>
      )}
      <form onSubmit={review} className="grid max-w-3xl gap-5">
        {historyUnavailable && (
          <Note tone="warning">
            Backup history is unavailable. Enter the path of an encrypted backup on this PC or a
            connected drive.
          </Note>
        )}
        <div className="grid gap-4 sm:grid-cols-2">
          <Select
            label="Backup source"
            value={usePath ? 'path' : 'history'}
            disabled={running || readOnly || historyUnavailable}
            options={[
              { value: 'history', label: 'Backup history' },
              { value: 'path', label: 'A file path' },
            ]}
            onChange={(value) => {
              setSource(value === 'path' ? 'path' : 'history')
              setApproved([])
            }}
          />
          {usePath ? (
            <PathPicker
              label="Encrypted backup file"
              kind="archive"
              value={archivePath}
              onChange={(path) => {
                setArchivePath(path)
                setApproved([])
              }}
              required
              disabled={running || readOnly}
            />
          ) : (
            <Select
              label="Backup"
              value={backup}
              placeholder="Choose a backup"
              required
              disabled={running || readOnly}
              options={(archives.data?.data ?? []).map((item) => ({
                value: String(item.id),
                label: `${item.name} · ${bytes(item.sizeBytes)}`,
              }))}
              onChange={(value) => {
                setBackup(value)
                setApproved([])
              }}
            />
          )}
        </div>
        {!usePath && archive?.fingerprint && (
          <p className="-mt-2 text-xs break-all text-text-secondary">
            Made with the backup key <code>{archive.fingerprint}</code>
          </p>
        )}
        <PathPicker
          label="Offline backup key file"
          kind="key"
          name="keyPath"
          value={keyPath}
          onChange={setKeyPath}
          required
          disabled={running || readOnly}
        />
        <fieldset disabled={running || readOnly}>
          <legend className="mb-2 text-sm font-medium text-text-primary">What to do</legend>
          <div className="grid gap-2 sm:grid-cols-2">
            {modes.map((item) => (
              <label
                key={item.value}
                className={cn(
                  'flex cursor-pointer gap-3 rounded-lg border p-3 has-focus-visible:outline-2 has-focus-visible:outline-brand-green-dark',
                  mode === item.value
                    ? item.value === 'replace'
                      ? 'border-error bg-error-fill'
                      : 'border-brand-green-dark bg-brand-green-fill'
                    : 'border-border hover:bg-surface',
                )}
              >
                <input
                  type="radio"
                  name="mode-choice"
                  className="peer sr-only"
                  checked={mode === item.value}
                  onChange={() => {
                    setMode(item.value)
                    setApproved([])
                  }}
                />
                <span
                  aria-hidden="true"
                  className={cn(
                    'mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full border-2',
                    mode === item.value
                      ? item.value === 'replace'
                        ? 'border-error'
                        : 'border-brand-green-dark'
                      : 'border-text-muted',
                  )}
                >
                  {mode === item.value && (
                    <span
                      className={cn(
                        'size-2 rounded-full',
                        item.value === 'replace' ? 'bg-error' : 'bg-brand-green-dark',
                      )}
                    />
                  )}
                </span>
                <span>
                  <span className="block text-sm font-semibold text-text-primary">
                    {item.label}
                  </span>
                  <span className="mt-0.5 block text-xs text-text-secondary">
                    {item.description}
                  </span>
                </span>
              </label>
            ))}
          </div>
        </fieldset>
        {mode !== 'key-check' && (
          <div className="grid gap-4 sm:grid-cols-2">
            <Input
              label="MariaDB administrator username"
              name="username"
              required
              autoComplete="off"
              disabled={running || readOnly}
            />
            {mode === 'restore' && (
              <Input
                label="New database name (optional)"
                name="databaseName"
                pattern="[a-zA-Z0-9_]+"
                disabled={running || readOnly}
              />
            )}
          </div>
        )}
        {isFinished(status) && status?.state === 'failed' && migrations.length > 0 && (
          <label className="flex items-start gap-2 text-sm text-text-primary">
            <input
              type="checkbox"
              className="mt-0.5 accent-brand-green-dark"
              checked={approved.length > 0}
              onChange={(event) => setApproved(event.target.checked ? migrations : [])}
            />
            Apply the {migrations.length} listed{' '}
            {migrations.length === 1 ? 'migration' : 'migrations'} on the next attempt
          </label>
        )}
        <InlineError error={error && !pendingFields ? error : ''} />
        <div>
          <Button
            type="submit"
            variant={mode === 'replace' ? 'destructive' : 'primary'}
            disabled={running || readOnly}
            title={readOnly ? 'End View as first' : undefined}
          >
            Review and confirm
          </Button>
        </div>
      </form>
      <RecentJobs jobs={jobs} current={job} onOpen={setJob} />
      {previous.data && (
        <details className="mt-4">
          <summary className="cursor-pointer text-sm font-medium text-text-secondary hover:text-text-primary">
            Databases kept from earlier replacements
          </summary>
          <div className="mt-2 space-y-2 text-sm text-text-primary">
            {previous.data.available === false ? (
              <p>Unavailable until MariaDB is reachable.</p>
            ) : previous.data.previous.length ? (
              <ul className="list-disc pl-5 font-mono text-xs">
                {previous.data.previous.map((name) => (
                  <li key={name}>{name}</li>
                ))}
              </ul>
            ) : (
              <p>None.</p>
            )}
            <p className="text-text-secondary">
              If a live replacement fails, leave maintenance mode on. The restore operator can
              inspect the kept database and follow the rollback steps in the recovery procedure.
            </p>
          </div>
        </details>
      )}
      <ConfirmDialog
        open={Boolean(pendingFields)}
        title={current.label}
        phrase={phrase}
        confirmLabel={mode === 'replace' ? 'Replace live database' : 'Start'}
        destructive={mode === 'replace'}
        busy={busy}
        error={error}
        description={
          <>
            <p>{current.description}</p>
            {mode !== 'key-check' && (
              <p className="mt-2">The password is used for this job only and never saved.</p>
            )}
          </>
        }
        onClose={() => setPendingFields(undefined)}
        onConfirm={(fields) => void start(fields)}
      >
        {mode !== 'key-check' && (
          <Input
            data-autofocus
            label="MariaDB administrator password"
            name="password"
            type="password"
            required
            autoComplete="off"
          />
        )}
      </ConfirmDialog>
    </Panel>
  )
}

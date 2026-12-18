import { useEffect, useState, type FormEvent } from 'react'
import { Button, Input } from '../../components'
import { developerRequest, type BackupArchive, type RestoreJob } from './developerApi'
import { inputClass, message, useRead } from './developerDisplay'
import { InlineError, Panel } from './DeveloperPanel'

const commandLabels: Record<string, string> = {
  'backup-now': 'Back up now',
  'sync-holidays': 'Sync holidays',
  'close-missed-follow-ups': 'Close missed follow-ups',
  'clear-compiled-caches': 'Clear compiled caches',
  'apply-migrations': 'Apply pending migrations',
  'setup-backup-key': 'Set up backup key',
  'rotate-backup-key': 'Rotate backup key',
  'check-backup-readiness': 'Check disk protection and scheduler',
}

function RecentJobs({ job, select }: { job: string; select: (job: string) => void }) {
  const { data } = useRead<{ jobs: { job: string; updatedAt: number; state: string }[] }>(
    'restore/jobs',
  )
  if (!data?.jobs.length) return null
  return (
    <label className="mb-4 grid max-w-xl gap-1">
      Recent maintenance and restore operations
      <select className={inputClass} value={job} onChange={(event) => select(event.target.value)}>
        <option value="">Select an operation</option>
        {data.jobs.map((item) => (
          <option key={item.job} value={item.job}>
            {new Date(item.updatedAt * 1000).toLocaleString()} · {item.state} ·{' '}
            {item.job.slice(0, 8)}
          </option>
        ))}
      </select>
    </label>
  )
}

export function CommandsPanel() {
  const [refresh, setRefresh] = useState(0)
  const { data, error } = useRead<{
    commands: Record<string, string>
    pendingMigrations: string[]
  }>('commands', refresh)
  const [operation, setOperation] = useState('backup-now')
  const [job, setJob] = useState('')
  const [status, setStatus] = useState<RestoreJob>()
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const active = Boolean(job) && status?.state !== 'failed' && status?.state !== 'succeeded'

  useEffect(() => {
    if (!job) return
    let timer: ReturnType<typeof setTimeout> | undefined
    let current = true
    async function poll() {
      try {
        const next = await developerRequest<RestoreJob>(`restore/jobs/${job}`)
        if (!current) return
        setStatus(next)
        if (next.state === 'succeeded' || next.state === 'failed') setRefresh((value) => value + 1)
        else timer = setTimeout(poll, 1500)
      } catch (error) {
        if (current) setFailure(message(error))
      }
    }
    void poll()
    return () => {
      current = false
      clearTimeout(timer)
    }
  }, [job])

  async function run(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const values = Object.fromEntries(new FormData(form))
    setBusy(true)
    setFailure('')
    try {
      const reply = await developerRequest<{ job: string }>(`commands/${operation}`, 'POST', {
        ...values,
        ...(operation === 'apply-migrations'
          ? { approvedMigrations: data?.pendingMigrations }
          : {}),
      })
      setStatus(undefined)
      setJob(reply.job)
      form.reset()
    } catch (error) {
      setFailure(message(error))
    } finally {
      const password = form.elements.namedItem('password')
      if (password instanceof HTMLInputElement) password.value = ''
      setBusy(false)
    }
  }

  return (
    <Panel title="Maintenance commands">
      <InlineError error={error || failure} />
      <RecentJobs
        job={job}
        select={(id) => {
          setStatus(undefined)
          setJob(id)
        }}
      />
      {data && (
        <form className="grid max-w-xl gap-4" onSubmit={run}>
          <label className="grid gap-1">
            Command
            <select
              className={inputClass}
              value={operation}
              onChange={(event) => setOperation(event.target.value)}
              disabled={active}
            >
              {Object.keys(data.commands).map((key) => (
                <option value={key} key={key}>
                  {commandLabels[key] ?? key}
                </option>
              ))}
            </select>
          </label>
          {operation === 'apply-migrations' && (
            <>
              <div className="text-sm text-text-secondary">
                {data.pendingMigrations.length === 0 ? (
                  'No pending migrations.'
                ) : (
                  <ul className="list-disc space-y-1 pl-5">
                    {data.pendingMigrations.map((name) => (
                      <li key={name}>{name}</li>
                    ))}
                  </ul>
                )}
              </div>
              <Input
                label="Migration account username"
                name="username"
                required
                autoComplete="off"
                disabled={active}
              />
              <Input
                label="Migration account password"
                name="password"
                type="password"
                required
                autoComplete="off"
                disabled={active}
              />
            </>
          )}
          {['setup-backup-key', 'rotate-backup-key'].includes(operation) && (
            <Input
              label="New private key path on the offline USB"
              name="keyPath"
              required
              disabled={active}
            />
          )}
          <Input
            label={`Type ${data.commands[operation]}`}
            key={operation}
            name="confirmation"
            required
            disabled={active}
          />
          <Button type="submit" variant="primary" loading={busy} disabled={active}>
            Run command
          </Button>
        </form>
      )}
      {job && (
        <div className="mt-4" aria-live="polite">
          <p className="font-medium">
            {status?.state ?? 'Starting'}
            {typeof status?.exitCode === 'number' ? ` · Exit code ${status.exitCode}` : ''}
          </p>
          {typeof status?.durationSeconds === 'number' && (
            <p className="text-sm text-text-secondary">Duration {status.durationSeconds}s</p>
          )}
          {status?.progress?.length ? (
            <ul className="text-sm text-text-secondary">
              {status.progress.map((line) => (
                <li key={line}>{line}</li>
              ))}
            </ul>
          ) : null}
        </div>
      )}
      <p className="mt-4 text-sm text-text-secondary">
        If the scheduler is missing, IT runs <code>npm run scheduler:install</code> from the clinic
        PC’s elevated terminal.
      </p>
    </Panel>
  )
}

export function RestorePanel({ job, setJob }: { job: string; setJob: (id: string) => void }) {
  const archives = useRead<{ data: BackupArchive[]; historyAvailable: boolean }>('restore/archives')
  const [backup, setBackup] = useState('')
  const [source, setSource] = useState<'history' | 'path'>('history')
  const [archivePath, setArchivePath] = useState('')
  const [mode, setMode] = useState('drill')
  const [status, setStatus] = useState<RestoreJob>()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [approved, setApproved] = useState<string[]>([])
  const previous = useRead<{ live: string; previous: string[]; available: boolean }>(
    'restore/previous',
    status?.state === 'succeeded' ? 1 : 0,
  )
  const archive = archives.data?.data.find((item) => String(item.id) === backup)
  const historyUnavailable = archives.data?.historyAvailable === false || Boolean(archives.error)
  const usePath = source === 'path' || historyUnavailable
  const archiveName = usePath ? archivePath.split(/[\\/]/).at(-1) : archive?.name
  const archiveTarget = archiveName?.endsWith('.zip.enc') ? archiveName.slice(0, -8) : undefined
  const pending =
    status?.progress?.filter((line) => /^\d{4}_\d\d_\d\d_[a-z0-9_]+$/.test(line)) ?? []
  const active = job !== '' && status?.state !== 'failed' && status?.state !== 'succeeded'
  const verb = mode === 'key-check' ? 'CHECK KEY' : mode === 'drill' ? 'DRILL' : 'RESTORE'

  useEffect(() => {
    if (!job) return
    let current = true
    let timer: ReturnType<typeof setTimeout> | undefined
    async function poll() {
      try {
        const next = await developerRequest<RestoreJob>(`restore/jobs/${job}`)
        if (!current) return
        setStatus(next)
        if (next.state !== 'succeeded' && next.state !== 'failed') timer = setTimeout(poll, 1500)
      } catch (failure) {
        if (current) setError(message(failure))
      }
    }
    void poll()
    return () => {
      current = false
      clearTimeout(timer)
    }
  }, [job])

  async function start(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const values = new FormData(form)
    setBusy(true)
    setError('')
    try {
      const result = await developerRequest<{ job: string }>('restore/jobs', 'POST', {
        ...Object.fromEntries(values),
        ...(usePath ? { archivePath } : { backupId: Number(backup) }),
        mode,
        approvedMigrations: approved,
      })
      setStatus(undefined)
      setJob(result.job)
      setApproved([])
    } catch (failure) {
      setError(message(failure))
    } finally {
      const password = form.elements.namedItem('password')
      if (password instanceof HTMLInputElement) password.value = ''
      setBusy(false)
    }
  }

  return (
    <Panel title="Backup and restore">
      <InlineError error={error} />
      <RecentJobs
        job={job}
        select={(id) => {
          setStatus(undefined)
          setJob(id)
        }}
      />
      <form onSubmit={start} className="grid max-w-2xl gap-4">
        {historyUnavailable && (
          <p className="text-sm text-text-secondary" role="status">
            Backup history is unavailable. Enter the path of an encrypted backup on this PC or a
            connected drive.
          </p>
        )}
        <label className="grid gap-1">
          Backup source
          <select
            className={inputClass}
            value={usePath ? 'path' : 'history'}
            disabled={active || historyUnavailable}
            onChange={(event) => {
              setSource(event.target.value === 'path' ? 'path' : 'history')
              setApproved([])
            }}
          >
            <option value="history">Backup history</option>
            <option value="path">Local encrypted archive path</option>
          </select>
        </label>
        {usePath ? (
          <Input
            label="Encrypted archive path"
            value={archivePath}
            onChange={(event) => {
              setArchivePath(event.target.value)
              setApproved([])
            }}
            placeholder="E:\CliniqBackups\cliniq-2026-12-18_at_16-00.zip.enc"
            autoComplete="off"
            required
            disabled={active}
          />
        ) : (
          <label className="grid gap-1">
            Encrypted backup
            <select
              className={inputClass}
              value={backup}
              onChange={(event) => {
                setBackup(event.target.value)
                setApproved([])
              }}
              required
              disabled={active}
            >
              <option value="">Select a backup</option>
              {archives.data?.data.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.name} · {Math.round(item.sizeBytes / 1024)} KiB
                </option>
              ))}
            </select>
          </label>
        )}
        {!usePath && archive?.fingerprint && (
          <p className="break-all text-sm text-text-secondary">
            Backup key fingerprint {archive.fingerprint}
          </p>
        )}
        <label className="grid gap-1">
          Operation
          <select
            className={inputClass}
            value={mode}
            onChange={(event) => {
              setMode(event.target.value)
              setApproved([])
            }}
            disabled={active}
          >
            <option value="drill">Run a restore drill</option>
            <option value="key-check">Check backup key</option>
            <option value="restore">Restore into a new database</option>
            <option value="replace">Replace the live database</option>
          </select>
        </label>
        <Input
          label="Offline backup key path"
          name="keyPath"
          placeholder="E:\CliniqKeys\backup.key"
          autoComplete="off"
          required
          disabled={active}
        />
        {mode !== 'key-check' && (
          <>
            <Input
              label="Privileged MariaDB username"
              name="username"
              required
              autoComplete="off"
              disabled={active}
            />
            <Input
              label="Privileged MariaDB password"
              name="password"
              required
              type="password"
              autoComplete="off"
              disabled={active}
            />
            {mode === 'restore' && (
              <Input
                label="New database name (optional)"
                name="databaseName"
                pattern="[a-zA-Z0-9_]+"
                disabled={active}
              />
            )}
          </>
        )}
        {mode === 'replace' && (
          <p className="text-sm text-error-text" role="status">
            Live replacement pauses clinic pages, takes a fresh encrypted safety backup, and signs
            out ordinary clinic accounts.
          </p>
        )}
        <Input
          label="Confirmation"
          hint={
            mode === 'replace'
              ? `Type REPLACE ${previous.data?.live ?? '<live database name>'} WITH ${archiveTarget ?? '<backup name>'}`
              : archiveTarget && `Type ${verb} ${archiveTarget}`
          }
          name="confirmation"
          required
          autoComplete="off"
          disabled={active}
        />
        {status?.state === 'failed' && pending.length > 0 && (
          <label className="flex items-center gap-2">
            <input
              type="checkbox"
              checked={approved.length > 0}
              onChange={(event) => setApproved(event.target.checked ? pending : [])}
            />{' '}
            Apply the listed migrations on the next attempt
          </label>
        )}
        <Button type="submit" variant="primary" disabled={active} loading={busy}>
          Start operation
        </Button>
      </form>
      {job && (
        <div className="mt-5 space-y-2 border-t border-border pt-4" aria-live="polite">
          <h3 className="font-semibold">Operation status</h3>
          <p>
            {status?.state ?? 'Starting'}
            {typeof status?.exitCode === 'number' ? ` · Exit code ${status.exitCode}` : ''}
          </p>
          {typeof status?.durationSeconds === 'number' && (
            <p className="text-sm text-text-secondary">Duration {status.durationSeconds}s</p>
          )}
          {status?.progress?.length ? (
            <ul className="space-y-1 text-sm text-text-secondary">
              {status.progress.map((line) => (
                <li className="break-all" key={line}>
                  {line}
                </li>
              ))}
            </ul>
          ) : null}
        </div>
      )}
      {previous.data && (
        <details className="mt-5">
          <summary className="cursor-pointer font-semibold">Previous databases</summary>
          {previous.data.available === false ? (
            <p className="my-2 text-sm">
              Previous databases are unavailable until MariaDB is reachable.
            </p>
          ) : previous.data.previous.length ? (
            <ul className="my-2 list-disc pl-5 text-sm">
              {previous.data.previous.map((name) => (
                <li key={name}>{name}</li>
              ))}
            </ul>
          ) : (
            <p className="my-2 text-sm">No previous databases found.</p>
          )}
          <p className="text-sm text-text-secondary">
            If a live replacement fails, leave maintenance mode on. The restore operator can inspect
            the saved database and use the CLI rollback instructions with the privileged MariaDB
            client.
          </p>
        </details>
      )}
    </Panel>
  )
}

interface Location {
  id: string
  label: string
  path: string
  enabled: boolean
  status: string
}

export function BackupLocationsPanel() {
  const [refresh, setRefresh] = useState(0)
  const [selected, setSelected] = useState<Location>()
  const [adding, setAdding] = useState(false)
  const [busy, setBusy] = useState(false)
  const [failure, setFailure] = useState('')
  const { data, error } = useRead<{ locations: Location[] }>('restore/locations', refresh)
  const phrase = selected
    ? `${selected.enabled ? 'DISABLE' : 'ENABLE'} BACKUP LOCATION ${selected.id}`
    : 'ADD BACKUP LOCATION'

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const body = Object.fromEntries(new FormData(form))
    setBusy(true)
    setFailure('')
    try {
      await (selected
        ? developerRequest(`restore/locations/${selected.id}`, 'PUT', {
            ...body,
            enabled: !selected.enabled,
          })
        : developerRequest('restore/locations', 'POST', body))
      form.reset()
      setSelected(undefined)
      setAdding(false)
      setRefresh((value) => value + 1)
    } catch (error) {
      setFailure(message(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Panel title="Backup locations">
      <InlineError error={error || failure} />
      <ul className="divide-y divide-border">
        {data?.locations.map((location) => (
          <li key={location.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
            <div>
              <p className="font-medium">{location.label}</p>
              <p className="break-all text-sm text-text-secondary">
                {location.path} ·{' '}
                {location.enabled ? location.status.replaceAll('_', ' ') : 'Disabled'}
              </p>
            </div>
            <Button
              onClick={() => {
                setAdding(false)
                setSelected(location)
              }}
            >
              {location.enabled ? 'Disable' : 'Enable'}
            </Button>
          </li>
        ))}
      </ul>
      {!adding && !selected && <Button onClick={() => setAdding(true)}>Add backup location</Button>}
      {(adding || selected) && (
        <form className="mt-4 grid max-w-xl gap-3" onSubmit={save}>
          {adding && (
            <>
              <Input label="Location label" name="label" required maxLength={80} />
              <Input label="Local drive or folder" name="path" required maxLength={240} />
            </>
          )}
          <Input label={`Type ${phrase}`} name="confirmation" key={phrase} required />
          <div className="flex gap-2">
            <Button type="submit" variant="primary" loading={busy}>
              Save location
            </Button>
            <Button
              onClick={() => {
                setAdding(false)
                setSelected(undefined)
              }}
              disabled={busy}
            >
              Cancel
            </Button>
          </div>
        </form>
      )}
    </Panel>
  )
}

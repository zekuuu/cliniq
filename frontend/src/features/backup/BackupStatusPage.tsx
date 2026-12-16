import { useState } from 'react'
import { Link } from 'react-router'
import { paths } from '../../routes/paths'
import { notify } from '../../lib/notify'
import {
  Badge,
  Button,
  Card,
  NUMBERED_LIST,
  CardBody,
  CardHeader,
  EmptyState,
  ErrorState,
  Icon,
  Modal,
  Skeleton,
} from '../../components'
import { useAsyncData } from '../../hooks/useAsyncData'
import { formatDateTime } from '../../lib/dates'
import { getMockSessionUser } from '../../lib/data'
import {
  backUpNow,
  fetchBackupLocations,
  fetchBackupStatus,
  verifyBackup,
  type BackupStatusView,
} from './api/backupApi'
import { BackupLocationsPanel } from './BackupLocationsPanel'

function formatSize(bytes: number): string {
  return bytes >= 1_048_576
    ? `${(bytes / 1_048_576).toFixed(1)} MB`
    : `${Math.round(bytes / 1024)} KB`
}

/** When the next automatic backup runs, or that none will (ADR-098). */
function BackupScheduleNote({ schedule }: { schedule?: BackupStatusView['schedule'] }) {
  if (!schedule) return null
  if (!schedule.schedulerRunning)
    return (
      <p
        role="status"
        className="rounded-md border border-warning bg-warning-fill px-3 py-2 text-sm text-text-primary"
      >
        Automatic backups are not running on this computer. Ask whoever set up CLINIQ to check the
        “CLINIQ Scheduler” task. Until then, use Back up now.
      </p>
    )
  return (
    <p className="flex items-center gap-2 text-sm text-text-secondary">
      <Icon name="clock" size={16} className="shrink-0" />
      {schedule.missed
        ? 'A missed automatic backup will run within a minute.'
        : `Next automatic backup: ${formatDateTime(schedule.nextAt)}`}
      {/* ADR-099: the time is a setting for both roles. */}
      <Link
        to={paths.settings}
        className="cursor-pointer rounded-sm font-semibold text-brand-green-dark underline underline-offset-2 transition-colors hover:text-text-primary motion-reduce:transition-none"
      >
        Change time
      </Link>
    </p>
  )
}

function BackupSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8"
    >
      <Card className="p-5">
        <Skeleton className="h-7 w-56" />
        <Skeleton className="mt-2 h-4 w-96 max-w-full" />
      </Card>
      <Card className="p-5">
        <div className="grid gap-4 sm:grid-cols-3">
          {Array.from({ length: 3 }, (_, index) => (
            <Skeleton key={index} className="h-10" />
          ))}
        </div>
        <Skeleton className="mt-5 h-28" />
      </Card>
    </div>
  )
}

export function BackupStatusPage() {
  const viewer = getMockSessionUser()
  const { data, status, reload } = useAsyncData('backup-status', fetchBackupStatus)
  const [updated, setUpdated] = useState<BackupStatusView | null>(null)
  const [saving, setSaving] = useState(false)
  const [confirming, setConfirming] = useState(false)
  const [backingUp, setBackingUp] = useState(false)
  const [backedUp, setBackedUp] = useState(false)
  const locations = useAsyncData('backup-locations', fetchBackupLocations)

  // Panel review BK-2: either role can start a backup here. It runs to every enabled location (ADR-052).
  async function runBackup() {
    setBackingUp(true)
    setBackedUp(false)
    // A backup can take a while; one toast says it is running, then turns into the result (ADR-083).
    notify.loading('Backing up…', { id: 'backup-now' })
    try {
      const result = await backUpNow(viewer)
      setUpdated(result)
      locations.reload()
      if (result.latest?.status === 'failed') {
        notify.error('The backup failed', { id: 'backup-now' })
        return
      }
      setBackedUp(true)
      notify.success('Backup recorded', {
        id: 'backup-now',
        description:
          "Each location's result is under Backup locations. Check the files, then mark it verified.",
      })
    } catch (caught) {
      setUpdated(null)
      reload()
      locations.reload()
      notify.apiError(caught, 'The backup did not run. Please try again.', { id: 'backup-now' })
    } finally {
      setBackingUp(false)
    }
  }
  const locationsPanel = locations.data && (
    <BackupLocationsPanel settings={locations.data} viewer={viewer} onChanged={locations.reload} />
  )
  const backUpNowButton = (
    <Button
      variant="secondary"
      icon="refresh"
      loading={backingUp}
      done={backedUp}
      onClick={() => void runBackup()}
    >
      Back up now
    </Button>
  )

  if (status === 'error')
    return (
      <div className="mx-auto max-w-page-narrow px-4 pt-10 pb-8 sm:px-8">
        <ErrorState title="Unable to load backup status." onRetry={reload} />
      </div>
    )
  if (!data)
    return (
      <>
        <p className="sr-only" role="status">
          Loading backup status...
        </p>
        <BackupSkeleton />
      </>
    )

  const current = updated ?? data
  const latest = current.latest
  const encryptionWarning =
    current.backupKeyInstalled === false
      ? 'Add the backup key first.'
      : latest?.status === 'ok' && latest.encrypted !== true
        ? 'The latest backup is not encrypted.'
        : null
  const warning = encryptionWarning && (
    <p role="status" className="flex flex-wrap items-center gap-2 text-sm text-text-secondary">
      <Badge tone="warning" variant="soft">
        {encryptionWarning}
      </Badge>
      {current.backupKeyInstalled === false && 'Ask the person who set up CLINIQ to install it.'}
    </p>
  )
  if (!latest)
    return (
      <div className="mx-auto max-w-page-narrow px-4 pt-10 pb-8 sm:px-8">
        {warning}
        <EmptyState
          icon="shieldPlus"
          title="No backups recorded yet"
          description="The first scheduled backup will appear here once it has run, or start one now."
        />
        <div className="mt-4 flex justify-center">{backUpNowButton}</div>
        <div className="mt-4 flex justify-center">
          <BackupScheduleNote schedule={current.schedule} />
        </div>
        <div className="mt-6">{locationsPanel}</div>
      </div>
    )
  const verified = Boolean(latest.verifiedByUserId)

  async function verify() {
    setSaving(true)
    try {
      setUpdated(await verifyBackup(viewer))
      setBackedUp(false)
      setConfirming(false)
      notify.success('Verification recorded in the audit trail', { id: 'backup-verify' })
    } catch (caught) {
      notify.apiError(caught, 'The verification was not recorded. Please try again.', {
        id: 'backup-verify',
      })
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      <Card className="p-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-text-primary">
              Backup Verification
            </h1>
            <p className="mt-1 text-sm text-text-secondary">
              Check the latest backup on each location and follow the recovery steps if it needs
              attention.
            </p>
          </div>
          <Badge
            tone={latest.status === 'failed' ? 'error' : verified ? 'success' : 'warning'}
            variant="soft"
          >
            {latest.status === 'failed'
              ? 'Backup failed'
              : verified
                ? 'Verified'
                : 'Needs verification'}
          </Badge>
        </div>
      </Card>
      {warning}
      <Card>
        <CardHeader title="Latest backup" icon={<Icon name="shieldPlus" />} />
        <CardBody className="flex flex-col gap-5">
          <dl className="grid gap-4 sm:grid-cols-3">
            <div>
              <dt className="text-xs font-semibold text-text-secondary">Last run</dt>
              <dd className="text-sm font-semibold text-text-primary">
                {formatDateTime(latest.lastRun)}
              </dd>
            </div>
            <div>
              <dt className="text-xs font-semibold text-text-secondary">File size</dt>
              <dd className="text-sm font-semibold text-text-primary">
                {formatSize(latest.fileSizeBytes)}
              </dd>
            </div>
            <div>
              <dt className="text-xs font-semibold text-text-secondary">Backup result</dt>
              <dd className="text-sm font-semibold text-text-primary">
                {latest.status === 'ok' ? 'Completed' : 'Failed'}
                {verified && current.verifiedByName
                  ? ` · verified by ${current.verifiedByName}`
                  : ''}
              </dd>
            </div>
            {latest.status === 'ok' && (
              <div>
                <dt className="text-xs font-semibold text-text-secondary">Encryption</dt>
                <dd>
                  <Badge tone={latest.encrypted ? 'success' : 'warning'} variant="soft">
                    {latest.encrypted ? 'Encrypted' : 'Not encrypted'}
                  </Badge>
                </dd>
              </div>
            )}
            {latest.keyFingerprint && (
              <div className="sm:col-span-2">
                <dt className="text-xs font-semibold text-text-secondary">Key fingerprint</dt>
                <dd className="font-mono text-sm break-all text-text-primary">
                  {latest.keyFingerprint}
                </dd>
              </div>
            )}
          </dl>
          <BackupScheduleNote schedule={current.schedule} />
          {current.recentFailure && current.recentFailure.lastRun !== latest.lastRun && (
            <p className="rounded-md border border-warning bg-warning-fill px-3 py-2 text-sm text-text-primary">
              An earlier backup failed on {formatDateTime(current.recentFailure.lastRun)}. Later
              backups completed.
            </p>
          )}
          <section className="rounded-md border border-border bg-surface p-4">
            <h2 className="text-sm font-semibold text-text-primary">Guided recovery checklist</h2>
            <ol className={`mt-3 text-sm text-text-secondary ${NUMBERED_LIST}`}>
              <li>
                Confirm the backup file exists on each enabled backup location, in its{' '}
                <code>.cliniq\backups</code> folder.
              </li>
              <li>Check that the file size is plausible compared with the previous backup.</li>
              <li>
                Record the verification and tell the School Clinician if anything is missing.
                Restoring requires the private key held offline by the Principal or IT.
              </li>
            </ol>
          </section>
          <section aria-labelledby="backup-history-title">
            <h2 id="backup-history-title" className="text-sm font-semibold text-text-primary">
              Recent runs
            </h2>
            <ol className="mt-2 divide-y divide-border rounded-md border border-border">
              {current.history.slice(0, 5).map((run, index) => (
                <li
                  key={run.id ?? run.lastRun + index}
                  className="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm"
                >
                  <span className="text-text-primary">
                    {formatDateTime(run.lastRun)}
                    {run.locationNames?.length ? (
                      <span className="text-text-secondary">
                        {' '}
                        · to {run.locationNames.join(', ')}
                      </span>
                    ) : null}
                  </span>
                  {run.status === 'ok' && (
                    <Badge tone={run.encrypted ? 'success' : 'warning'} variant="soft">
                      {run.encrypted ? 'Encrypted' : 'Not encrypted'}
                    </Badge>
                  )}
                  {run.keyFingerprint && (
                    <span className="font-mono text-xs break-all text-text-secondary">
                      Key fingerprint {run.keyFingerprint}
                    </span>
                  )}
                  <span
                    className={
                      run.status === 'failed' ? 'font-semibold text-error' : 'text-text-secondary'
                    }
                  >
                    {run.status === 'failed'
                      ? 'Failed'
                      : `Completed · ${formatSize(run.fileSizeBytes)}${run.verifiedByUserId ? ' · verified' : ''}`}
                  </span>
                </li>
              ))}
            </ol>
          </section>
          <div className="flex flex-wrap justify-end gap-2">
            {backUpNowButton}
            <Button
              variant="primary"
              onClick={() => setConfirming(true)}
              icon="checkCircle"
              disabled={verified || latest.status === 'failed'}
            >
              {verified ? 'Verified' : 'Mark as Verified'}
            </Button>
          </div>
          <Modal
            open={confirming}
            title="Mark this backup as verified?"
            onClose={() => setConfirming(false)}
          >
            <p className="text-sm text-text-secondary">
              This records, under your name, that you checked the backup from{' '}
              {formatDateTime(latest.lastRun)} on the backup locations. The verification is
              permanent in the audit trail and can't be undone.
            </p>
            <div className="mt-5 flex flex-wrap justify-end gap-2">
              <Button variant="neutral" data-autofocus onClick={() => setConfirming(false)}>
                Cancel
              </Button>
              <Button variant="primary" loading={saving} onClick={verify}>
                Mark as Verified
              </Button>
            </div>
          </Modal>
        </CardBody>
      </Card>
      {locationsPanel}
    </div>
  )
}

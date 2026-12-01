import { useState, type FormEvent } from 'react'
import { ApiError } from '../../lib/api/client'
import { formatDateTime } from '../../lib/dates'
import { errorMessage, notify } from '../../lib/notify'
import { scrollToTop } from '../../lib/scrollToTop'
import { Button, Card, ErrorState, Input, Skeleton } from '../../components'
import { useAsyncData } from '../../hooks/useAsyncData'
import { useSaveFeedback } from '../../hooks/useSaveFeedback'
import { BACKUP_CHANGED_EVENT } from '../backup/api/backupApi'
import {
  BACKUP_TIME_PATTERN,
  BackupSettingsError,
  getBackupSettings,
  saveBackupSettings,
  type BackupSettings,
  getHolidaySyncStatus,
  getIdleSignoutSettings,
  syncHolidaysNow,
  IDLE_SIGNOUT_MAX,
  IDLE_SIGNOUT_MIN,
  IdleSignoutSettingsError,
  getOperationalSettings,
  saveOperationalSettings,
  OperationalSettingsError,
  saveIdleSignoutSettings,
  validIdleMinutes,
  type IdleSignoutSettings,
  type OperationalSettings,
  type SessionUser,
} from '../../lib/data'

/*
 * Settings (ADR-078, ADR-091): idle sign-out and operational warning periods. Staff edit them;
 * the Admin reads them. The automatic backup (ADR-099) is set by both roles, as both run backups,
 * and both sync the holidays (ADR-102).
 * The fixed 7-day session maximum is not a setting.
 */

const RANGE_MESSAGE = `Enter whole minutes from ${IDLE_SIGNOUT_MIN} to ${IDLE_SIGNOUT_MAX}.`

export function SettingsPage({ viewer }: { viewer: SessionUser }) {
  const canEdit = viewer.role === 'staff'
  const settings = useAsyncData('idle-signout-settings', getIdleSignoutSettings)
  const operational = useAsyncData('operational-settings', getOperationalSettings)
  const backup = useAsyncData('backup-settings', getBackupSettings)
  return (
    <div className="mx-auto flex max-w-page-wide flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      <Card className="p-5">
        <h1 className="text-2xl font-bold tracking-tight text-text-primary">Settings</h1>
        <p className="mt-1 text-sm text-text-secondary">
          {canEdit
            ? 'Clinic-wide settings. Changes apply to everyone.'
            : 'Clinic-wide settings, set by the clinic staff. You can change the automatic backup and sync the holidays.'}
        </p>
      </Card>
      <Card className="p-5" aria-labelledby="idle-signout-title">
        <h2 id="idle-signout-title" className="text-lg font-semibold text-text-primary">
          Sign out after inactivity
        </h2>
        <p className="mt-1 text-sm text-text-secondary">
          People are signed out after this many minutes without activity. Shorter is safer on a
          shared computer.
        </p>
        {settings.status === 'error' ? (
          <ErrorState title="Unable to load the settings." onRetry={settings.reload} />
        ) : !settings.data ? (
          <Skeleton className="mt-4 h-24 w-full max-w-md" />
        ) : (
          <IdleSignoutForm initial={settings.data} viewer={viewer} canEdit={canEdit} />
        )}
      </Card>
      <Card className="p-5" aria-labelledby="warning-periods-title">
        <h2 id="warning-periods-title" className="text-lg font-semibold text-text-primary">
          Warning periods
        </h2>
        <p className="mt-1 text-sm text-text-secondary">
          Choose how far ahead follow-ups and supply expiration appear as upcoming.
        </p>
        {operational.status === 'error' ? (
          <ErrorState title="Unable to load the warning periods." onRetry={operational.reload} />
        ) : !operational.data ? (
          <Skeleton className="mt-4 h-24 w-full max-w-md" />
        ) : (
          <OperationalForm initial={operational.data} viewer={viewer} canEdit={canEdit} />
        )}
      </Card>
      <Card className="p-5" aria-labelledby="backup-settings-title">
        <h2 id="backup-settings-title" className="text-lg font-semibold text-text-primary">
          Automatic backup
        </h2>
        <p className="mt-1 text-sm text-text-secondary">
          CLINIQ backs up every day at this time. If the computer is off then, it backs up within a
          minute of starting.
        </p>
        {backup.status === 'error' ? (
          <ErrorState title="Unable to load the backup settings." onRetry={backup.reload} />
        ) : !backup.data ? (
          <Skeleton className="mt-4 h-24 w-full max-w-md" />
        ) : (
          <BackupSettingsForm initial={backup.data} viewer={viewer} />
        )}
      </Card>
      <HolidaySyncSection viewer={viewer} />
    </div>
  )
}

const yearsCovered = (years: number[]) =>
  years.length === 0
    ? 'None loaded'
    : years.length === 1
      ? String(years[0])
      : `${years[0]}–${years[years.length - 1]}`

/**
 * ADR-102: both roles sync, like running a backup. The button fetches this year and next at once;
 * a sync is one-way (no Undo), like a backup run. Never shows a URL or a raw error.
 */
function HolidaySyncSection({ viewer }: { viewer: SessionUser }) {
  const status = useAsyncData('holiday-sync-status', getHolidaySyncStatus)
  const feedback = useSaveFeedback()
  const data = status.data
  async function sync() {
    await feedback.run(() => syncHolidaysNow(viewer), {
      saved: (result) =>
        result.new === 0 && result.changed === 0
          ? 'Holidays are already up to date.'
          : `Holidays updated. ${result.new} new, ${result.changed} changed.`,
      // The server's own words, also for the 30-second limit ("Wait 30 seconds before …").
      failed: (cause) =>
        cause instanceof ApiError && cause.status === 429 && cause.message
          ? cause.message
          : errorMessage(cause, 'Could not sync the holidays. The saved list is unchanged.'),
    })
    // Success or failure, read the status again: the new time, or the failed attempt.
    status.reload()
  }
  return (
    <Card className="p-5" aria-labelledby="holidays-title">
      <h2 id="holidays-title" className="text-lg font-semibold text-text-primary">
        Holidays
      </h2>
      <p className="mt-1 text-sm text-text-secondary">
        The nationwide Philippine holidays shown on the calendar.
      </p>
      {status.status === 'error' ? (
        <ErrorState title="Unable to load the holiday status." onRetry={status.reload} />
      ) : !data ? (
        <Skeleton className="mt-4 h-32 w-full max-w-md" />
      ) : (
        <div className="mt-4 flex max-w-xl flex-col gap-4">
          <dl className="grid grid-cols-1 gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
            <dt className="font-semibold text-text-primary">Last synced</dt>
            <dd className="text-text-secondary">
              {data.lastSyncedAt ? formatDateTime(data.lastSyncedAt) : 'Never'}
            </dd>
            <dt className="font-semibold text-text-primary">Source</dt>
            <dd className="text-text-secondary">
              {[data.sourceName, data.sourceLabel].filter(Boolean).join(' · ') || 'None yet'}
            </dd>
            <dt className="font-semibold text-text-primary">Holidays</dt>
            <dd className="text-text-secondary">
              {yearsCovered(data.years)} · {data.holidayCount}{' '}
              {data.holidayCount === 1 ? 'holiday' : 'holidays'}
            </dd>
          </dl>
          {data.lastFailure && (
            <p className="text-sm font-semibold text-warning-text">
              Last attempt {formatDateTime(data.lastFailure.at)} failed: {data.lastFailure.reason}.
            </p>
          )}
          {!data.sourceSet ? (
            <p id="holiday-sync-off" className="text-sm text-text-secondary">
              Automatic sync is off: no holiday source is set.
            </p>
          ) : (
            <div className="flex flex-col gap-1 text-sm text-text-secondary">
              <p>
                Automatic sync: checks every hour from 7:00 to 17:00 and fetches when the list is 30
                days old.
              </p>
              {data.schedulerRunning ? (
                data.nextAutomaticAt && (
                  <p>Next automatic fetch: {formatDateTime(data.nextAutomaticAt)}</p>
                )
              ) : (
                <p
                  role="status"
                  className="rounded-md border border-warning bg-warning-fill px-3 py-2 text-text-primary"
                >
                  Automatic sync is not running on this computer. Ask whoever set up CLINIQ to check
                  the scheduler.
                </p>
              )}
            </div>
          )}
          <div>
            <Button
              type="button"
              variant="primary"
              onClick={sync}
              loading={feedback.saving}
              done={feedback.result?.kind === 'saved'}
              disabled={!data.sourceSet}
              aria-describedby={data.sourceSet ? undefined : 'holiday-sync-off'}
            >
              Sync holidays now
            </Button>
          </div>
        </div>
      )}
    </Card>
  )
}

function OperationalForm({
  initial,
  viewer,
  canEdit,
}: {
  initial: OperationalSettings
  viewer: SessionUser
  canEdit: boolean
}) {
  const [values, setValues] = useState({
    followUps: String(initial.upcomingFollowUpDays),
    expiry: String(initial.expiryWarningDays),
  })
  const [error, setError] = useState('')
  const feedback = useSaveFeedback()
  async function submit(event: FormEvent) {
    event.preventDefault()
    const input = {
      upcomingFollowUpDays: Number(values.followUps),
      expiryWarningDays: Number(values.expiry),
    }
    if (
      !Number.isInteger(input.upcomingFollowUpDays) ||
      input.upcomingFollowUpDays < 1 ||
      input.upcomingFollowUpDays > 30 ||
      !Number.isInteger(input.expiryWarningDays) ||
      input.expiryWarningDays < 1 ||
      input.expiryWarningDays > 180
    ) {
      const message = 'Enter whole days: follow-ups 1–30; expiry 1–180.'
      notify.checkFields(message)
      return setError(message)
    }
    let previous = initial
    const result = await feedback.run(
      async () => {
        previous = await getOperationalSettings()
        return saveOperationalSettings(input, viewer)
      },
      {
        saved: 'Warning periods saved',
        failed: (cause) => (cause instanceof OperationalSettingsError ? cause.message : undefined),
        undo: (saved) => ({
          run: () => saveOperationalSettings(previous, viewer),
          checkCurrent: async () => {
            const current = await getOperationalSettings()
            return (
              current.upcomingFollowUpDays === saved.upcomingFollowUpDays &&
              current.expiryWarningDays === saved.expiryWarningDays
            )
          },
          undone: 'Undone: warning periods restored',
          onUndone: () =>
            setValues({
              followUps: String(previous.upcomingFollowUpDays),
              expiry: String(previous.expiryWarningDays),
            }),
        }),
      },
    )
    if (result.ok) scrollToTop()
  }
  return (
    <form noValidate onSubmit={submit} className="mt-4 flex max-w-md flex-col gap-4">
      <div className="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
        <Input
          label="Upcoming follow-ups (days)"
          type="number"
          min="1"
          max="30"
          step="1"
          value={values.followUps}
          disabled={!canEdit}
          clearable={false}
          onChange={(event) => {
            setValues((current) => ({ ...current, followUps: event.target.value }))
            setError('')
          }}
        />
        <Input
          label="Supply expiry warning (days)"
          type="number"
          min="1"
          max="180"
          step="1"
          value={values.expiry}
          disabled={!canEdit}
          clearable={false}
          onChange={(event) => {
            setValues((current) => ({ ...current, expiry: event.target.value }))
            setError('')
          }}
        />
      </div>
      {error && (
        <p role="alert" className="text-sm font-semibold text-error">
          {error}
        </p>
      )}
      {canEdit && (
        <div>
          <Button
            type="submit"
            variant="primary"
            loading={feedback.saving}
            done={feedback.result?.kind === 'saved'}
          >
            Save Warning Periods
          </Button>
        </div>
      )}
    </form>
  )
}

function IdleSignoutForm({
  initial,
  viewer,
  canEdit,
}: {
  initial: IdleSignoutSettings
  viewer: SessionUser
  canEdit: boolean
}) {
  const [values, setValues] = useState({
    staff: String(initial.idleSignoutMinutesStaff),
    admin: String(initial.idleSignoutMinutesAdmin),
  })
  const [error, setError] = useState('')
  const feedback = useSaveFeedback()

  async function submit(event: FormEvent) {
    event.preventDefault()
    const input: IdleSignoutSettings = {
      idleSignoutMinutesStaff: Number(values.staff),
      idleSignoutMinutesAdmin: Number(values.admin),
    }
    if (
      !validIdleMinutes(input.idleSignoutMinutesStaff) ||
      !validIdleMinutes(input.idleSignoutMinutesAdmin)
    ) {
      notify.checkFields(RANGE_MESSAGE)
      return setError(RANGE_MESSAGE)
    }
    let previous = initial
    const result = await feedback.run(
      async () => {
        previous = await getIdleSignoutSettings()
        return saveIdleSignoutSettings(input, viewer)
      },
      {
        saved: 'Sign-out times saved',
        failed: (cause) => (cause instanceof IdleSignoutSettingsError ? cause.message : undefined),
        undo: (saved) => ({
          run: () => saveIdleSignoutSettings(previous, viewer),
          checkCurrent: async () => {
            const current = await getIdleSignoutSettings()
            return (
              current.idleSignoutMinutesStaff === saved.idleSignoutMinutesStaff &&
              current.idleSignoutMinutesAdmin === saved.idleSignoutMinutesAdmin
            )
          },
          undone: 'Undone: sign-out times restored',
          onUndone: () => {
            setValues({
              staff: String(previous.idleSignoutMinutesStaff),
              admin: String(previous.idleSignoutMinutesAdmin),
            })
          },
        }),
      },
    )
    // ADR-083: the fields keep what was saved; the page goes back to the top.
    if (result.ok) scrollToTop()
  }

  const set = (key: 'staff' | 'admin', value: string) => {
    setValues((current) => ({ ...current, [key]: value }))
    setError('')
  }

  return (
    <form noValidate onSubmit={submit} className="mt-4 flex max-w-md flex-col gap-4">
      <div className="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
        <Input
          label="Staff (minutes)"
          type="number"
          min={String(IDLE_SIGNOUT_MIN)}
          max={String(IDLE_SIGNOUT_MAX)}
          step="1"
          value={values.staff}
          disabled={!canEdit}
          clearable={false}
          onChange={(event) => set('staff', event.target.value)}
        />
        <Input
          label="Admin (minutes)"
          type="number"
          min={String(IDLE_SIGNOUT_MIN)}
          max={String(IDLE_SIGNOUT_MAX)}
          step="1"
          value={values.admin}
          disabled={!canEdit}
          clearable={false}
          onChange={(event) => set('admin', event.target.value)}
        />
      </div>
      <p className="text-xs text-text-secondary">
        From {IDLE_SIGNOUT_MIN} to {IDLE_SIGNOUT_MAX} minutes. A warning appears two minutes before.
        Everyone is also signed out 7 days after signing in.
      </p>
      {error && (
        <p role="alert" className="text-sm font-semibold text-error">
          {error}
        </p>
      )}
      {canEdit && (
        <div>
          <Button
            type="submit"
            variant="primary"
            loading={feedback.saving}
            done={feedback.result?.kind === 'saved'}
          >
            Save
          </Button>
        </div>
      )}
    </form>
  )
}

/** ADR-099: both roles. Any time is accepted; school hours suit a clinic PC that is off at night. */
function BackupSettingsForm({ initial, viewer }: { initial: BackupSettings; viewer: SessionUser }) {
  const [values, setValues] = useState(initial)
  const [error, setError] = useState('')
  const feedback = useSaveFeedback()
  async function submit(event: FormEvent) {
    event.preventDefault()
    if (!BACKUP_TIME_PATTERN.test(values.time)) {
      const message = 'Enter a time such as 16:00.'
      notify.checkFields(message)
      return setError(message)
    }
    let previous = initial
    const result = await feedback.run(
      async () => {
        previous = await getBackupSettings()
        return saveBackupSettings(values, viewer)
      },
      {
        saved: 'Backup settings saved',
        failed: (cause) => (cause instanceof BackupSettingsError ? cause.message : undefined),
        undo: (saved) => ({
          run: () => saveBackupSettings(previous, viewer),
          checkCurrent: async () => {
            const current = await getBackupSettings()
            return current.time === saved.time && current.signOutBackup === saved.signOutBackup
          },
          undone: 'Undone: backup settings restored',
          onUndone: () => setValues(previous),
        }),
      },
    )
    if (result.ok) {
      // The sidebar and the Dashboard read the next backup time again.
      window.dispatchEvent(new CustomEvent(BACKUP_CHANGED_EVENT))
      scrollToTop()
    }
  }
  return (
    <form noValidate onSubmit={submit} className="mt-4 flex max-w-md flex-col gap-4">
      <div className="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
        <Input
          label="Backup time"
          type="time"
          value={values.time}
          onChange={(event) => {
            setValues((current) => ({ ...current, time: event.target.value }))
            setError('')
          }}
        />
      </div>
      <label className="flex items-start gap-2">
        <input
          type="checkbox"
          checked={values.signOutBackup}
          onChange={(event) =>
            setValues((current) => ({ ...current, signOutBackup: event.target.checked }))
          }
          className="mt-0.5 size-4 cursor-pointer accent-brand-green-dark"
        />
        <span>
          <span className="block text-sm font-semibold text-text-primary">
            Also back up at every sign-out
          </span>
          <span className="block text-xs text-text-secondary">
            Each sign-out saves a copy, so the day's work is kept even before the daily backup.
          </span>
        </span>
      </label>
      {error && (
        <p role="alert" className="text-sm font-semibold text-error">
          {error}
        </p>
      )}
      <div>
        <Button
          type="submit"
          variant="primary"
          loading={feedback.saving}
          done={feedback.result?.kind === 'saved'}
        >
          Save Backup Settings
        </Button>
      </div>
    </form>
  )
}

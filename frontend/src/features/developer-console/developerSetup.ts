import type { BadgeTone } from '../../components'
import type { Section } from './DeveloperConsole'

export interface SetupState {
  phpCli: boolean
  sodium: boolean
  zip: boolean
  connected: boolean
  /** Null when it could not be read. */
  pendingMigrations: number | null
  admin: boolean | null
  location: boolean | null
  backupKey: boolean
  backup: boolean | null
  scheduler: boolean | null
}

type StepState = 'done' | 'todo' | 'blocked' | 'problem' | 'unknown'

export const stepBadge: Record<StepState, { label: string; tone: BadgeTone }> = {
  done: { label: 'Done', tone: 'success' },
  todo: { label: 'To do', tone: 'warning' },
  blocked: { label: 'Waiting', tone: 'neutral' },
  problem: { label: 'Problem', tone: 'error' },
  unknown: { label: "Can't check", tone: 'neutral' },
}

export interface Step {
  label: string
  state: StepState
  /** What is true now, in a few words. */
  detail: string
  help?: string
  command?: string
  action?: { label: string; section: Section }
  checks?: { label: string; ok: boolean }[]
}

function state(value: boolean | null, blocked = false): StepState {
  if (value === null) return 'unknown'
  if (value) return 'done'
  return blocked ? 'blocked' : 'todo'
}

export function setupSteps(data: SetupState): Step[] {
  const server = data.phpCli && data.sodium && data.zip && data.connected
  const pending = data.pendingMigrations
  const unreadable = pending
    ? 'Apply the waiting database updates first.'
    : 'Check again in a moment.'
  return [
    {
      label: 'Server requirements',
      state: server ? 'done' : 'problem',
      detail: server
        ? 'PHP, extensions and MariaDB are working.'
        : 'Something the app needs is missing.',
      checks: [
        { label: 'PHP command line', ok: data.phpCli },
        { label: 'Sodium extension', ok: data.sodium },
        { label: 'ZIP extension', ok: data.zip },
        { label: 'MariaDB connection', ok: data.connected },
      ],
      help: server
        ? undefined
        : 'Run npm run xampp:config in an administrator terminal, then restart Apache and MySQL.',
      command: server ? undefined : 'npm run xampp:config',
    },
    {
      label: 'Database up to date',
      state: pending === null ? 'unknown' : pending === 0 ? 'done' : 'todo',
      detail:
        pending === null
          ? 'The database could not be read.'
          : pending === 0
            ? 'No updates waiting.'
            : `${pending} ${pending === 1 ? 'update is' : 'updates are'} waiting.`,
      action: pending ? { label: 'Apply updates', section: 'commands' } : undefined,
    },
    {
      label: 'First Admin account',
      state: state(data.admin),
      detail: data.admin
        ? 'The Principal has an account.'
        : data.admin === null
          ? unreadable
          : 'Nobody can manage the clinic app yet.',
      action:
        data.admin === false ? { label: 'Create the first Admin', section: 'accounts' } : undefined,
    },
    {
      label: 'Backup location',
      state: state(data.location),
      detail: data.location
        ? 'At least one location is enabled.'
        : data.location === null
          ? unreadable
          : 'Backups have nowhere to go.',
      action: data.location === false ? { label: 'Add a location', section: 'backups' } : undefined,
    },
    {
      label: 'Backup key',
      state: data.backupKey ? 'done' : 'todo',
      detail: data.backupKey ? 'The public key is installed.' : 'Backups cannot be encrypted yet.',
      action: data.backupKey ? undefined : { label: 'Set up the key', section: 'commands' },
    },
    {
      label: 'Automatic backups',
      state: state(data.scheduler),
      detail: data.scheduler
        ? 'The Windows scheduler is running.'
        : data.scheduler === null
          ? unreadable
          : 'The Windows scheduler is not running.',
      action: data.scheduler === false ? { label: 'Install it', section: 'commands' } : undefined,
      help:
        data.scheduler === false
          ? 'If installing from here fails, IT runs this in an administrator terminal in the CLINIQ folder:'
          : undefined,
      command: data.scheduler === false ? 'npm run scheduler:install' : undefined,
    },
    {
      label: 'First encrypted backup',
      state: state(data.backup, !(data.location && data.backupKey)),
      detail: data.backup
        ? 'A backup has been made.'
        : data.backup === null
          ? unreadable
          : data.location && data.backupKey
            ? 'No backup has been made yet.'
            : 'Needs a backup location and the backup key first.',
      action:
        data.backup === false && data.location && data.backupKey
          ? { label: 'Back up now', section: 'commands' }
          : undefined,
    },
  ]
}

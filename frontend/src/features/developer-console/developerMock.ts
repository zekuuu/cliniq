import type { Account, ViewAs } from './developerApi'

const accounts: Account[] = [
  {
    id: '1',
    name: 'Sample Clinician',
    username: 'sample.clinician',
    role: 'staff',
    deactivatedAt: null,
    lastLogin: new Date().toISOString(),
    locked: true,
    authenticator: false,
    passwordChangePending: false,
  },
  {
    id: '2',
    name: 'Sample Principal',
    username: 'sample.principal',
    role: 'admin',
    deactivatedAt: null,
    lastLogin: null,
    locked: false,
    authenticator: true,
    passwordChangePending: true,
  },
]
const started = Math.floor(Date.now() / 1000)
let viewAs: ViewAs | null = null
let jobStarted = 0
let testToasts = false

export async function mockDeveloperRequest(
  path: string,
  method: string,
  body?: object,
): Promise<unknown> {
  switch (path) {
    case 'session':
      return {
        idleExpiresAt: Math.floor(Date.now() / 1000) + 300,
        maximumExpiresAt: started + 1800,
      }
    case 'status':
      return {
        laravelVersion: 'Fixture version',
        phpVersion: 'Fixture version',
        phpCliPath: 'C:\\xampp\\php\\php.exe',
        sodium: true,
        zip: true,
        databaseVersion: 'Fixture database',
        maintenance: false,
        disk: { availableBytes: 42 * 1024 ** 3, totalBytes: 128 * 1024 ** 3 },
        backupSchedule: {
          nextAt: new Date(Date.now() + 3_600_000).toISOString(),
          missed: false,
          schedulerRunning: true,
          schedulerLastSeenAt: new Date().toISOString(),
        },
        backupKey: { state: 'installed', fingerprint: 'Sample key fingerprint' },
      }
    case 'accounts':
      return { data: accounts }
    case 'sessions':
      return {
        sessions: [
          { id: 'fixture-session', startedAt: started, lastActivityAt: started, current: true },
        ],
      }
    case 'restore/archives':
      return {
        historyAvailable: true,
        data: [
          {
            id: 1,
            name: 'cliniq-2026-12-15_at_16-00.zip.enc',
            sizeBytes: 64000,
            fingerprint: 'Sample key fingerprint',
          },
        ],
      }
    case 'restore/previous':
      return { live: 'sample_clinic', previous: [], available: true }
    case 'setup':
      return {
        phpCli: true,
        sodium: true,
        zip: true,
        connected: true,
        pendingMigrations: 1,
        admin: true,
        location: true,
        backupKey: false,
        backup: null,
        scheduler: false,
      }
    case 'restore/locations':
      return {
        locations: [
          {
            id: '1',
            label: 'Sample backup drive',
            path: 'E:\\SampleBackups',
            enabled: true,
            status: 'ok',
          },
        ],
      }
    case 'restore/jobs':
      if (method === 'GET') {
        return {
          jobs: jobStarted
            ? [
                {
                  job: 'sample-job',
                  updatedAt: Math.floor(jobStarted / 1000),
                  label: 'Back up now',
                  state: Date.now() - jobStarted > 2000 ? 'succeeded' : 'running',
                },
              ]
            : [],
        }
      }
      jobStarted = Date.now()
      return { job: 'sample-job' }
    case 'restore/jobs/sample-job':
      return Date.now() - jobStarted > 2000
        ? { state: 'succeeded', exitCode: 0, progress: ['Sample restore drill completed.'] }
        : { state: 'running', progress: ['Sample archive verification started.'] }
    case 'commands':
      return {
        commands: {
          'backup-now': 'BACK UP CLINIC',
          'check-backup-readiness': 'CHECK BACKUP READINESS',
          'setup-backup-key': 'SET UP BACKUP KEY',
          'rotate-backup-key': 'ROTATE BACKUP KEY',
          'clear-compiled-caches': 'CLEAR COMPILED CACHES',
          'install-scheduler': 'INSTALL SCHEDULER',
          'sync-holidays': 'SYNC HOLIDAYS',
          'close-missed-follow-ups': 'CLOSE MISSED FOLLOW-UPS',
          'apply-migrations': 'MIGRATE DATABASE',
        },
        pendingMigrations: ['2026_12_18_000000_sample_change'],
      }
    case 'diagnostics':
      return {
        contents: ['versions-and-config.json', 'schema.json', 'technical-events.json'],
        tables: ['grade_levels'],
        browsableTables: ['grade_levels'],
        versionsAndConfig: { php: 'Fixture version', appKeyConfigured: true },
        flags: { testToasts },
        recentTechnicalEvents: [],
      }
    case 'diagnostics/self-check':
      return { checks: { identity: 'fixture', runtime: 'fixture' } }
    case 'diagnostics/schema/grade_levels':
      return {
        rowCount: 1,
        columns: [{ name: 'name', type: 'varchar', nullable: false }],
        indexes: [],
        rows: [{ name: 'Grade 1' }],
      }
    case 'diagnostics/flags/test-toasts':
      testToasts = Boolean((body as { enabled: boolean }).enabled)
      return { flags: { testToasts } }
    case 'view-as':
      if (viewAs && viewAs.expiresAt <= Date.now() / 1000) viewAs = null
      return { viewAs }
    case 'view-as/start':
      viewAs = {
        userId: Number((body as { userId: number }).userId),
        expiresAt: Math.floor(Date.now() / 1000) + 300,
      }
      return { viewAs }
    case 'view-as/end':
      viewAs = null
      return { viewAs }
    default:
      if (path.startsWith('files?')) {
        const query = new URLSearchParams(path.slice(6))
        const at = query.get('path')
        if (!at)
          return {
            path: null,
            parent: null,
            entries: [
              { name: 'C:', path: 'C:\\', type: 'drive' },
              { name: 'E:', path: 'E:\\', type: 'drive' },
            ],
          }
        return {
          path: at,
          parent: /^[A-Z]:\\$/.test(at) ? null : at.replace(/\\[^\\]+$/, '') || null,
          entries: [
            {
              name: 'CliniqBackups',
              path: `${at.replace(/\\$/, '')}\\CliniqBackups`,
              type: 'folder',
            },
            ...(query.get('kind') === 'archive'
              ? [
                  {
                    name: 'cliniq-2026-12-18_at_16-00.zip.enc',
                    path: `${at.replace(/\\$/, '')}\\cliniq-2026-12-18_at_16-00.zip.enc`,
                    type: 'file',
                    size: 64000,
                  },
                ]
              : []),
            ...(query.get('kind') === 'key'
              ? [
                  {
                    name: 'backup-private.key',
                    path: `${at.replace(/\\$/, '')}\\backup-private.key`,
                    type: 'file',
                    size: 32,
                  },
                ]
              : []),
          ],
        }
      }
      if (path.endsWith('/security'))
        return {
          failedAttempts: 0,
          lockedUntil: null,
          authenticator: true,
          recentLockouts: [],
          tokens: [],
          sessions: { available: true, sessions: [] },
        }
      if (path.startsWith('view-as/'))
        return {
          data: path.endsWith('/1')
            ? { id: '1', fullName: 'Sample Student', lrn: '●●●●●●●●1234' }
            : [{ id: '1', fullName: 'Sample record' }],
        }
      if (path.startsWith('commands/') && method === 'POST') {
        jobStarted = Date.now()
        return { job: 'sample-job' }
      }
      if (method === 'POST' || method === 'DELETE') return undefined
      throw new Error('This operation has no sample data.')
  }
}

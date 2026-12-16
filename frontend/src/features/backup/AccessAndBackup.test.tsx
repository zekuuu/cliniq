import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  getDashboardSummary,
  getMockToday,
  getRecordedAuditEntries,
  recordBackupNow,
  resetMockAuth,
  resetMockDb,
  type SessionUser,
  verifyLatestBackup,
} from '../../lib/mock-db'
import { db } from '../../lib/mock-db/store'
import { AppRoutes } from '../../routes/AppRoutes'
import { AttentionChips, NextBackupChip } from '../dashboard/components/AttentionChips'
import { addDays, todayISO } from '../../lib/dates'
import { renderWithRouter } from '../../test/renderWithRouter'
import { UserFormPage } from '../user-management/UserFormPage'
import { UserListPage } from '../user-management/UserListPage'
import { ok, stubApi } from '../../lib/api/http/testFetch'
import { forgetApiSession, startMockSession as startApiSession } from '../../lib/api/http/auth'
import { BackupStatusPage } from './BackupStatusPage'

/** Panel review part 6: Backup for both roles, Back up now, the stale alert, password re-entry, no default role. */

const STAFF: SessionUser = { id: 'user-staff-01', name: 'Jennesse Baas', role: 'staff' }
const ADMIN: SessionUser = { id: 'user-admin-01', name: 'Gilan Avelida', role: 'admin' }
const today = () => getMockToday()
const summary = () =>
  getDashboardSummary({ range: { preset: 'today', from: today(), to: today() } })

beforeEach(() => {
  resetMockDb()
  resetMockAuth()
})

afterEach(() => {
  forgetApiSession()
  vi.unstubAllEnvs()
  vi.unstubAllGlobals()
})

describe('Backup for both roles (ADR-037, D12)', () => {
  it('opens the Backup page for the Admin, with Back up now', async () => {
    render(
      <MemoryRouter initialEntries={['/backup']}>
        <AppRoutes user={ADMIN} onLogout={() => {}} />
      </MemoryRouter>,
    )
    expect(
      await screen.findByRole('heading', { name: 'Backup Verification' }, { timeout: 5000 }),
    ).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Back up now' })).toBeInTheDocument()
    expect(screen.getAllByText('Encrypted').length).toBeGreaterThan(0)
    expect(screen.getAllByText('Not encrypted').length).toBeGreaterThan(0)
    expect(screen.getByText(/private key held offline by the Principal or IT/)).toBeInTheDocument()
  })

  it('records a successful run for either role, audit-logged', async () => {
    const before = db().backupLogs.length
    await recordBackupNow(ADMIN)
    await recordBackupNow(STAFF)
    expect(db().backupLogs.length).toBe(before + 2)
    expect(db().backupLogs.at(-1)).toMatchObject({
      status: 'ok',
      verifiedByUserId: null,
      encrypted: true,
    })
    expect(
      getRecordedAuditEntries().map((e) => [e.userId, e.actionType, e.targetRecord?.type]),
    ).toEqual([
      ['user-admin-01', 'create', 'backup'],
      ['user-staff-01', 'create', 'backup'],
    ])
  })

  it.each([ADMIN, STAFF])('reads encryption status for $role in API mode', async (viewer) => {
    const fingerprint = '7a6e1d449ba3bc243e1f73c4d2a6ed09'
    const latest = {
      id: '2',
      lastRun: '2026-11-29T16:00:00+08:00',
      fileSizeBytes: 1,
      status: 'ok',
      verifiedByUserId: null,
      encrypted: true,
      keyFingerprint: fingerprint,
    }
    stubApi((path) => {
      if (path === '/api/backups/status')
        return ok({
          latest,
          needsVerification: true,
          history: [
            latest,
            {
              ...latest,
              id: '1',
              lastRun: '2026-11-28T16:00:00+08:00',
              encrypted: false,
              keyFingerprint: null,
            },
          ],
          backupKeyInstalled: false,
          verifiedByName: null,
        })
      if (path === '/api/backups/locations') return ok({ locations: [] })
    })
    startApiSession(viewer)
    render(
      <MemoryRouter initialEntries={['/backup']}>
        <AppRoutes user={viewer} onLogout={() => {}} />
      </MemoryRouter>,
    )
    expect(await screen.findByText(/Add the backup key first/)).toBeInTheDocument()
    expect(screen.getAllByText('Encrypted')).toHaveLength(2)
    expect(screen.getByText('Not encrypted')).toBeInTheDocument()
    expect(screen.getByText(fingerprint)).toBeInTheDocument()
  })

  it('warns before the first run when the public key is missing', async () => {
    stubApi((path) => {
      if (path === '/api/backups/status')
        return ok({
          latest: null,
          history: [],
          needsVerification: false,
          backupKeyInstalled: false,
        })
      if (path === '/api/backups/locations') return ok({ locations: [] })
    })
    startApiSession(STAFF)
    renderWithRouter(<BackupStatusPage />)
    expect(await screen.findByText('No backups recorded yet')).toBeInTheDocument()
    expect(screen.getByText(/Add the backup key first/)).toBeInTheDocument()
  })
})

describe('stale-backup alert (BK-2, D5)', () => {
  it('is quiet while the last success is recent, and warns when it is old, failed, or missing', async () => {
    expect((await summary()).backupAlert).toBeNull()
    // Only one successful run, 3 days ago: older than 48 hours.
    const ago = (ms: number) => new Date(Date.now() - ms).toISOString()
    db().backupLogs = [
      {
        lastRun: ago(3 * 86_400_000),
        fileSizeBytes: 18_000_000,
        status: 'ok',
        verifiedByUserId: null,
      },
    ]
    // The warning reads the newest success on an enabled backup location (ADR-052).
    for (const location of db().frontendOnly.backupLocations)
      location.lastBackupAt = ago(3 * 86_400_000)
    expect((await summary()).backupAlert).toMatchObject({ kind: 'stale', staleAfterHours: 48 })
    db().backupLogs.push({
      lastRun: ago(60_000),
      fileSizeBytes: 0,
      status: 'failed',
      verifiedByUserId: null,
    })
    expect((await summary()).backupAlert?.kind).toBe('failed')
    db().backupLogs = []
    for (const location of db().frontendOnly.backupLocations)
      Object.assign(location, { lastBackupAt: null, lastResult: null })
    expect((await summary()).backupAlert?.kind).toBe('never')
  })
})

describe('automatic backup schedule (ADR-098)', () => {
  const ago = (ms: number) => new Date(Date.now() - ms).toISOString()

  it('shows the next backup on the Dashboard, or a warning when the scheduler is not running', async () => {
    const base = await summary()
    // The chip compares with the real date, not the mock's pinned one.
    const nextAt = `${todayISO()}T16:00:00+08:00`
    const running = {
      ...base,
      backupSchedule: { nextAt, missed: false, schedulerRunning: true, schedulerLastSeenAt: null },
    }
    const { unmount } = render(
      <MemoryRouter>
        <NextBackupChip summary={running} />
        <AttentionChips summary={running} canNavigate group="now" />
      </MemoryRouter>,
    )
    expect(screen.getByRole('link', { name: /^Next backup 4:00 PM$/ })).toHaveAttribute(
      'href',
      '/backup',
    )
    expect(screen.queryByText('Automatic backups are not running')).toBeNull()
    unmount()
    const tomorrow = render(
      <MemoryRouter>
        <NextBackupChip
          summary={{
            ...running,
            backupSchedule: {
              ...running.backupSchedule,
              nextAt: `${addDays(todayISO(), 1)}T16:00:00+08:00`,
            },
          }}
        />
      </MemoryRouter>,
    )
    expect(screen.getByRole('link', { name: 'Next backup tomorrow 4:00 PM' })).toBeVisible()
    tomorrow.unmount()

    const stopped = {
      ...base,
      backupSchedule: { nextAt, missed: true, schedulerRunning: false, schedulerLastSeenAt: null },
      laggingBackupLocations: [
        { label: 'External drive', lastSuccessAt: '2026-11-10T09:00:00+08:00' },
      ],
    }
    render(
      <MemoryRouter>
        <NextBackupChip summary={stopped} />
        <AttentionChips summary={stopped} canNavigate group="now" />
      </MemoryRouter>,
    )
    expect(screen.queryByRole('link', { name: /^Next backup/ })).toBeNull()
    expect(screen.getByRole('link', { name: 'Automatic backups are not running' })).toBeVisible()
    expect(
      screen.getByRole('link', { name: 'External drive: no backup since Nov 10, 2026' }),
    ).toBeVisible()
  })

  it('names a backup location that has missed backups, and shows the next automatic backup', async () => {
    const [first, ...others] = db().frontendOnly.backupLocations
    Object.assign(first, { enabled: true, lastBackupAt: ago(3 * 86_400_000), lastResult: 'ok' })
    for (const location of others)
      Object.assign(location, { lastBackupAt: ago(60_000), lastResult: 'ok' })
    render(
      <MemoryRouter initialEntries={['/backup']}>
        <AppRoutes user={STAFF} onLogout={() => {}} />
      </MemoryRouter>,
    )
    expect(
      await screen.findByText(/^No successful backup here since/, {}, { timeout: 5000 }),
    ).toHaveTextContent('Connect this drive, then choose Back up now.')
    expect(screen.getByText(/^Next automatic backup: .* 4:00 PM/)).toBeVisible()
  })
})

describe('verifying a backup', () => {
  it('refuses a failed run (Q10)', async () => {
    db().backupLogs.push({
      lastRun: new Date().toISOString(),
      fileSizeBytes: 0,
      status: 'failed',
      verifiedByUserId: null,
    })
    await expect(verifyLatestBackup()).rejects.toThrow('cannot be verified')
    expect(db().backupLogs.at(-1)?.verifiedByUserId).toBeNull()
  })
})

describe('no password re-entry (Zean, Sunday, October 25, 2026)', () => {
  it('disables an account at once, with no password dialog', async () => {
    const user = userEvent.setup()
    renderWithRouter(<UserListPage viewer={ADMIN} />)
    await user.click(await screen.findByRole('button', { name: 'More actions for Jennesse Baas' }))
    await user.click(screen.getByRole('menuitem', { name: 'Disable' }))
    expect(await screen.findByText("Jennesse Baas's account disabled")).toBeInTheDocument()
    expect(screen.queryByRole('dialog', { name: "Confirm it's you" })).not.toBeInTheDocument()
    expect(getRecordedAuditEntries().map((e) => e.actionType)).toEqual(['update'])
  })
})

describe('no default role on Add User (AC-4)', () => {
  it('starts with no role and requires one', async () => {
    const user = userEvent.setup()
    renderWithRouter(<UserFormPage viewer={ADMIN} />)
    await screen.findByRole('heading', { level: 1, name: 'Add User' })
    expect(screen.getByLabelText(/^role/i)).toHaveTextContent('Select a role')
    await user.type(screen.getByLabelText(/full name/i), 'New Nurse')
    await user.type(screen.getByLabelText(/username/i), 'new.nurse')
    await user.type(screen.getByLabelText(/temporary password/i), 'temp-pass-123')
    await user.click(screen.getByRole('button', { name: 'Create User' }))
    expect(screen.getByText('Choose a role.')).toBeInTheDocument()
    expect(getRecordedAuditEntries()).toEqual([])
    // The picture hint no longer says "mock".
    expect(screen.queryByText(/mock/i)).not.toBeInTheDocument()
  })
})

describe('lockouts are audit-logged (Zean, Friday, October 23, 2026)', () => {
  it('logs the fifth wrong sign-in against the account, never a single miss or the password', async () => {
    const { authenticateMockUser } = await import('../../lib/mock-db')
    for (let i = 0; i < 4; i += 1)
      await expect(authenticateMockUser('demo.nurse', `wrong-${i}`)).rejects.toMatchObject({
        reason: 'invalid_credentials',
      })
    expect(getRecordedAuditEntries()).toEqual([])
    await expect(authenticateMockUser('demo.nurse', 'wrong-4')).rejects.toMatchObject({
      reason: 'locked',
    })
    expect(getRecordedAuditEntries()).toEqual([
      expect.objectContaining({
        userId: STAFF.id,
        actionType: 'login',
        targetRecord: { type: 'user', id: STAFF.id },
        summary: 'Account locked for 5 minutes after 5 wrong passwords (sign-in)',
      }),
    ])
    expect(JSON.stringify(getRecordedAuditEntries())).not.toContain('wrong-4')
  })
})

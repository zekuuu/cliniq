import { fireEvent, render, screen, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from '../../lib/api/client'
import * as data from '../../lib/data'
import { getRecordedAuditEntries, resetMockDb, type SessionUser } from '../../lib/mock-db'
import { findToast } from '../../test/findToast'
import type { HolidaySyncResult, HolidaySyncStatus } from '../../types/dashboard'
import { SettingsPage } from './SettingsPage'

// The real mock by default; a test swaps in a status or a failure when it needs one.
vi.mock('../../lib/data', async (importOriginal) => {
  const data = await importOriginal<typeof import('../../lib/data')>()
  return {
    ...data,
    getHolidaySyncStatus: vi.fn(data.getHolidaySyncStatus),
    syncHolidaysNow: vi.fn(data.syncHolidaysNow),
  }
})

const STAFF: SessionUser = { id: 'user-staff-01', name: 'Jennesse Baas', role: 'staff' }
const ADMIN: SessionUser = { id: 'user-admin-01', name: 'Principal', role: 'admin' }

const STATUS: HolidaySyncStatus = {
  sourceSet: true,
  sourceName: 'Holiday list from the CLINIQ project (dates from the Official Gazette)',
  sourceLabel: 'Official Gazette (bundled list)',
  lastSyncedAt: '2026-11-01T07:00:00+08:00',
  years: [2026, 2027],
  holidayCount: 40,
  lastFailure: null,
  nextAutomaticAt: '2026-12-01T07:00:00+08:00',
  schedulerRunning: true,
}

async function section(viewer: SessionUser = STAFF) {
  render(<SettingsPage viewer={viewer} />)
  const heading = await screen.findByRole('heading', { name: 'Holidays' })
  const card = heading.parentElement as HTMLElement
  await within(card).findByText('Last synced')
  return card
}

const button = () => screen.getByRole('button', { name: /Sync holidays now|Syncing|Synced/ })

describe('Settings, Holidays (ADR-102)', () => {
  beforeEach(() => {
    resetMockDb()
    vi.mocked(data.getHolidaySyncStatus).mockClear()
    vi.mocked(data.syncHolidaysNow).mockClear()
  })

  it('shows the last sync, the source in plain words, the years and count, and the automatic sync', async () => {
    vi.mocked(data.getHolidaySyncStatus).mockResolvedValueOnce(STATUS)
    const card = await section()
    expect(card).toHaveTextContent('Last synced')
    expect(card).toHaveTextContent(
      'Holiday list from the CLINIQ project (dates from the Official Gazette) · Official Gazette (bundled list)',
    )
    expect(card).toHaveTextContent('2026–2027 · 40 holidays')
    expect(card).toHaveTextContent(
      'Automatic sync: checks every hour from 7:00 to 17:00 and fetches when the list is 30 days old.',
    )
    expect(card).toHaveTextContent('Next automatic fetch:')
    expect(card.textContent).not.toMatch(/https?:|githubusercontent/)
  })

  it('syncs for Staff with the busy state on the button, then the success toast and an audit entry', async () => {
    await section()
    fireEvent.click(button())
    expect(button()).toHaveTextContent('Syncing…')
    expect(button()).toBeDisabled()
    expect(await findToast('Holidays are already up to date.')).toBeInTheDocument()
    expect(getRecordedAuditEntries().at(-1)).toMatchObject({
      actionType: 'update',
      targetRecord: { type: 'holiday-sync' },
      summary: 'Synced holidays from Settings: 0 new, 0 changed',
    })
  })

  it('names the counts when something changed', async () => {
    vi.mocked(data.syncHolidaysNow).mockResolvedValueOnce({
      new: 2,
      changed: 1,
      status: STATUS,
    } satisfies HolidaySyncResult)
    await section()
    fireEvent.click(button())
    expect(await findToast('Holidays updated. 2 new, 1 changed.')).toBeInTheDocument()
  })

  it('shows the server’s plain error, keeps the saved status, and then shows the failed attempt', async () => {
    vi.mocked(data.getHolidaySyncStatus)
      .mockResolvedValueOnce(STATUS)
      .mockResolvedValueOnce({
        ...STATUS,
        lastFailure: {
          at: '2026-11-10T09:00:00+08:00',
          reason: 'could not reach the holiday source',
        },
      })
    vi.mocked(data.syncHolidaysNow).mockRejectedValueOnce(
      new ApiError(409, {
        code: 'rule_violated',
        rule: 'holiday_sync_failed',
        message: 'Could not reach the holiday source. The saved list is unchanged.',
      }),
    )
    const card = await section()
    fireEvent.click(button())
    expect(
      await findToast('Could not reach the holiday source. The saved list is unchanged.'),
    ).toBeInTheDocument()
    expect(
      await within(card).findByText(/failed: could not reach the holiday source\./),
    ).toBeVisible()
    expect(card).toHaveTextContent('2026–2027 · 40 holidays')
    expect(button()).toHaveTextContent('Sync holidays now')
  })

  it('says the 30-second limit in the server’s words', async () => {
    vi.mocked(data.syncHolidaysNow).mockRejectedValueOnce(
      new ApiError(429, {
        code: 'too_many_requests',
        message: 'Wait 30 seconds before syncing the holidays again.',
      }),
    )
    await section()
    fireEvent.click(button())
    expect(
      await findToast('Wait 30 seconds before syncing the holidays again.'),
    ).toBeInTheDocument()
  })

  it('gives the Admin the same button (both roles, like running a backup)', async () => {
    await section(ADMIN)
    expect(
      screen.getByText(/You can change the automatic backup and sync the holidays\./),
    ).toBeVisible()
    fireEvent.click(button())
    expect(await findToast('Holidays are already up to date.')).toBeInTheDocument()
  })

  it('disables the button with the reason when no source is set', async () => {
    vi.mocked(data.getHolidaySyncStatus).mockResolvedValueOnce({
      ...STATUS,
      sourceSet: false,
      nextAutomaticAt: null,
    })
    await section()
    expect(button()).toBeDisabled()
    expect(button()).toHaveAccessibleDescription('Automatic sync is off: no holiday source is set.')
  })

  it('warns when the scheduler is not running', async () => {
    vi.mocked(data.getHolidaySyncStatus).mockResolvedValueOnce({
      ...STATUS,
      schedulerRunning: false,
    })
    const card = await section()
    expect(within(card).getByRole('status')).toHaveTextContent(
      'Automatic sync is not running on this computer. Ask whoever set up CLINIQ to check the scheduler.',
    )
    expect(card).not.toHaveTextContent('Next automatic fetch')
  })
})

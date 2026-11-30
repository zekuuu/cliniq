import { selectOption } from '../test/selectOption'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it } from 'vitest'
import { todayISO } from '../lib/dates'
import { dispositionLabel } from '../lib/dispositions'
import {
  ExtraComplaintsError,
  getDashboardSummary,
  getMonthlyReport,
  getPersonnelTypes,
  getRecordedAuditEntries,
  listBackupLocations,
  listIncidents,
  recordBackupNow,
  recordVisit,
  resetMockDb,
  saveBackupLocation,
  saveIncidentStageOne,
  setBackupLocationEnabled,
  NoBackupLocationError,
  type SessionUser,
} from '../lib/mock-db'
import { db, migratePersistedState, type Saved } from '../lib/mock-db/store'
import { resolveSeed, seed } from '../lib/mock-db/seed'
import { renderWithRouter } from '../test/renderWithRouter'
import { BackupStatusPage } from './backup/BackupStatusPage'
import { PeSportsReferralPage } from './clinic-visits/PeSportsReferralPage'
import { VisitDetailPage } from './clinic-visits/VisitDetailPage'

const STAFF: SessionUser = { id: 'user-staff-01', name: 'Jennesse Baas', role: 'staff' }
const ADMIN: SessionUser = { id: 'user-admin-01', name: 'Principal', role: 'admin' }

/** Decisions sheet, Part 6: staff wording, extra complaints and backup locations (ADR-052, ADR-053). */
describe('Staff wording, extra complaints and backup locations', () => {
  beforeEach(() => resetMockDb())

  it('marks the PE referral starting wording "to be confirmed" on screen, never on paper', async () => {
    renderWithRouter(<PeSportsReferralPage />)
    const note = await screen.findByText(/^Starting wording, to be confirmed/)
    expect(note).toHaveClass('print:hidden')
  })

  it('counts a visit with 2 extra tags once in the reports and shows the tags on Visit Details', async () => {
    const month = todayISO().slice(0, 7)
    const before = (await getMonthlyReport(month)).complaintCounts
    const total = (rows: typeof before) => rows.reduce((sum, row) => sum + row.count, 0)
    const { visit } = await recordVisit({
      studentId: 'student-0001',
      complaint: 'Fever',
      extraComplaints: ['Headache', 'Chills', 'fever'],
      treatment: '',
      disposition: 'returned_to_class',
      followUp: null,
    })
    // The main complaint is never repeated as a tag.
    expect(visit.extraComplaints).toEqual(['Headache', 'Chills'])
    const after = (await getMonthlyReport(month)).complaintCounts
    expect(total(after)).toBe(total(before) + 1)
    expect(after.find((row) => row.complaint === 'Headache')?.count ?? 0).toBe(
      before.find((row) => row.complaint === 'Headache')?.count ?? 0,
    )

    renderWithRouter(<VisitDetailPage visitId={visit.id} />)
    expect(await screen.findByRole('heading', { name: 'Other symptoms' })).toBeInTheDocument()
    expect(screen.getByText('Headache, Chills')).toBeInTheDocument()
  })

  it('refuses a fourth extra complaint with a clear message', async () => {
    await expect(
      recordVisit({
        studentId: 'student-0001',
        complaint: 'Fever',
        extraComplaints: ['Headache', 'Chills', 'Dizziness', 'Toothache'],
        treatment: '',
        disposition: 'returned_to_class',
        followUp: null,
      }),
    ).rejects.toBeInstanceOf(ExtraComplaintsError)
    await expect(
      recordVisit({
        studentId: 'student-0001',
        complaint: 'Fever',
        extraComplaints: ['Headache', 'Chills', 'Dizziness', 'Toothache'],
        treatment: '',
        disposition: 'returned_to_class',
        followUp: null,
      }),
    ).rejects.toThrow('Add at most 3 extra complaints.')
  })

  it('stops the field at 3 extra complaints and says so', async () => {
    const { ExtraComplaintsField } = await import('./clinic-visits/ExtraComplaintsField')
    renderWithRouter(
      <ExtraComplaintsField
        value={['Headache', 'Chills', 'Dizziness']}
        onChange={() => {}}
        main="Fever"
        suggestions={['Toothache']}
      />,
    )
    // A dropdown like the Complaint field (Zean, November 5, 2026): full, it's disabled and says why.
    expect(screen.getByRole('button', { name: /^Other symptoms/ })).toBeDisabled()
    expect(
      screen.getByText('Up to 3. Remove one to add another. Reports count only the symptom above.'),
    ).toBeInTheDocument()
  })

  it('adds a picked suggestion with Add, and a typed one through Other', async () => {
    const user = userEvent.setup()
    const { ExtraComplaintsField } = await import('./clinic-visits/ExtraComplaintsField')
    let value: string[] = []
    const { rerender } = renderWithRouter(
      <ExtraComplaintsField
        value={value}
        onChange={(next) => (value = next)}
        main="Fever"
        suggestions={['Toothache', 'Fever']}
      />,
    )
    await selectOption(user, screen.getByRole('button', { name: /^Other symptoms/ }), 'Toothache')
    expect(value).toEqual([])
    await user.click(screen.getByRole('button', { name: 'Add' }))
    expect(value).toEqual(['Toothache'])
    rerender(
      <ExtraComplaintsField
        value={value}
        onChange={(next) => (value = next)}
        main="Fever"
        suggestions={['Toothache', 'Fever']}
      />,
    )
    await selectOption(
      user,
      screen.getByRole('button', { name: /^Other symptoms/ }),
      'Other (type your own)',
    )
    await user.type(screen.getByLabelText(/^Specify other symptom/), 'Rash{Enter}')
    expect(value).toEqual(['Toothache', 'Rash'])
  })

  it('offers the staff type "Other", also in a saved copy that lacked it', async () => {
    expect(await getPersonnelTypes()).toEqual([
      'Teacher',
      'Non-teaching staff',
      'Utility worker',
      'Other',
    ])
    const state = resolveSeed(seed, todayISO())
    state.config.personnelTypes = ['Teacher', 'Non-teaching staff', 'Utility worker']
    const migrated = migratePersistedState({ state, seedAuditLength: 0 } as Saved)
    expect(migrated.state.config.personnelTypes).toContain('Other')
  })

  it('says "Returned to work" for a staff visit and "Returned to class" for a student', async () => {
    expect(dispositionLabel('returned_to_class', 'personnel')).toBe('Returned to work')
    expect(dispositionLabel('returned_to_class', 'student')).toBe('Returned to class')
    expect(dispositionLabel('sent_home', 'personnel')).toBe('Sent home')
    const { visit } = await recordVisit({
      personnelId: 'personnel-0001',
      complaint: 'Fever',
      treatment: '',
      disposition: 'returned_to_class',
      followUp: null,
    })
    expect(visit.disposition).toBe('returned_to_class')
    renderWithRouter(<VisitDetailPage visitId={visit.id} />)
    expect(await screen.findByText('Returned to work')).toBeInTheDocument()
  })

  it("matches the Admin's incident total to the Admin's Incident Log, while the clinician's counts staff too", async () => {
    await saveIncidentStageOne({ personnelId: 'personnel-0001', complaint: 'Fainting' })
    const range = { preset: 'all' as const, from: '2000-01-01', to: todayISO() }
    const admin = await getDashboardSummary({ range }, ADMIN)
    const staff = await getDashboardSummary({ range }, STAFF)
    expect(admin.counts.incidents).toBe((await listIncidents(range, ADMIN)).length)
    expect(staff.counts.incidents).toBe((await listIncidents(range, STAFF)).length)
    expect(staff.counts.incidents).toBe(admin.counts.incidents + staff.counts.split.incidents.staff)
    expect(staff.counts.split.incidents.staff).toBeGreaterThan(0)
  })

  // A location is never edited (professor's consultation, November 6, 2026): add a new one, disable the old.
  it('adds and disables a backup location, each audited, never edits or deletes it, and backs up to each enabled one', async () => {
    const added = await saveBackupLocation({ label: 'USB stick', path: 'F:\\' }, { actor: STAFF })
    await setBackupLocationEnabled(added.id, false, STAFF)
    // ADR-101: the Admin reads the list but cannot add or enable a location.
    await expect(
      saveBackupLocation({ label: 'Admin USB', path: 'G:\\' }, { actor: ADMIN }),
    ).rejects.toThrow("You don't have access to this.")
    await expect(setBackupLocationEnabled(added.id, true, ADMIN)).rejects.toThrow(
      "You don't have access to this.",
    )
    const entries = getRecordedAuditEntries().filter(
      (entry) => entry.targetRecord?.type === 'backup-location',
    )
    expect(entries.map((entry) => [entry.actionType, entry.summary])).toEqual([
      ['create', undefined],
      ['update', 'Disabled'],
    ])
    const { locations } = await listBackupLocations()
    expect(locations.find((location) => location.id === added.id)).toMatchObject({
      label: 'USB stick',
      enabled: false,
    })
    expect('deleteBackupLocation' in (await import('../lib/mock-db'))).toBe(false)

    await recordBackupNow(STAFF)
    const after = (await listBackupLocations()).locations
    for (const location of after.filter((l) => l.enabled))
      expect(location).toMatchObject({
        lastResult: 'ok',
        lastBackupAt: expect.stringContaining(todayISO()),
      })
    expect(after.find((location) => location.id === added.id)?.lastBackupAt).toBeNull()
  })

  it('chooses the location from a drive and a folder, never a typed path (Zean, November 5, 2026)', async () => {
    const user = userEvent.setup()
    renderWithRouter(<BackupStatusPage />)
    await user.click(await screen.findByRole('button', { name: 'Add location' }))
    expect(screen.queryByRole('textbox', { name: /path/i })).not.toBeInTheDocument()
    await user.type(screen.getByRole('combobox', { name: /Label/ }), 'Blue USB')
    await user.click(await screen.findByRole('radio', { name: /USB Drive \(E:\)/ }))
    await user.click(await screen.findByRole('button', { name: 'Backups' }))
    expect(screen.getByText('E:\\Backups\\.cliniq')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Save location' }))
    await screen.findByText('E:\\Backups')
    expect((await listBackupLocations()).locations.at(-1)).toMatchObject({
      label: 'Blue USB',
      path: 'E:\\Backups',
    })
  })

  it('warns when no location is enabled, and refuses to back up', async () => {
    // The screen and the data layer no longer allow disabling the last location (review round 2, R32), so this state is set directly, as an old saved copy could hold it.
    for (const location of db().frontendOnly.backupLocations) location.enabled = false
    await expect(recordBackupNow(STAFF)).rejects.toBeInstanceOf(NoBackupLocationError)
    renderWithRouter(<BackupStatusPage />)
    expect(await screen.findByText(/^No backup location is enabled/)).toHaveAttribute(
      'role',
      'alert',
    )
  })
})

import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { DeveloperConsole } from './DeveloperConsole'
import { developerRequest } from './developerApi'
import { mockDeveloperRequest } from './developerMock'

vi.mock('./developerApi', async (importOriginal) => {
  const actual = await importOriginal<typeof import('./developerApi')>()
  const { mockDeveloperRequest } = await import('./developerMock')
  return {
    ...actual,
    developerRequest: vi.fn((path: string, method = 'GET', body?: object) =>
      mockDeveloperRequest(path, method, body),
    ),
    mockConsole: true,
  }
})

beforeEach(() => window.history.replaceState(null, '', '/'))

/** The sidebar and the small-screen bar both link each section; either one opens it. */
async function openSection(name: string) {
  const user = userEvent.setup()
  await user.click((await screen.findAllByRole('link', { name }))[0])
  return user
}

it('keeps the section in the address so a reload returns to it', async () => {
  render(<DeveloperConsole />)
  await openSection('Diagnostics')
  expect(window.location.hash).toBe('#diagnostics')
  expect(await screen.findByRole('heading', { name: 'Diagnostics', level: 1 })).toBeVisible()
})

it('runs a command only after the exact phrase is typed, with a separate migration login', async () => {
  render(<DeveloperConsole />)
  const user = await openSection('Commands')
  const card = (await screen.findByRole('heading', { name: /^Apply database updates/ })).closest(
    'li',
  )!
  await user.click(within(card).getByRole('button', { name: 'Run' }))
  const dialog = screen.getByRole('dialog')
  expect(within(dialog).getByText('2026_12_18_000000_sample_change')).toBeVisible()
  await user.type(within(dialog).getByLabelText(/Migration account username/), 'fixture_migrator')
  await user.type(within(dialog).getByLabelText(/Migration account password/), 'fixture-secret')
  const run = within(dialog).getByRole('button', { name: 'Run' })
  await user.type(within(dialog).getByLabelText('Confirmation'), 'migrate database')
  expect(run).toBeDisabled()
  await user.clear(within(dialog).getByLabelText('Confirmation'))
  await user.type(within(dialog).getByLabelText('Confirmation'), 'MIGRATE DATABASE')
  await user.click(run)
  expect(developerRequest).toHaveBeenCalledWith('commands/apply-migrations', 'POST', {
    username: 'fixture_migrator',
    password: 'fixture-secret',
    confirmation: 'MIGRATE DATABASE',
    approvedMigrations: ['2026_12_18_000000_sample_change'],
  })
  expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  expect(
    await screen.findByRole('heading', { name: 'Apply database updates', level: 3 }),
  ).toBeVisible()
})

it('offers only the account actions that apply and shows the security state', async () => {
  render(<DeveloperConsole />)
  const user = await openSection('Accounts')
  const row = (await screen.findByText('Sample Clinician')).closest('tr')!
  expect(within(row).getByText('Locked')).toBeVisible()
  expect(within(row).getByText('No authenticator')).toBeVisible()
  await user.click(within(row).getByRole('button', { name: 'More actions for Sample Clinician' }))
  expect(screen.getByRole('menuitem', { name: /Unlock/ })).toBeVisible()
  expect(screen.queryByRole('menuitem', { name: /Reset authenticator/ })).not.toBeInTheDocument()
  expect(screen.queryByRole('menuitem', { name: /Enable account/ })).not.toBeInTheDocument()
  await user.click(screen.getByRole('menuitem', { name: /Unlock/ }))
  expect(within(screen.getByRole('dialog')).getByText('UNLOCK ACCOUNT 1')).toBeVisible()
})

it('uses the local archive path when backup history is unavailable', async () => {
  vi.mocked(developerRequest).mockImplementation((path, method, body) =>
    path === 'restore/archives'
      ? (Promise.resolve({ data: [], historyAvailable: false }) as ReturnType<
          typeof developerRequest
        >)
      : (mockDeveloperRequest(path, method ?? 'GET', body) as ReturnType<typeof developerRequest>),
  )
  try {
    render(<DeveloperConsole />)
    const user = await openSection('Backup & restore')
    await screen.findByText(/Backup history is unavailable/)
    const archive = 'E:\\cliniq-2026-12-18_at_16-00.zip.enc'
    await user.click(screen.getByRole('radio', { name: /Check backup key/ }))
    // Both paths are chosen by browsing this PC's folders, not typed.
    await user.click(screen.getAllByRole('button', { name: 'Browse' })[0])
    await user.click(await screen.findByRole('button', { name: 'Drive E:' }))
    await user.click(
      await screen.findByRole('button', { name: /cliniq-2026-12-18_at_16-00\.zip\.enc/ }),
    )
    await user.click(screen.getByRole('button', { name: 'Use this file' }))
    await user.click(screen.getByRole('button', { name: 'Browse' }))
    await user.click(await screen.findByRole('button', { name: 'Drive E:' }))
    await user.click(await screen.findByRole('button', { name: /backup-private\.key/ }))
    await user.click(screen.getByRole('button', { name: 'Use this file' }))
    await user.click(screen.getByRole('button', { name: 'Review and confirm' }))
    const dialog = screen.getByRole('dialog')
    await user.type(
      within(dialog).getByLabelText('Confirmation'),
      'CHECK KEY cliniq-2026-12-18_at_16-00',
    )
    await user.click(within(dialog).getByRole('button', { name: 'Start' }))
    expect(developerRequest).toHaveBeenCalledWith(
      'restore/jobs',
      'POST',
      expect.objectContaining({
        archivePath: archive,
        mode: 'key-check',
        keyPath: 'E:\\backup-private.key',
        confirmation: 'CHECK KEY cliniq-2026-12-18_at_16-00',
      }),
    )
    const request = vi
      .mocked(developerRequest)
      .mock.calls.find(([path, method]) => path === 'restore/jobs' && method === 'POST')
    expect(request?.[2]).not.toHaveProperty('backupId')
  } finally {
    vi.mocked(developerRequest).mockImplementation(
      (path, method = 'GET', body) =>
        mockDeveloperRequest(path, method, body) as ReturnType<typeof developerRequest>,
    )
  }
})

it('opens a read-only view with a warning banner, shows the masked LRN and ends the view', async () => {
  render(<DeveloperConsole />)
  const user = await openSection('View as')
  await user.click(await screen.findByRole('button', { name: /Account/ }))
  await user.click(await screen.findByRole('option', { name: /Sample Clinician/ }))
  await user.click(screen.getByRole('button', { name: 'Start read-only view' }))
  expect(await screen.findByText(/Viewing as Sample Clinician/)).toBeVisible()
  await user.click(screen.getByRole('button', { name: 'Open records' }))
  await user.click(await screen.findByRole('button', { name: /^Open$/ }))
  expect(await screen.findByText('●●●●●●●●1234')).toBeVisible()
  await user.click(screen.getByRole('button', { name: 'End View as' }))
  await screen.findByRole('button', { name: 'Start read-only view' })
  expect(screen.queryByText('●●●●●●●●1234')).not.toBeInTheDocument()
  expect(screen.queryByText(/Viewing as Sample Clinician/)).not.toBeInTheDocument()
})

it('sorts accounts from the table header and pages the list', async () => {
  render(<DeveloperConsole />)
  const user = await openSection('Accounts')
  await screen.findByText('Sample Clinician')
  const firstName = () => screen.getAllByRole('row')[1].textContent ?? ''
  expect(firstName()).toContain('Sample Clinician')
  await user.click(screen.getByRole('button', { name: 'Sort by Name' }))
  await user.click(screen.getByRole('button', { name: /Sort by Name, currently ascending/ }))
  expect(firstName()).toContain('Sample Principal')
  expect(screen.getByLabelText('Page number')).toHaveValue('1')
})

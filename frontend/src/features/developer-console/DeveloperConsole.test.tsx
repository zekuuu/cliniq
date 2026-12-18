import { render, screen } from '@testing-library/react'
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

it('requires a separate migration login and clears the password after submission', async () => {
  const user = userEvent.setup()
  render(<DeveloperConsole />)
  await user.click(await screen.findByRole('button', { name: 'Commands' }))
  await screen.findByRole('option', { name: 'Apply pending migrations' })
  await user.selectOptions(screen.getByRole('combobox', { name: 'Command' }), 'apply-migrations')
  await user.type(screen.getByLabelText(/Migration account username/), 'fixture_migrator')
  const password = screen.getByLabelText(/Migration account password/)
  await user.type(password, 'fixture-secret')
  await user.type(screen.getByLabelText(/Type MIGRATE DATABASE/), 'MIGRATE DATABASE')
  await user.click(screen.getByRole('button', { name: 'Run command' }))
  expect(developerRequest).toHaveBeenCalledWith('commands/apply-migrations', 'POST', {
    username: 'fixture_migrator',
    password: 'fixture-secret',
    confirmation: 'MIGRATE DATABASE',
    approvedMigrations: [],
  })
  expect(password).toHaveValue('')
})

it('uses the local archive path when backup history is unavailable', async () => {
  const user = userEvent.setup()
  vi.mocked(developerRequest).mockImplementation((path, method, body) =>
    path === 'restore/archives'
      ? (Promise.resolve({ data: [], historyAvailable: false }) as ReturnType<
          typeof developerRequest
        >)
      : (mockDeveloperRequest(path, method ?? 'GET', body) as ReturnType<typeof developerRequest>),
  )
  try {
    render(<DeveloperConsole />)
    await user.click(await screen.findByRole('button', { name: 'Restore' }))
    await screen.findByText(/Backup history is unavailable/)
    const archive = 'E:\\backups\\cliniq-2026-12-18_at_16-00.zip.enc'
    await user.type(screen.getByLabelText(/Encrypted archive path/), archive)
    await user.selectOptions(screen.getByLabelText('Operation'), 'key-check')
    await user.type(screen.getByLabelText(/Offline backup key path/), 'E:\\fixture.key')
    await user.type(screen.getByLabelText(/Confirmation/), 'CHECK KEY cliniq-2026-12-18_at_16-00')
    await user.click(screen.getByRole('button', { name: 'Start operation' }))
    expect(developerRequest).toHaveBeenCalledWith(
      'restore/jobs',
      'POST',
      expect.objectContaining({
        archivePath: archive,
        mode: 'key-check',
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

it('opens a synthetic read-only view, displays the masked LRN and ends the view', async () => {
  const user = userEvent.setup()
  render(<DeveloperConsole />)
  await screen.findByText('Signed in as Developer. Developer activity is audited.')
  await user.click(screen.getByRole('button', { name: /^View as$/ }))
  await screen.findByRole('option', { name: 'Sample Clinician' })
  await user.selectOptions(screen.getByRole('combobox', { name: 'Account' }), '1')
  await user.click(screen.getByRole('button', { name: 'Start read-only view' }))
  await screen.findByText('Read-only View as is active. End View as before making changes.')
  await user.click(screen.getByRole('button', { name: 'Open records' }))
  await user.click(await screen.findByRole('button', { name: /^Open$/ }))
  expect(await screen.findByText('●●●●●●●●1234')).toBeVisible()
  await user.click(screen.getByRole('button', { name: 'End View as' }))
  await screen.findByRole('button', { name: 'Start read-only view' })
  expect(screen.queryByText('●●●●●●●●1234')).not.toBeInTheDocument()
})

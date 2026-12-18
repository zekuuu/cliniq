import { useState, type FormEvent } from 'react'
import { Button, Card, CardBody, CardHeader, Input } from '../../components'
import { download, http } from '../../lib/api/client'
import { apiMode } from '../../lib/api/mode'
import { errorMessage } from '../../lib/notify'

interface Row {
  id: number
  time: string
  action: string
  outcome: string
  targetType: string | null
  targetId: string | null
}

interface ActivityPage {
  rows: Row[]
  before: number | null
}

const mockEntries: ActivityPage = {
  rows: [
    {
      id: 1,
      time: '2026-12-16T13:30:00+08:00',
      action: 'technical-status',
      outcome: 'viewed',
      targetType: null,
      targetId: null,
    },
  ],
  before: null,
}

export function DeveloperActivityPanel() {
  const [data, setData] = useState<ActivityPage>()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [action, setAction] = useState('')
  const [outcome, setOutcome] = useState('')
  const [exporting, setExporting] = useState(false)
  const mock = apiMode('AUDIT') === 'mock'
  const base = '/audit/developer-activity'

  async function load(before?: number) {
    setBusy(true)
    setError('')
    try {
      setData(
        mock
          ? mockEntries
          : await http.get<ActivityPage>(base, { query: { before, action, outcome } }),
      )
    } catch (failure) {
      setData(undefined)
      setError(errorMessage(failure, 'Could not open Developer activity.'))
    } finally {
      setBusy(false)
    }
  }

  async function prove(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const code = new FormData(form).get('code')
    form.reset()
    setBusy(true)
    setError('')
    try {
      if (exporting) {
        const blob = mock
          ? new Blob(['Time,Action,Outcome\n2026-12-16T13:30:00+08:00,technical-status,viewed\n'], {
              type: 'text/csv',
            })
          : await download(`${base}/export`, { code, action, outcome })
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = 'cliniq-developer-activity.csv'
        link.click()
        setTimeout(() => URL.revokeObjectURL(url), 1000)
        setExporting(false)
      } else {
        if (!mock) await http.post(`${base}/authorize`, { code })
        await load()
      }
    } catch (failure) {
      setError(errorMessage(failure, 'Could not verify the authenticator code.'))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Card className="print:hidden">
      <CardHeader title="Developer activity" />
      <CardBody className="space-y-4">
        {error && (
          <p role="alert" className="text-sm text-error-text">
            {error}
          </p>
        )}
        {(!data || exporting) && (
          <form className="flex flex-wrap items-end gap-3" onSubmit={prove}>
            <Input
              label="Fresh authenticator code"
              name="code"
              inputMode="numeric"
              autoComplete="one-time-code"
              pattern="[0-9]{6}"
              maxLength={6}
              required
            />
            <Button type="submit" variant="primary" loading={busy}>
              {exporting ? 'Download activity CSV' : 'Open Developer activity'}
            </Button>
            {exporting && <Button onClick={() => setExporting(false)}>Cancel</Button>}
          </form>
        )}
        {data && (
          <>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(event) => {
                event.preventDefault()
                void load()
              }}
            >
              <Input
                label="Action"
                value={action}
                onChange={(event) => setAction(event.target.value)}
              />
              <Input
                label="Outcome"
                value={outcome}
                onChange={(event) => setOutcome(event.target.value)}
              />
              <Button type="submit" loading={busy}>
                Filter
              </Button>
              <Button onClick={() => setExporting(true)}>Export activity</Button>
            </form>
            {data.rows.length ? (
              <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                  <thead>
                    <tr className="border-b border-border">
                      <th className="p-2" scope="col">
                        Time
                      </th>
                      <th className="p-2" scope="col">
                        Action
                      </th>
                      <th className="p-2" scope="col">
                        Outcome
                      </th>
                      <th className="p-2" scope="col">
                        Target
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {data.rows.map((row) => (
                      <tr key={row.id} className="border-b border-border">
                        <td className="p-2">{new Date(row.time).toLocaleString()}</td>
                        <td className="p-2">{row.action.replaceAll('-', ' ')}</td>
                        <td className="p-2">{row.outcome.replaceAll('-', ' ')}</td>
                        <td className="p-2">
                          {[row.targetType, row.targetId].filter(Boolean).join(' ') || '—'}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <p>No developer activity matches these filters.</p>
            )}
            {data.before !== null && (
              <Button onClick={() => void load(data.before ?? undefined)} loading={busy}>
                Older activity
              </Button>
            )}
          </>
        )}
      </CardBody>
    </Card>
  )
}

import { useState, type FormEvent, type ReactNode } from 'react'
import {
  Badge,
  Button,
  Card,
  CardBody,
  CardHeader,
  Icon,
  Input,
  DataTable,
  Modal,
  Pagination,
  Skeleton,
  type BadgeTone,
} from '../../components'
import { cn } from '../../lib/cn'
import type { RestoreJob } from './developerApi'
import { when } from './developerDisplay'
import { isFinished, jobStates } from './developerJobs'
import { useTable } from './developerTable'

export function Panel({
  title,
  description,
  actions,
  children,
}: {
  title: string
  description?: ReactNode
  actions?: ReactNode
  children: ReactNode
}) {
  return (
    <Card>
      <CardHeader title={title} description={description} actions={actions} />
      <CardBody>{children}</CardBody>
    </Card>
  )
}

/** The page heading for each console section. */
export function SectionHeading({ title, description }: { title: string; description: string }) {
  return (
    <div className="mb-5">
      <h1 className="text-2xl font-bold tracking-tight text-text-primary">{title}</h1>
      <p className="mt-1 max-w-3xl text-sm text-text-secondary">{description}</p>
    </div>
  )
}

export function InlineError({ error, onRetry }: { error: string; onRetry?: () => void }) {
  if (!error) return null
  return (
    <div
      role="alert"
      className="mb-4 flex flex-wrap items-start gap-2 rounded-md border border-error/40 bg-error-fill px-3 py-2.5 text-sm text-error-text"
    >
      <Icon name="alertOctagon" size={18} className="mt-0.5 shrink-0" />
      <span className="min-w-0 flex-1">{error}</span>
      {onRetry && (
        <Button size="sm" variant="neutral" icon="refresh" onClick={onRetry}>
          Try again
        </Button>
      )}
    </div>
  )
}

export function Note({
  tone = 'info',
  children,
}: {
  tone?: 'info' | 'warning'
  children: ReactNode
}) {
  return (
    <div
      className={cn(
        'flex items-start gap-2 rounded-md border px-3 py-2.5 text-sm text-text-primary',
        tone === 'warning' ? 'border-warning/50 bg-warning-fill' : 'border-info/30 bg-info-fill',
      )}
    >
      <Icon
        name={tone === 'warning' ? 'alertTriangle' : 'info'}
        size={18}
        className={cn('mt-0.5 shrink-0', tone === 'warning' ? 'text-warning-text' : 'text-info')}
      />
      <div className="min-w-0 flex-1">{children}</div>
    </div>
  )
}

export function LoadingRows({ rows = 3 }: { rows?: number }) {
  return (
    <div className="space-y-3" aria-hidden="true">
      {Array.from({ length: rows }, (_, index) => (
        <Skeleton key={index} className="h-10" />
      ))}
    </div>
  )
}

/** One labelled fact with a status label, as on Status and Diagnostics. */
export function Fact({
  label,
  value,
  tone,
  state,
}: {
  label: string
  value: ReactNode
  tone?: BadgeTone
  state?: string
}) {
  return (
    <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-3">
      <dt className="text-sm text-text-secondary">{label}</dt>
      <dd className="flex min-w-0 flex-wrap items-center justify-end gap-2 text-right text-sm font-medium break-words text-text-primary">
        {value}
        {tone && state && (
          <Badge tone={tone} variant="soft">
            {state}
          </Badge>
        )}
      </dd>
    </div>
  )
}

/**
 * ADR-108: every operational write uses a typed verb and target. The dialog shows the exact phrase,
 * checks the typing as the developer goes, and enables the action only on an exact match.
 */
export function ConfirmDialog({
  open,
  title,
  phrase,
  confirmLabel,
  destructive = false,
  busy = false,
  error = '',
  description,
  children,
  onClose,
  onConfirm,
}: {
  open: boolean
  title: string
  phrase: string
  confirmLabel: string
  destructive?: boolean
  busy?: boolean
  error?: string
  description?: ReactNode
  children?: ReactNode
  onClose: () => void
  onConfirm: (fields: Record<string, string>) => void
}) {
  return (
    <Modal open={open} title={title} onClose={() => !busy && onClose()}>
      <ConfirmForm
        key={phrase}
        phrase={phrase}
        confirmLabel={confirmLabel}
        destructive={destructive}
        busy={busy}
        error={error}
        description={description}
        onClose={onClose}
        onConfirm={onConfirm}
      >
        {children}
      </ConfirmForm>
    </Modal>
  )
}

function ConfirmForm({
  phrase,
  confirmLabel,
  destructive,
  busy,
  error,
  description,
  children,
  onClose,
  onConfirm,
}: {
  phrase: string
  confirmLabel: string
  destructive: boolean
  busy: boolean
  error: string
  description?: ReactNode
  children?: ReactNode
  onClose: () => void
  onConfirm: (fields: Record<string, string>) => void
}) {
  const [typed, setTyped] = useState('')
  const matches = typed === phrase

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (!matches || busy) return
    const fields: Record<string, string> = {}
    new FormData(event.currentTarget).forEach((value, key) => {
      if (typeof value === 'string') fields[key] = value
    })
    onConfirm(fields)
  }

  return (
    <form className="grid gap-4" onSubmit={submit}>
      {description && <div className="text-sm text-text-secondary">{description}</div>}
      {children}
      <div>
        <p className="text-sm text-text-secondary">To confirm, type this exactly:</p>
        <p className="mt-1.5 rounded-md border border-border bg-surface px-3 py-2 font-mono text-sm font-semibold break-all text-text-primary select-all">
          {phrase}
        </p>
      </div>
      <Input
        label="Confirmation"
        name="confirmation"
        value={typed}
        onChange={(event) => setTyped(event.target.value)}
        autoComplete="off"
        spellCheck={false}
        data-autofocus
        hint={
          typed === ''
            ? undefined
            : matches
              ? 'Matches.'
              : 'Not a match yet. Capital letters and spaces count.'
        }
      />
      <InlineError error={error} />
      <div className="flex flex-wrap justify-end gap-2">
        <Button onClick={onClose} disabled={busy}>
          Cancel
        </Button>
        <Button
          type="submit"
          variant={destructive ? 'destructive' : 'primary'}
          loading={busy}
          disabled={!matches}
        >
          {confirmLabel}
        </Button>
      </div>
    </form>
  )
}

export function JobStatus({
  title,
  status,
  error,
  onDismiss,
}: {
  title: string
  status?: RestoreJob
  error?: string
  onDismiss?: () => void
}) {
  const state = jobStates[status?.state ?? 'starting']
  const finished = isFinished(status)
  return (
    <section
      aria-live="polite"
      className={cn(
        'rounded-lg border p-4',
        status?.state === 'failed'
          ? 'border-error/40 bg-error-fill'
          : status?.state === 'succeeded'
            ? 'border-success/40 bg-brand-green-fill'
            : 'border-border bg-surface',
      )}
    >
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex flex-wrap items-center gap-2">
          <h3 className="font-semibold text-text-primary">{title}</h3>
          <Badge tone={state.tone} variant="soft">
            {state.label}
          </Badge>
          {!finished && (
            <span className="size-2 animate-pulse rounded-full bg-info motion-reduce:animate-none" />
          )}
        </div>
        {finished && onDismiss && (
          <Button size="sm" variant="neutral" onClick={onDismiss}>
            Dismiss
          </Button>
        )}
      </div>
      {(typeof status?.durationSeconds === 'number' || typeof status?.exitCode === 'number') && (
        <p className="mt-1 text-xs text-text-secondary">
          {typeof status?.durationSeconds === 'number' && `Took ${status.durationSeconds}s`}
          {typeof status?.durationSeconds === 'number' &&
            typeof status?.exitCode === 'number' &&
            ' · '}
          {typeof status?.exitCode === 'number' && `Exit code ${status.exitCode}`}
        </p>
      )}
      {status?.progress?.length ? (
        <ol className="mt-3 space-y-1 font-mono text-xs break-all text-text-primary">
          {status.progress.map((line, index) => (
            <li key={`${index}-${line}`} className="flex gap-2">
              <span aria-hidden="true" className="text-text-muted">
                {String(index + 1).padStart(2, '0')}
              </span>
              <span>{line}</span>
            </li>
          ))}
        </ol>
      ) : (
        !finished && (
          <p className="mt-3 text-sm text-text-secondary">Waiting for the first update…</p>
        )
      )}
      {error && <p className="mt-2 text-sm text-error-text">{error}</p>}
    </section>
  )
}

export interface JobSummary {
  job: string
  updatedAt: number
  state: string
  /** What the job did, such as "Back up now". Older jobs have none. */
  label?: string | null
}

/** Earlier maintenance and restore jobs, so one can be reopened. */
export function RecentJobs({
  jobs,
  current,
  onOpen,
}: {
  jobs: JobSummary[]
  current: string
  onOpen: (job: string) => void
}) {
  const table = useTable<JobSummary, 'when' | 'job' | 'result'>(
    jobs,
    { key: 'when', direction: 'descending' },
    (item, key) =>
      key === 'when'
        ? item.updatedAt
        : key === 'job'
          ? (item.label ?? '')
          : (jobStates[item.state as RestoreJob['state']]?.label ?? item.state),
  )
  if (!jobs.length) return null
  return (
    <section className="mt-6">
      <h2 className="mb-2 text-lg font-semibold text-text-primary">Recent jobs</h2>
      <DataTable
        caption="Recent jobs"
        hideCaption
        rows={table.pageRows}
        rowKey={(item) => item.job}
        columns={[
          {
            key: 'when',
            header: 'Last update',
            width: '13rem',
            cell: (item) => when(item.updatedAt),
            sort: table.sortColumn('when', 'Last update'),
          },
          {
            key: 'job',
            header: 'Job',
            rowHeader: true,
            cell: (item) =>
              item.label ?? <span className="text-text-secondary">Earlier job (not named)</span>,
            sort: table.sortColumn('job', 'Job'),
          },
          {
            key: 'result',
            header: 'Result',
            width: '9rem',
            sort: table.sortColumn('result', 'Result'),
            cell: (item) => {
              const state = jobStates[item.state as RestoreJob['state']] ?? {
                label: item.state,
                tone: 'neutral' as const,
              }
              return (
                <Badge tone={state.tone} variant="soft">
                  {state.label}
                </Badge>
              )
            },
          },
          {
            key: 'open',
            header: <span className="sr-only">Actions</span>,
            width: '7rem',
            align: 'right',
            cell: (item) => (
              <Button
                size="sm"
                variant="neutral"
                disabled={item.job === current}
                onClick={() => onOpen(item.job)}
              >
                {item.job === current ? 'Shown above' : 'Show'}
              </Button>
            ),
          },
        ]}
      />
      <div className="mt-4">
        <Pagination {...table.pagination} itemLabel="jobs" />
      </div>
    </section>
  )
}

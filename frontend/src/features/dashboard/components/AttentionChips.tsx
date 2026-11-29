import { Link } from 'react-router'
import { Icon } from '../../../components'
import { addDays, formatDate, formatShortDate, formatTime, todayISO } from '../../../lib/dates'
import { paths } from '../../../routes/paths'
import type { DashboardSummary } from '../../../types/dashboard'

type ChipTone = 'neutral' | 'warning' | 'error'
// The same fills as the StatCard, so the same data keeps its colour (ADR-062), and every chip has the
// outline of its tone, like the backup chip (professor's consultation, November 6, 2026: "needs attention"
// had no clear outline). The icon and the words carry the meaning, never the colour alone.
const chipTone: Record<ChipTone, string> = {
  neutral: 'border border-text-muted bg-background',
  warning: 'border border-warning bg-warning-fill',
  error: 'border border-error bg-error-fill',
}

function CountChip({
  label,
  count,
  tone,
  to,
  canNavigate,
}: {
  label: string
  count: number
  tone: ChipTone
  to: string
  canNavigate: boolean
}) {
  // Nothing to do, no chip (Zean, November 19, 2026).
  if (count === 0) return null
  const content = (
    <>
      <Icon name="alertTriangle" size={16} />
      {count} {label}
    </>
  )
  const className = `inline-flex min-h-10 items-center gap-2 rounded-md px-3 text-sm font-semibold text-text-primary ${chipTone[tone]}`
  return canNavigate ? (
    <Link
      to={to}
      className={`${className} cursor-pointer shadow-clickable transition-shadow hover:shadow-overlay motion-reduce:transition-none`}
    >
      {content}
    </Link>
  ) : (
    <span className={className}>{content}</span>
  )
}

/** A chip that states its alert in words instead of a count. */
function CountChipText({
  text,
  to,
  canNavigate,
}: {
  text: string
  to: string
  canNavigate: boolean
}) {
  const content = (
    <>
      <Icon name="alertTriangle" size={16} />
      {text}
    </>
  )
  const className = `inline-flex min-h-10 items-center gap-2 rounded-md px-3 text-sm font-semibold text-text-primary ${chipTone.warning}`
  return canNavigate ? (
    <Link
      to={to}
      className={`${className} cursor-pointer shadow-clickable transition-shadow hover:shadow-overlay motion-reduce:transition-none`}
    >
      {content}
    </Link>
  ) : (
    <span className={className}>{content}</span>
  )
}

/**
 * Compact links keep inventory, backup and incomplete-record work discoverable without crowding the summary.
 * `now`: expired medicine and a failing backup, which shouldn't wait. `later`: work that can.
 */
export function AttentionChips({
  summary,
  canNavigate,
  group,
}: {
  summary: DashboardSummary
  canNavigate: boolean
  group: 'now' | 'later'
}) {
  if (group === 'later')
    return (
      <section aria-label="More items to do" className="flex flex-wrap gap-2">
        <CountChip
          label="incomplete student records"
          count={summary.counts.pendingRecords}
          tone="neutral"
          to={paths.incompleteRecords}
          canNavigate={canNavigate}
        />
        <CountChip
          label="low stock"
          count={summary.counts.lowStockItems}
          tone="warning"
          to={`${paths.inventory}?attention=low_stock`}
          canNavigate={canNavigate}
        />
      </section>
    )
  const expiredOrExpiring = summary.inventoryAlerts.filter((row) =>
    row.flags.some((flag) => flag !== 'low_stock'),
  ).length
  return (
    <section aria-label="More items needing attention" className="flex flex-wrap gap-2">
      <CountChip
        label="expired or expiring"
        count={expiredOrExpiring}
        tone="error"
        to={`${paths.inventory}?attention=expiry`}
        canNavigate={canNavigate}
      />
      {/* Panel review BK-2: both roles. */}
      {summary.backupAlert && (
        <CountChipText
          to={paths.backup}
          canNavigate
          text={
            summary.backupAlert.kind === 'never'
              ? 'No successful backup yet'
              : summary.backupAlert.kind === 'failed'
                ? 'The latest backup failed'
                : `Last backup was more than ${summary.backupAlert.staleAfterHours} hours ago`
          }
        />
      )}
      {/* ADR-098: the nightly backup cannot run without the scheduler, and an unplugged drive misses it. */}
      {summary.backupSchedule && !summary.backupSchedule.schedulerRunning && (
        <CountChipText to={paths.backup} canNavigate text="Automatic backups are not running" />
      )}
      {summary.laggingBackupLocations?.map((location) => (
        <CountChipText
          key={location.label}
          to={paths.backup}
          canNavigate
          text={
            location.lastSuccessAt
              ? `${location.label}: no backup since ${formatDate(location.lastSuccessAt.slice(0, 10))}`
              : `${location.label}: no backup yet`
          }
        />
      ))}
    </section>
  )
}

/** "4:00 PM" today, "tomorrow 4:00 PM", else "Dec 2, 4:00 PM": a chip stays short (Zean, November 30, 2026). */
function shortWhen(at: string): string {
  const day = at.slice(0, 10)
  const time = formatTime(at)
  if (day === todayISO()) return time
  return day === addDays(todayISO(), 1) ? `tomorrow ${time}` : `${formatShortDate(day)}, ${time}`
}

/** When the next automatic backup runs (ADR-098), so the nurse can see it every day. Nothing while it can't run: the warning chip says so. */
export function NextBackupChip({ summary }: { summary: DashboardSummary }) {
  const schedule = summary.backupSchedule
  if (!schedule?.schedulerRunning) return null
  return (
    <Link
      to={paths.backup}
      className={`inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-3 text-sm font-semibold text-text-primary shadow-clickable transition-shadow hover:shadow-overlay motion-reduce:transition-none ${chipTone.neutral}`}
    >
      <Icon name="clock" size={16} />
      {schedule.missed ? 'Missed backup running now' : `Next backup ${shortWhen(schedule.nextAt)}`}
    </Link>
  )
}

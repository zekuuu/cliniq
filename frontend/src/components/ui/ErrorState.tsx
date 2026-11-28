import { ApiError } from '../../lib/api/client'
import { cn } from '../../lib/cn'
import { Icon } from '../icons/Icon'
import { Button } from './Button'

/** The reason line for a failed load, from what the server answered (Zean, November 28, 2026). */
function describe(error: unknown): string {
  const api =
    error instanceof ApiError
      ? error
      : error instanceof Error && error.cause instanceof ApiError
        ? error.cause
        : null
  const status = api?.status
  if (status === 0)
    return 'The clinic server did not answer. Check that it is running, then try again.'
  if (status === 429) return 'Too many requests at once. Wait a moment, then try again.'
  if (status === 403) return 'Your account cannot open this information.'
  if (status !== undefined && status >= 500)
    return 'The clinic server had a problem loading this. Try again.'
  return 'Something went wrong while loading. Try again.'
}

/**
 * Failed-to-load message with a retry action. Plain language only; never surface a raw API error
 * (Design-System.md, Feedback & System States). Pass the load's `error` so the line names the cause.
 */
export function ErrorState({
  title = 'Unable to load this information.',
  description,
  error,
  onRetry,
  className,
  asPageTitle = false,
}: {
  title?: string
  description?: string
  /** The failed load's error: no answer, too many requests, no access, or a server problem. */
  error?: unknown
  onRetry?: () => void
  className?: string
  /** The screen failed before its own heading rendered, so this title is its `h1`. */
  asPageTitle?: boolean
}) {
  const Title = asPageTitle ? 'h1' : 'p'
  return (
    <div
      role="alert"
      className={cn(
        'flex flex-col items-center gap-2 rounded-md border border-error bg-background px-4 py-6 text-center',
        className,
      )}
    >
      <Icon name="alertOctagon" size={20} className="text-error" />
      <Title className="text-sm font-semibold text-text-primary">{title}</Title>
      <p className="text-xs text-text-secondary">{description ?? describe(error)}</p>
      {onRetry && (
        <Button variant="primary" size="sm" icon="refresh" onClick={onRetry}>
          Try Again
        </Button>
      )}
    </div>
  )
}

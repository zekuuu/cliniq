import { useRouteError } from 'react-router'
import { Button, buttonClassName, Card, EmptyState } from '../components'
import { isStaleBuildError } from '../lib/staleBuild'
import { paths } from './paths'

/**
 * Replaces React Router's developer page when a screen fails to load or crashes (ADR-097).
 * Never shows the error's text, a file name or an address. Both actions load the page afresh,
 * so the browser fetches the current build; the session cookie keeps the person signed in.
 * No Back: going back would reopen the screen that just failed.
 */
export function RouteErrorPage() {
  const updated = isStaleBuildError(useRouteError())
  return (
    <main className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      <h1 className="sr-only">{updated ? 'CLINIQ Was Updated' : 'Something Went Wrong'}</h1>
      <Card>
        <EmptyState
          icon={updated ? 'refresh' : 'alertTriangle'}
          title={updated ? 'CLINIQ was updated.' : 'Something went wrong.'}
          description={updated ? 'Reload to continue.' : 'Reload to try again.'}
        />
        <div className="flex flex-wrap justify-center gap-2 pb-6">
          <Button variant="primary" onClick={() => window.location.reload()}>
            Reload
          </Button>
          <a href={paths.dashboard} className={buttonClassName({ variant: 'secondary' })}>
            Go to Dashboard
          </a>
        </div>
      </Card>
    </main>
  )
}

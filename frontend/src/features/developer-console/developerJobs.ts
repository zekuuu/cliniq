import { useEffect, useState } from 'react'
import type { BadgeTone } from '../../components'
import { developerRequest, type RestoreJob } from './developerApi'
import { message } from './developerDisplay'

export const jobStates: Record<RestoreJob['state'], { label: string; tone: BadgeTone }> = {
  starting: { label: 'Starting', tone: 'info' },
  ready: { label: 'Queued', tone: 'info' },
  running: { label: 'Running', tone: 'info' },
  succeeded: { label: 'Finished', tone: 'success' },
  failed: { label: 'Failed', tone: 'error' },
}

export function isFinished(status?: RestoreJob) {
  return status?.state === 'succeeded' || status?.state === 'failed'
}

/** Polls one background job until it finishes. Results belong to the job they were read for. */
export function useJob(job: string, onFinished?: () => void) {
  const [result, setResult] = useState<{ job: string; status?: RestoreJob; error: string }>()
  useEffect(() => {
    if (!job) return
    let timer: ReturnType<typeof setTimeout> | undefined
    let current = true
    async function poll() {
      try {
        const next = await developerRequest<RestoreJob>(`restore/jobs/${job}`)
        if (!current) return
        setResult({ job, status: next, error: '' })
        if (isFinished(next)) onFinished?.()
        else timer = setTimeout(poll, 1500)
      } catch (failure) {
        if (current)
          setResult((previous) => ({
            job,
            status: previous?.job === job ? previous.status : undefined,
            error: message(failure),
          }))
      }
    }
    void poll()
    return () => {
      current = false
      clearTimeout(timer)
    }
    // onFinished is a refresh callback; a new one must not restart polling.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [job])
  const mine = result?.job === job ? result : undefined
  return { status: mine?.status, error: mine?.error ?? '' }
}

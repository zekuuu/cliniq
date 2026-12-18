import { useEffect, useState } from 'react'
import { developerRequest } from './developerApi'

export const inputClass =
  'min-h-10 w-full rounded-md border border-border bg-surface px-3 text-sm text-text-primary'

export function date(seconds: number) {
  return new Date(seconds * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
}

export function message(error: unknown) {
  return error instanceof Error ? error.message : 'The console request did not complete.'
}

export function useRead<T>(path: string, refresh = 0) {
  const [data, setData] = useState<T>()
  const [error, setError] = useState('')
  useEffect(() => {
    let current = true
    developerRequest<T>(path).then(
      (value) => {
        if (current) {
          setData(value)
          setError('')
        }
      },
      (failure: unknown) => {
        if (current) setError(message(failure))
      },
    )
    return () => {
      current = false
    }
  }, [path, refresh])
  return { data, error }
}

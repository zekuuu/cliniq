import { useCallback, useEffect, useState } from 'react'
import { developerRequest } from './developerApi'

/** A time of day, from Unix seconds. */
export function date(seconds: number) {
  return new Date(seconds * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
}

/** One date-and-time format for the whole console, from an ISO string or Unix seconds. */
export function when(value: string | number | null | undefined, fallback = 'Unavailable') {
  if (value === null || value === undefined || value === '') return fallback
  const parsed = typeof value === 'number' ? new Date(value * 1000) : new Date(value)
  return Number.isNaN(parsed.getTime())
    ? fallback
    : parsed.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })
}

/** Minutes and seconds left until a Unix-seconds deadline. */
export function remaining(seconds: number, now = Date.now()) {
  const left = Math.max(0, Math.round(seconds - now / 1000))
  return `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`
}

export function bytes(value: number | null | undefined) {
  if (value === null || value === undefined) return 'Unavailable'
  if (value >= 1024 ** 3) return `${(value / 1024 ** 3).toFixed(1)} GB`
  if (value >= 1024 ** 2) return `${(value / 1024 ** 2).toFixed(1)} MB`
  return `${Math.max(1, Math.round(value / 1024))} KB`
}

/** `someFieldName` becomes `Some field name`. */
export function humanize(key: string) {
  const words = key
    .replace(/[_-]+/g, ' ')
    .replace(/([a-z])([A-Z])/g, '$1 $2')
    .toLowerCase()
  return words.charAt(0).toUpperCase() + words.slice(1)
}

export function message(error: unknown) {
  return error instanceof Error ? error.message : 'The console request did not complete.'
}

export function useRead<T>(path: string, refresh = 0) {
  const [data, setData] = useState<T>()
  const [error, setError] = useState('')
  const [again, setAgain] = useState(0)
  const [finished, setFinished] = useState('')
  const request = `${path}|${refresh}|${again}`
  useEffect(() => {
    let current = true
    developerRequest<T>(path).then(
      (value) => {
        if (!current) return
        setData(value)
        setError('')
        setFinished(request)
      },
      (failure: unknown) => {
        if (!current) return
        setError(message(failure))
        setFinished(request)
      },
    )
    return () => {
      current = false
    }
  }, [path, request])
  const reload = useCallback(() => setAgain((value) => value + 1), [])
  return { data, error, loading: finished !== request, reload }
}

export interface Deadlines {
  idleExpiresAt: number
  maximumExpiresAt: number
}

export interface TechnicalStatus {
  laravelVersion: string
  phpVersion: string
  phpCliPath: string
  sodium: boolean
  zip: boolean
  databaseVersion: string | null
  disk: { availableBytes: number | null; totalBytes: number | null }
  maintenance: boolean
  backupSchedule: {
    nextAt: string
    missed: boolean
    schedulerRunning: boolean
    schedulerLastSeenAt: string | null
  } | null
  backupKey: { state: string; fingerprint: string | null }
}

export interface Account {
  id: string
  name: string
  username: string
  role: 'staff' | 'admin'
  deactivatedAt: string | null
  lastLogin?: string | null
  /** Security state the console needs to offer only the actions that apply. */
  locked?: boolean
  authenticator?: boolean
  passwordChangePending?: boolean
}

export interface DeveloperSession {
  id: string
  startedAt: number
  lastActivityAt: number
  current: boolean
}

export interface BackupArchive {
  id: number
  name: string
  sizeBytes: number
  fingerprint: string | null
}

export interface RestoreJob {
  state: 'starting' | 'ready' | 'running' | 'succeeded' | 'failed'
  exitCode?: number
  durationSeconds?: number
  progress?: string[]
}

export interface ViewAs {
  userId: number
  expiresAt: number
}

export const mockConsole = import.meta.env.DEV && new URLSearchParams(location.search).has('mock')

export class DeveloperRequestError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

export async function developerRequest<T>(path: string, method = 'GET', body?: object): Promise<T> {
  if (mockConsole) {
    const { mockDeveloperRequest } = await import('./developerMock')
    return (await mockDeveloperRequest(path, method, body)) as T
  }

  const response = await fetch(`/cliniq-dev/${path}`, {
    method,
    credentials: 'same-origin',
    cache: 'no-store',
    headers: {
      Accept: 'application/json',
      ...(body ? { 'Content-Type': 'application/json' } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
  })
  const result = response.status === 204 ? undefined : await response.json().catch(() => undefined)
  if (!response.ok) {
    throw new DeveloperRequestError(
      response.status,
      result?.message || 'The console request did not complete.',
    )
  }
  return result as T
}

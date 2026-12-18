import { useEffect, useId, useState } from 'react'
import { Button, Icon } from '../../components'
import { cn } from '../../lib/cn'
import { developerRequest } from './developerApi'
import { bytes, message } from './developerDisplay'

export type PathKind = 'folder' | 'archive' | 'key'

interface Entry {
  name: string
  path: string
  type: 'drive' | 'folder' | 'file'
  size?: number
}

interface Listing {
  path: string | null
  parent: string | null
  entries: Entry[]
  truncated?: boolean
}

const noun: Record<PathKind, string> = {
  folder: 'folder',
  archive: 'encrypted backup (.zip.enc)',
  key: 'key file (.key)',
}

/**
 * Picks a path on this PC by browsing it. A browser never tells a page where a chosen file lives,
 * so the console asks the clinic PC for its drives and folders (read-only, names only).
 */
export function PathPicker({
  label,
  kind,
  value,
  onChange,
  name,
  hint,
  required = false,
  disabled = false,
  autoFocus = false,
}: {
  label: string
  kind: PathKind
  value: string
  onChange: (path: string) => void
  name?: string
  hint?: string
  required?: boolean
  disabled?: boolean
  autoFocus?: boolean
}) {
  const id = useId()
  const [open, setOpen] = useState(false)
  const [at, setAt] = useState('')
  const [listing, setListing] = useState<Listing>()
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  useEffect(() => {
    if (!open) return
    let current = true
    const query = new URLSearchParams({ kind, ...(at ? { path: at } : {}) })
    developerRequest<Listing>(`files?${query}`).then(
      (result) => {
        if (!current) return
        setListing(result)
        setError('')
        setLoading(false)
      },
      (failure: unknown) => {
        if (!current) return
        setError(message(failure))
        setLoading(false)
      },
    )
    return () => {
      current = false
    }
  }, [open, at, kind])

  function go(path: string) {
    setLoading(true)
    setAt(path)
  }

  function start() {
    const folder = kind === 'folder' ? value : value.replace(/[\\/][^\\/]*$/, '')
    setLoading(true)
    setAt(folder)
    setOpen(true)
  }

  return (
    <div className="grid gap-1.5">
      <span id={`${id}-label`} className="text-sm font-semibold text-text-primary">
        {label}
        {required && <span className="ml-0.5 text-error">*</span>}
      </span>
      {name && <input type="hidden" name={name} value={value} />}
      <div
        className={cn(
          'flex min-h-10 items-center gap-2 rounded-md border bg-background pr-1 pl-3',
          value ? 'border-border' : 'border-dashed border-border',
          disabled && 'opacity-60',
        )}
      >
        <Icon
          name={kind === 'folder' ? 'folder' : 'fileText'}
          size={16}
          className="shrink-0 text-text-secondary"
        />
        <span
          className={cn(
            'min-w-0 flex-1 truncate py-2 text-sm',
            value ? 'font-mono text-text-primary' : 'text-text-secondary',
          )}
          title={value || undefined}
          aria-labelledby={`${id}-label`}
        >
          {value || `No ${noun[kind]} chosen`}
        </span>
        <Button
          size="sm"
          variant="neutral"
          icon="search"
          disabled={disabled}
          aria-expanded={open}
          data-autofocus={autoFocus || undefined}
          onClick={() => (open ? setOpen(false) : start())}
        >
          {open ? 'Close' : value ? 'Change' : 'Browse'}
        </Button>
      </div>
      {hint && <p className="text-xs text-text-secondary">{hint}</p>}
      {open && (
        <div className="rounded-md border border-border bg-background">
          <div className="flex items-center gap-2 border-b border-border px-2 py-1.5">
            <Button
              size="sm"
              variant="neutral"
              icon="chevronLeft"
              disabled={!listing?.path}
              onClick={() => go(listing?.parent ?? '')}
            >
              Up
            </Button>
            <span className="min-w-0 flex-1 truncate font-mono text-xs text-text-secondary">
              {listing?.path ?? 'This PC'}
            </span>
            {kind === 'folder' && listing?.path && (
              <Button
                size="sm"
                variant="primary"
                onClick={() => {
                  onChange(listing.path ?? '')
                  setOpen(false)
                }}
              >
                Use this folder
              </Button>
            )}
          </div>
          {error && <p className="px-3 py-2 text-sm text-error-text">{error}</p>}
          <ul
            aria-label={`Folders${kind === 'folder' ? '' : ' and files'} in ${listing?.path ?? 'This PC'}`}
            aria-busy={loading}
            className={cn('max-h-60 overflow-y-auto py-1', loading && 'opacity-60')}
          >
            {listing?.entries.map((entry) => (
              <li key={entry.path}>
                <button
                  type="button"
                  onClick={() => {
                    if (entry.type === 'file') {
                      onChange(entry.path)
                      setOpen(false)
                    } else go(entry.path)
                  }}
                  className="flex w-full cursor-pointer items-center gap-2 px-3 py-1.5 text-left text-sm text-text-primary hover:bg-surface focus-visible:bg-surface focus-visible:outline-none"
                >
                  <Icon
                    name={
                      entry.type === 'file'
                        ? 'fileText'
                        : entry.type === 'drive'
                          ? 'archive'
                          : 'folder'
                    }
                    size={16}
                    className={
                      entry.type === 'file' ? 'text-brand-green-dark' : 'text-text-secondary'
                    }
                  />
                  <span className="min-w-0 flex-1 truncate">{entry.name}</span>
                  {entry.type === 'file' ? (
                    <span className="text-xs text-text-secondary">{bytes(entry.size)}</span>
                  ) : (
                    <Icon name="chevronRight" size={14} className="text-text-muted" />
                  )}
                </button>
              </li>
            ))}
            {listing && listing.entries.length === 0 && (
              <li className="px-3 py-2 text-sm text-text-secondary">
                {kind === 'folder' ? 'No folders here.' : `No folders or ${noun[kind]} files here.`}
              </li>
            )}
          </ul>
          {listing?.truncated && (
            <p className="border-t border-border px-3 py-1.5 text-xs text-text-secondary">
              Showing the first 500 items.
            </p>
          )}
        </div>
      )}
    </div>
  )
}

/** A picker that keeps its own value and submits it with the surrounding form under `name`. */
export function PathField(
  props: Omit<Parameters<typeof PathPicker>[0], 'value' | 'onChange'> & { name: string },
) {
  const [value, setValue] = useState('')
  return <PathPicker {...props} value={value} onChange={setValue} />
}

/** A folder on the offline USB plus a new file name, submitted as one path under `name`. */
export function NewFileField({
  name,
  label,
  defaultName,
}: {
  name: string
  label: string
  defaultName: string
}) {
  const [folder, setFolder] = useState('')
  const [file, setFile] = useState(defaultName)
  const separator = folder.includes('/') ? '/' : '\\'
  const path = folder ? `${folder.replace(/[\\/]+$/, '')}${separator}${file.trim()}` : ''
  return (
    <div className="grid gap-3">
      <input type="hidden" name={name} value={path} />
      <PathPicker
        label={label}
        kind="folder"
        value={folder}
        onChange={setFolder}
        required
        autoFocus
      />
      <label className="grid gap-1.5 text-sm font-semibold text-text-primary">
        File name
        <input
          value={file}
          onChange={(event) => setFile(event.target.value)}
          className="min-h-10 rounded-md border border-border bg-background px-3 font-mono text-sm font-normal"
          autoComplete="off"
          spellCheck={false}
        />
      </label>
      {path && (
        <p className="text-xs text-text-secondary">
          The key will be saved as <code className="break-all">{path}</code>
        </p>
      )}
    </div>
  )
}

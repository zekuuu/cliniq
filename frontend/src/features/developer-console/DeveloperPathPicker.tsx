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

const what: Record<PathKind, { empty: string; pick: string; files: string }> = {
  folder: { empty: 'No folder chosen', pick: 'Use this folder', files: '' },
  archive: {
    empty: 'No backup file chosen',
    pick: 'Use this file',
    files: 'encrypted backups (.zip.enc)',
  },
  key: { empty: 'No key file chosen', pick: 'Use this file', files: 'key files (.key)' },
}

/** `E:\CliniqBackups\2026` becomes clickable steps: E:\, E:\CliniqBackups, E:\CliniqBackups\2026. */
function crumbs(path: string | null) {
  if (!path) return []
  const separator = path.includes('\\') ? '\\' : '/'
  const parts = path.split(/[\\/]/).filter(Boolean)
  const root = path.startsWith('/') ? '/' : `${parts.shift()}${separator}`
  const steps = [{ label: root.replace(/[\\/]$/, '') || '/', path: root }]
  let current = root
  for (const part of parts) {
    current = current.endsWith(separator) ? `${current}${part}` : `${current}${separator}${part}`
    steps.push({ label: part, path: current })
  }
  return steps
}

function splitPath(path: string) {
  const at = Math.max(path.lastIndexOf('\\'), path.lastIndexOf('/'))
  return at < 0
    ? { name: path, folder: '' }
    : { name: path.slice(at + 1), folder: path.slice(0, at + 1) }
}

/**
 * Picks a path on this PC by browsing it. A browser never tells a page where a chosen file lives,
 * so the console asks the clinic PC for its drives and folders (read-only, names only).
 * Folders open with one click; a file is highlighted, then confirmed with "Use this file".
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
  const [chosen, setChosen] = useState('')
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
    setChosen('')
    setAt(path)
  }

  function start() {
    // Reopen where the current choice lives, so changing it is one step.
    const folder = kind === 'folder' ? value : splitPath(value).folder
    setLoading(true)
    setChosen(kind === 'folder' ? '' : value)
    setAt(folder)
    setOpen(true)
  }

  function use(path: string) {
    onChange(path)
    setOpen(false)
  }

  const picked = kind === 'folder' ? (listing?.path ?? '') : chosen
  const shown = value ? splitPath(value.replace(/[\\/]+$/, '')) : null
  const steps = crumbs(listing?.path ?? null)

  return (
    <div className="grid gap-1.5">
      <span id={`${id}-label`} className="text-sm font-semibold text-text-primary">
        {label}
        {required && <span className="ml-0.5 text-error">*</span>}
      </span>
      {name && <input type="hidden" name={name} value={value} />}
      <div
        className={cn(
          'flex min-h-12 items-center gap-3 rounded-md border bg-background py-1.5 pr-1.5 pl-3',
          value ? 'border-border' : 'border-dashed border-text-muted',
          disabled && 'opacity-60',
        )}
      >
        <Icon
          name={kind === 'folder' ? 'folder' : 'fileText'}
          size={18}
          className={cn('shrink-0', value ? 'text-brand-green-dark' : 'text-text-secondary')}
        />
        <span className="min-w-0 flex-1" aria-labelledby={`${id}-label`}>
          {shown ? (
            <>
              <span className="block truncate text-sm font-medium text-text-primary" title={value}>
                {shown.name || value}
              </span>
              {shown.folder && (
                <span className="block truncate font-mono text-xs text-text-secondary">
                  {shown.folder}
                </span>
              )}
            </>
          ) : (
            <span className="text-sm text-text-secondary">{what[kind].empty}</span>
          )}
        </span>
        {value && !disabled && !open && (
          <button
            type="button"
            aria-label={`Clear ${label}`}
            onClick={() => onChange('')}
            className="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-text-secondary hover:bg-surface hover:text-text-primary focus-visible:outline-2 focus-visible:outline-brand-green-dark"
          >
            <Icon name="x" size={16} />
          </button>
        )}
        <Button
          size="sm"
          variant="neutral"
          icon={open ? 'x' : 'folder'}
          disabled={disabled}
          aria-expanded={open}
          aria-controls={`${id}-browser`}
          data-autofocus={autoFocus || undefined}
          onClick={() => (open ? setOpen(false) : start())}
        >
          {open ? 'Cancel' : value ? 'Change' : 'Browse'}
        </Button>
      </div>
      {hint && <p className="text-xs text-text-secondary">{hint}</p>}
      {open && (
        <div
          id={`${id}-browser`}
          className="overflow-hidden rounded-md border border-border bg-background"
        >
          <nav
            aria-label="Folder path"
            className="flex flex-wrap items-center gap-1 border-b border-border bg-surface px-2 py-1.5 text-sm"
          >
            <button
              type="button"
              onClick={() => go('')}
              className={cn(
                'cursor-pointer rounded px-1.5 py-0.5 hover:bg-background',
                !listing?.path && 'font-semibold',
              )}
            >
              This PC
            </button>
            {steps.map((step, index) => (
              <span key={step.path} className="flex items-center gap-1">
                <Icon name="chevronRight" size={14} className="text-text-muted" />
                <button
                  type="button"
                  aria-current={index === steps.length - 1 ? 'location' : undefined}
                  onClick={() => go(step.path)}
                  className={cn(
                    'cursor-pointer rounded px-1.5 py-0.5 hover:bg-background',
                    index === steps.length - 1 && 'font-semibold',
                  )}
                >
                  {step.label}
                </button>
              </span>
            ))}
          </nav>
          {error && <p className="px-3 py-2 text-sm text-error-text">{error}</p>}
          <ul
            aria-label={listing?.path ? `Contents of ${listing.path}` : 'Drives on this PC'}
            aria-busy={loading}
            className={cn('max-h-64 overflow-y-auto py-1', loading && 'opacity-60')}
          >
            {listing?.entries.map((entry) => {
              const selected = entry.type === 'file' && entry.path === chosen
              return (
                <li key={entry.path}>
                  <button
                    type="button"
                    aria-pressed={entry.type === 'file' ? selected : undefined}
                    onClick={() => (entry.type === 'file' ? setChosen(entry.path) : go(entry.path))}
                    onDoubleClick={() => entry.type === 'file' && use(entry.path)}
                    className={cn(
                      'flex min-h-10 w-full cursor-pointer items-center gap-2.5 px-3 text-left text-sm focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-green-dark',
                      selected
                        ? 'bg-brand-green-fill font-medium text-text-primary'
                        : 'text-text-primary hover:bg-surface',
                    )}
                  >
                    <Icon
                      name={entry.type === 'file' ? 'fileText' : 'folder'}
                      size={16}
                      className={
                        entry.type === 'file' ? 'text-brand-green-dark' : 'text-text-secondary'
                      }
                    />
                    <span className="min-w-0 flex-1 truncate">
                      {entry.type === 'drive' ? `Drive ${entry.name}` : entry.name}
                    </span>
                    {entry.type === 'file' ? (
                      selected ? (
                        <Icon name="check" size={16} className="text-brand-green-dark" />
                      ) : (
                        <span className="text-xs text-text-secondary">{bytes(entry.size)}</span>
                      )
                    ) : (
                      <Icon name="chevronRight" size={14} className="text-text-muted" />
                    )}
                  </button>
                </li>
              )
            })}
            {listing && listing.entries.length === 0 && !loading && (
              <li className="px-3 py-3 text-sm text-text-secondary">
                {kind === 'folder'
                  ? 'No folders inside. You can use this folder.'
                  : `No folders or ${what[kind].files} here.`}
              </li>
            )}
          </ul>
          {listing?.truncated && (
            <p className="border-t border-border px-3 py-1.5 text-xs text-text-secondary">
              Showing the first 500 items.
            </p>
          )}
          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border bg-surface px-3 py-2">
            <span className="min-w-0 flex-1 truncate text-xs text-text-secondary">
              {picked
                ? kind === 'folder'
                  ? picked
                  : splitPath(picked).name
                : kind === 'folder'
                  ? 'Open a drive, then the folder to use.'
                  : `Open the folder that holds it, then pick one of the ${what[kind].files}.`}
            </span>
            <Button size="sm" variant="primary" disabled={!picked} onClick={() => use(picked)}>
              {what[kind].pick}
            </Button>
          </div>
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
        File name for the new key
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

import { afterEach, describe, expect, it, vi } from 'vitest'
import { isStaleBuildError, reloadOnceForUpdate } from './staleBuild'

describe('reloadOnceForUpdate', () => {
  afterEach(() => {
    sessionStorage.clear()
    vi.unstubAllGlobals()
  })

  it('reloads once, then lets a second failure within 10 seconds reach the error page', () => {
    const reload = vi.fn()
    vi.stubGlobal('location', { ...window.location, reload })
    const first = new Event('vite:preloadError', { cancelable: true })
    const second = new Event('vite:preloadError', { cancelable: true })

    reloadOnceForUpdate(first, 1_000_000)
    reloadOnceForUpdate(second, 1_005_000)

    expect(reload).toHaveBeenCalledTimes(1)
    expect(first.defaultPrevented).toBe(true)
    expect(second.defaultPrevented).toBe(false)

    reloadOnceForUpdate(new Event('vite:preloadError', { cancelable: true }), 1_011_000)
    expect(reload).toHaveBeenCalledTimes(2)
  })
})

describe('isStaleBuildError', () => {
  it('recognises the browsers’ failed screen-file messages only', () => {
    expect(isStaleBuildError(new TypeError('Failed to fetch dynamically imported module: x'))).toBe(
      true,
    )
    expect(isStaleBuildError(new TypeError('error loading dynamically imported module'))).toBe(true)
    expect(isStaleBuildError(new TypeError('Importing a module script failed.'))).toBe(true)
    expect(isStaleBuildError(new TypeError('Cannot read properties of undefined'))).toBe(false)
    expect(isStaleBuildError('Failed to fetch dynamically imported module')).toBe(false)
  })
})

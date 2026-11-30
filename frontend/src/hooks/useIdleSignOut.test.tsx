import { act, renderHook } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { IDLE_WARNING_MS, KEEPALIVE_RETRY_MS, useIdleSignOut } from './useIdleSignOut'

const keepAlive = vi.hoisted(() => vi.fn())
vi.mock('../lib/api/mode', () => ({ apiMode: () => 'api' }))
vi.mock('../lib/api/http/auth', () => ({ keepAlive }))

const press = () => act(() => window.dispatchEvent(new KeyboardEvent('keydown', { key: 'a' })))

describe('API idle sign-out', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    keepAlive.mockReset()
  })
  afterEach(() => vi.useRealTimers())

  it('keeps an actively used session open when one keep-alive fails and its retry succeeds', async () => {
    keepAlive.mockRejectedValueOnce(new Error('offline')).mockResolvedValue(null)
    const onTimeout = vi.fn()
    const { result } = renderHook(() => useIdleSignOut(10, onTimeout))

    for (let minute = 0; minute < 12; minute++) {
      await act(() => vi.advanceTimersByTimeAsync(60_000))
      press()
    }

    expect(keepAlive).toHaveBeenCalledWith(true) // the one retry (ADR-101)
    expect(result.current.secondsLeft).toBeNull()
    expect(onTimeout).not.toHaveBeenCalled()
  })

  it('retries a failed keep-alive once, then opens the warning when the retry fails too (ADR-101)', async () => {
    keepAlive.mockRejectedValue(new Error('offline'))
    const { result } = renderHook(() => useIdleSignOut(10, vi.fn()))

    press()
    await act(() => vi.advanceTimersByTimeAsync(KEEPALIVE_RETRY_MS - 1))
    expect(keepAlive).toHaveBeenCalledTimes(1)
    await act(() => vi.advanceTimersByTimeAsync(1_000))
    expect(keepAlive).toHaveBeenCalledTimes(2)
    expect(result.current.secondsLeft).toBeGreaterThan(IDLE_WARNING_MS / 1000 - 5)

    // "Stay signed in" sends a forced keep-alive; when it answers, the warning stays closed.
    keepAlive.mockResolvedValue(30)
    act(() => result.current.stay())
    await act(() => vi.advanceTimersByTimeAsync(10_000))
    expect(keepAlive).toHaveBeenLastCalledWith(true)
    expect(result.current.secondsLeft).toBeNull()
  })
})

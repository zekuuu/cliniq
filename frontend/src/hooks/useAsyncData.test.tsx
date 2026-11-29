import { act, renderHook, waitFor } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { UNDONE_EVENT } from '../lib/notify'
import { useAsyncData } from './useAsyncData'

describe('useAsyncData', () => {
  it('reloads after a successful Undo, so a page left by the form shows the reverted record', async () => {
    let section = 'Rosal'
    const loader = vi.fn(() => Promise.resolve(section))
    const { result } = renderHook(() => useAsyncData('student-profile|1', loader))
    await waitFor(() => expect(result.current.data).toBe('Rosal'))

    section = 'Sampaguita'
    act(() => {
      window.dispatchEvent(new Event(UNDONE_EVENT))
    })

    await waitFor(() => expect(result.current.data).toBe('Sampaguita'))
    expect(loader).toHaveBeenCalledTimes(2)
  })
})

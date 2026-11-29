import { describe, expect, it } from 'vitest'
import { defaultAdjustBatchId } from './defaultAdjustBatch'

const today = '2026-12-01'
const batch = (id: string, quantity: number, expirationDate: string | null) => ({
  id,
  quantity,
  expirationDate,
})

describe('Adjust Stock default batch', () => {
  it('skips an empty expired batch and opens on the first batch with stock', () => {
    expect(
      defaultAdjustBatchId(
        [batch('old', 0, '2024-04-10'), batch('a', 12, '2028-06-02'), batch('b', 50, '2029-06-01')],
        today,
      ),
    ).toBe('a')
  })

  it('still prefers an expired batch that holds stock, for disposal', () => {
    expect(
      defaultAdjustBatchId([batch('a', 12, '2028-06-02'), batch('exp', 3, '2026-11-01')], today),
    ).toBe('exp')
  })

  it('falls back to the first batch when every batch is empty', () => {
    expect(defaultAdjustBatchId([batch('x', 0, '2024-01-01'), batch('y', 0, null)], today)).toBe(
      'x',
    )
  })
})

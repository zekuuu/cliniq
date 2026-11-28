import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../lib/api/client'
import { ErrorState } from './ErrorState'

describe('ErrorState reason line', () => {
  it.each([
    [0, 'The clinic server did not answer. Check that it is running, then try again.'],
    [429, 'Too many requests at once. Wait a moment, then try again.'],
    [403, 'Your account cannot open this information.'],
    [500, 'The clinic server had a problem loading this. Try again.'],
    [404, 'Something went wrong while loading. Try again.'],
  ])('names the cause of a %i', (status, line) => {
    render(<ErrorState error={new ApiError(status, {})} />)
    expect(screen.getByText(line)).toBeInTheDocument()
  })

  it('reads the cause through a mapped error, and stays neutral without one', () => {
    const mapped = new Error('x', { cause: new ApiError(503, {}) })
    const { unmount } = render(<ErrorState error={mapped} />)
    expect(screen.getByText(/had a problem loading this/)).toBeInTheDocument()
    unmount()
    render(<ErrorState />)
    expect(screen.getByText('Something went wrong while loading. Try again.')).toBeInTheDocument()
  })
})

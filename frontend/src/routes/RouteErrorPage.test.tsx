import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { RouteErrorPage } from './RouteErrorPage'

function renderThrowing(error: Error) {
  const Broken = () => {
    throw error
  }
  const router = createMemoryRouter([
    { path: '*', element: <Broken />, errorElement: <RouteErrorPage /> },
  ])
  render(<RouterProvider router={router} />)
}

describe('RouteErrorPage', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
  })

  it('says CLINIQ was updated for a missing screen file, without the address or file name', async () => {
    vi.spyOn(console, 'error').mockImplementation(() => {})
    const reload = vi.fn()
    vi.stubGlobal('location', { ...window.location, reload })
    renderThrowing(
      new TypeError(
        'Failed to fetch dynamically imported module: http://localhost:8081/assets/ReportsPage-Cf45xKrn.js',
      ),
    )

    expect(screen.getByText('CLINIQ was updated.')).toBeInTheDocument()
    expect(screen.getByText('Reload to continue.')).toBeInTheDocument()
    expect(screen.queryByText(/Unexpected Application Error|ReportsPage|localhost/)).toBeNull()
    expect(screen.getByRole('link', { name: 'Go to Dashboard' })).toHaveAttribute('href', '/')

    await userEvent.click(screen.getByRole('button', { name: 'Reload' }))
    expect(reload).toHaveBeenCalledTimes(1)
  })

  it('shows a plain message for any other crash, never the error text', () => {
    vi.spyOn(console, 'error').mockImplementation(() => {})
    renderThrowing(new TypeError("Cannot read properties of undefined (reading 'name')"))

    expect(screen.getByText('Something went wrong.')).toBeInTheDocument()
    expect(screen.getByText('Reload to try again.')).toBeInTheDocument()
    expect(screen.queryByText(/Cannot read properties/)).toBeNull()
  })
})

import { useState } from 'react'
import { AuthenticatorDialog } from '../account/AuthenticatorDialog'
import { Button } from '../../components'
import { bootstrapApiSession, getAuthenticatedUser } from '../../lib/api/http/auth'
import { logoutMockSession, type SessionUser } from '../../lib/data'

export function RequiredAuthenticatorSetup({
  user,
  onComplete,
  onLogout,
}: {
  user: SessionUser
  onComplete: (user: SessionUser) => void
  onLogout: () => void
}) {
  const [open, setOpen] = useState(true)
  const [enrolled, setEnrolled] = useState(false)

  async function close() {
    setOpen(false)
    if (!enrolled) return
    await bootstrapApiSession()
    const updated = getAuthenticatedUser()
    if (updated && !updated.requiresAuthenticatorSetup) onComplete(updated)
  }

  return (
    <main className="mx-auto flex min-h-dvh max-w-lg flex-col justify-center gap-5 px-6">
      <h1 className="text-2xl font-bold text-text-primary">Set up your authenticator</h1>
      <p className="text-text-secondary">
        Complete authenticator setup before opening clinic screens.
      </p>
      <div className="flex flex-wrap gap-3">
        <Button variant="primary" onClick={() => setOpen(true)}>
          Set up authenticator
        </Button>
        <Button onClick={() => void logoutMockSession(user).then(onLogout)}>Sign out</Button>
      </div>
      <AuthenticatorDialog
        open={open}
        viewer={user}
        onClose={() => void close()}
        onChanged={() => setEnrolled(true)}
      />
    </main>
  )
}

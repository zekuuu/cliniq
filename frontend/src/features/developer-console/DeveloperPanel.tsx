import type { ReactNode } from 'react'
import { Card, CardBody } from '../../components'

export function Panel({ title, children }: { title: string; children: ReactNode }) {
  return (
    <Card>
      <CardBody>
        <h2 className="mb-4 text-lg font-semibold">{title}</h2>
        {children}
      </CardBody>
    </Card>
  )
}

export function InlineError({ error }: { error: string }) {
  return error ? (
    <p role="alert" className="my-2 text-sm text-error-text">
      {error}
    </p>
  ) : null
}

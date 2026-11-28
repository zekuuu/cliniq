import { useState, type FormEvent } from 'react'
import { notify } from '../../lib/notify'
import { Link } from 'react-router'
import { formatDateTime } from '../../lib/dates'
import {
  ActionMenu,
  Badge,
  Button,
  Card,
  CardBody,
  CardHeader,
  DataTable,
  EmptyState,
  ErrorState,
  Icon,
  Input,
  Modal,
  Skeleton,
  buttonClassName,
  type DataTableColumn,
} from '../../components'
import { useAsyncData } from '../../hooks/useAsyncData'
import { sortTableRows, toggleTableSort, type TableSortState } from '../../lib/tableSort'
import { getMockSessionUser, ROLE_LABELS, type SessionUser } from '../../lib/data'
import { paths } from '../../routes/paths'
import type { User } from '../../types/entities'
import { changeUserStatus, fetchUser, fetchUsers, resetPassword } from './api/userApi'
import { UserAvatar } from './UserAvatar'

type UserSortKey = 'name' | 'username' | 'role' | 'status' | 'lastLogin'

const baseColumns: Array<DataTableColumn<User>> = [
  {
    key: 'name',
    header: 'Name',
    rowHeader: true,
    cell: (user) => (
      <span className="flex min-w-0 items-center gap-2">
        <UserAvatar name={user.name} picture={user.profilePicture} />
        <span className="truncate">{user.name}</span>
      </span>
    ),
  },
  { key: 'username', header: 'Username', width: '12rem', cell: (user) => user.username },
  {
    key: 'role',
    header: 'Role',
    width: '9rem',
    cell: (user) => (
      <Badge tone="neutral" variant="soft">
        {ROLE_LABELS[user.role]}
      </Badge>
    ),
  },
  {
    key: 'status',
    header: 'Status',
    width: '7rem',
    cell: (user) =>
      user.deactivatedAt ? (
        <Badge tone="neutral" variant="outline">
          Disabled
        </Badge>
      ) : (
        <Badge tone="success" variant="soft">
          Active
        </Badge>
      ),
  },
  {
    key: 'lastLogin',
    header: 'Last login',
    width: '13.5rem',
    cell: (user) => (user.lastLogin ? formatDateTime(user.lastLogin) : 'Never'),
  },
]
function UserListSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="mx-auto flex max-w-page-wide flex-col gap-4 px-4 pt-10 pb-8 sm:px-8"
    >
      <Card className="p-5">
        <Skeleton className="h-7 w-56" />
        <Skeleton className="mt-2 h-4 w-80 max-w-full" />
      </Card>
      <Card className="p-5">
        {Array.from({ length: 5 }, (_, index) => (
          <Skeleton key={index} className="mt-3 h-8 w-full" />
        ))}
      </Card>
    </div>
  )
}

export function UserListPage({ viewer = getMockSessionUser() }: { viewer?: SessionUser }) {
  const { data: users, status, error: loadError, reload } = useAsyncData('users', fetchUsers)
  const [sort, setSort] = useState<TableSortState<UserSortKey>>({
    key: 'lastLogin',
    direction: 'descending',
  })
  const [resetFor, setResetFor] = useState<User | null>(null)
  // Panel review AC-7: enabling, disabling and resetting a password ask for the Admin's password first.

  async function toggleStatus(user: User) {
    const enable = Boolean(user.deactivatedAt)
    try {
      await changeUserStatus(user.id, enable, viewer)
      notify.undoable(
        `${user.name}'s account ${enable ? 'enabled' : 'disabled'}`,
        () => changeUserStatus(user.id, !enable, viewer),
        {
          undone: `Undone: ${user.name}'s account ${enable ? 'disabled' : 'enabled'} again`,
          checkCurrent: async () => Boolean((await fetchUser(user.id)).deactivatedAt) !== enable,
          onUndone: reload,
          onFailed: reload,
        },
      )
      reload()
    } catch (cause) {
      notify.apiError(cause, 'The account was not changed. Please try again.', {
        id: `user-status-${user.id}`,
      })
    }
  }
  if (status === 'error')
    return (
      <div className="mx-auto max-w-page-wide px-4 pt-10 pb-8 sm:px-8">
        <ErrorState
          asPageTitle
          title="Unable to load user accounts."
          error={loadError}
          onRetry={reload}
        />
      </div>
    )
  if (!users)
    return (
      <>
        <p className="sr-only" role="status">
          Loading user accounts...
        </p>
        <UserListSkeleton />
      </>
    )
  const sortColumn = (key: UserSortKey, label: string) => ({
    label,
    direction: sort.key === key ? sort.direction : undefined,
    onSort: () => setSort((current) => toggleTableSort(current, key)),
  })
  const columns: Array<DataTableColumn<User>> = baseColumns.map((column) => {
    if (column.key === 'name') return { ...column, sort: sortColumn('name', 'Name') }
    if (column.key === 'username') return { ...column, sort: sortColumn('username', 'Username') }
    if (column.key === 'role') return { ...column, sort: sortColumn('role', 'Role') }
    if (column.key === 'status') return { ...column, sort: sortColumn('status', 'Status') }
    if (column.key === 'lastLogin')
      return { ...column, sort: sortColumn('lastLogin', 'Last login') }
    return column
  })
  columns.push({
    key: 'actions',
    header: 'Actions',
    width: '7.5rem',
    align: 'left',
    cell: (user) => (
      <span className="flex items-center justify-start gap-1">
        <Link
          className={buttonClassName({ variant: 'primary', size: 'sm' })}
          to={paths.userEdit(user.id)}
        >
          Edit
        </Link>
        <ActionMenu
          label={`More actions for ${user.name}`}
          items={[
            {
              key: 'status',
              label: user.deactivatedAt ? 'Enable' : 'Disable',
              icon: user.deactivatedAt ? 'checkCircle' : 'xCircle',
              onSelect: () => toggleStatus(user),
            },
            {
              key: 'reset',
              label: 'Reset Password',
              icon: 'lock',
              variant: 'destructive',
              onSelect: () => setResetFor(user),
            },
          ]}
        />
      </span>
    ),
  })
  const sortedUsers = sortTableRows(users, sort, (user, key) => {
    if (key === 'name') return user.name
    if (key === 'username') return user.username
    if (key === 'role') return ROLE_LABELS[user.role]
    if (key === 'status') return user.deactivatedAt ? 'Disabled' : 'Active'
    return user.lastLogin ?? null
  })
  return (
    <div className="mx-auto flex max-w-page-wide flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      <Card className="p-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-text-primary">User Management</h1>
            <p className="mt-1 text-sm text-text-secondary">
              Add, disable and reset the accounts of the clinic team. Disabled accounts stay listed
              and can't sign in.
            </p>
          </div>
          <Link className={buttonClassName({ variant: 'primary' })} to={paths.userNew}>
            <Icon name="userCog" />
            Add User
          </Link>
        </div>
      </Card>
      <ResetPasswordDialog
        user={resetFor}
        viewer={viewer}
        onClose={() => setResetFor(null)}
        onDone={(user) => {
          setResetFor(null)
          notify.success(`Password reset. ${user.name} must change it at the next sign-in.`, {
            id: `user-reset-${user.id}`,
          })
          reload()
        }}
      />
      <Card aria-labelledby="users-title">
        <CardHeader
          titleId="users-title"
          title="Accounts"
          description={`${users.length} account${users.length === 1 ? '' : 's'}`}
          icon={<Icon name="userCog" />}
        />
        <CardBody>
          {users.length ? (
            <DataTable
              caption="User accounts"
              columns={columns}
              rows={sortedUsers}
              rowKey={(user) => user.id}
              fixedLayout
              minTableWidth="64rem"
            />
          ) : (
            <EmptyState
              icon="userCog"
              title="No user accounts"
              description="Add the first account."
            />
          )}
        </CardBody>
      </Card>
    </div>
  )
}

function ResetPasswordDialog({
  user,
  viewer,
  onClose,
  onDone,
}: {
  user: User | null
  viewer: SessionUser
  onClose: () => void
  onDone: (user: User) => void
}) {
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string>()
  const [saving, setSaving] = useState(false)
  function close() {
    setPassword('')
    setError(undefined)
    onClose()
  }
  async function submit(event: FormEvent) {
    event.preventDefault()
    if (!user) return
    if (password.trim().length < 8) {
      notify.checkFields()
      return setError('Use at least 8 characters.')
    }
    setSaving(true)
    try {
      await resetPassword(user.id, password, viewer)
      setPassword('')
      setError(undefined)
      onDone(user)
    } catch (cause) {
      notify.apiError(cause, 'The password could not be reset. Please try again.')
    } finally {
      setSaving(false)
    }
  }
  return (
    <Modal open={Boolean(user)} title={`Reset password for ${user?.name ?? ''}`} onClose={close}>
      <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
        <p className="text-sm text-text-secondary">
          Set a temporary password and tell {user?.name} in private. They must change it at the next
          sign-in. It is not shown again.
        </p>
        <Input
          label="Temporary password"
          type="password"
          autoComplete="new-password"
          required
          value={password}
          error={error}
          onChange={(event) => setPassword(event.target.value)}
        />
        <div className="flex flex-wrap justify-end gap-2">
          <Button variant="neutral" onClick={close} data-autofocus>
            Cancel
          </Button>
          <Button type="submit" variant="primary" loading={saving}>
            Reset Password
          </Button>
        </div>
      </form>
    </Modal>
  )
}

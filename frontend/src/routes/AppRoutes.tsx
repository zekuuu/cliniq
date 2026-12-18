import { lazy, Suspense, useEffect, type ComponentType, type ReactNode } from 'react'
import { Navigate, Route, Routes, useLocation, useParams } from 'react-router'
import { AppShell } from '../layouts/AppShell'
import type { NavKey } from '../layouts/navigation'
import type { SessionUser } from '../lib/data'
import type { UserRole } from '../types/entities'
import { NotFoundPage } from './NotFoundPage'
import { paths } from './paths'
import { Card, Skeleton } from '../components'
import { LoginPage } from '../features/auth/LoginPage'
import { ForcePasswordChangePage } from '../features/auth/ForcePasswordChangePage'
import { RequiredAuthenticatorSetup } from '../features/auth/RequiredAuthenticatorSetup'

/**
 * The route table (Development-Phases.md §0: path-based routes, React Router).
 *
 * - Each screen is its own lazy chunk, so opening the Dashboard doesn't download screens that
 *   haven't been visited (Performance NFR, 4GB-RAM workstation).
 * - Role access is declared on the route (`roles`) and enforced by one guard, so "who can open
 *   what" is readable in this file alone. Screens still keep their own role checks as a second
 *   layer, since the backend will enforce roles independently anyway.
 * - Every screen renders inside the App Shell (sidebar, header with Log out).
 */

/** Lazily loads a named page export as its own chunk. */
function page<K extends string, P>(load: () => Promise<Record<K, ComponentType<P>>>, name: K) {
  return lazy(async () => {
    const loaded = await load()
    // Undefined when main.tsx is already reloading for an update (ADR-097): keep the skeleton
    // until the reload lands instead of throwing a TypeError at the error page.
    return loaded ? { default: loaded[name] } : new Promise<never>(() => {})
  })
}

const DashboardPage = page(() => import('../features/dashboard/DashboardPage'), 'DashboardPage')
const CalendarPage = page(() => import('../features/dashboard/CalendarPage'), 'CalendarPage')
const StudentImportPage = page(
  () => import('../features/student-records/StudentImportPage'),
  'StudentImportPage',
)
const StudentListPage = page(
  () => import('../features/student-records/StudentListPage'),
  'StudentListPage',
)
const StudentFormPage = page(
  () => import('../features/student-records/StudentFormPage'),
  'StudentFormPage',
)
const IncompleteRecordsQueuePage = page(
  () => import('../features/student-records/IncompleteRecordsQueuePage'),
  'IncompleteRecordsQueuePage',
)
const StudentProfilePage = page(
  () => import('../features/student-records/StudentProfilePage'),
  'StudentProfilePage',
)
const StaffListPage = page(() => import('../features/staff-records/StaffListPage'), 'StaffListPage')
const StaffProfilePage = page(
  () => import('../features/staff-records/StaffProfilePage'),
  'StaffProfilePage',
)
const StaffFormPage = page(() => import('../features/staff-records/StaffFormPage'), 'StaffFormPage')
const StaffImportPage = page(
  () => import('../features/staff-records/StaffImportPage'),
  'StaffImportPage',
)
const StaffIncompleteRecordsPage = page(
  () => import('../features/staff-records/StaffIncompleteRecordsPage'),
  'StaffIncompleteRecordsPage',
)
const VisitLogListPage = page(
  () => import('../features/clinic-visits/VisitLogListPage'),
  'VisitLogListPage',
)
const NewVisitEntryPage = page(
  () => import('../features/clinic-visits/NewVisitEntryPage'),
  'NewVisitEntryPage',
)
const VisitDetailPage = page(
  () => import('../features/clinic-visits/VisitDetailPage'),
  'VisitDetailPage',
)
const ExcuseLetterPage = page(
  () => import('../features/clinic-visits/ExcuseLetterPage'),
  'ExcuseLetterPage',
)
const IncidentEntryPage = page(
  () => import('../features/emergency-response/IncidentEntryPage'),
  'IncidentEntryPage',
)
const IncidentLogListPage = page(
  () => import('../features/emergency-response/IncidentLogListPage'),
  'IncidentLogListPage',
)
const InventoryListPage = page(
  () => import('../features/inventory/InventoryListPage'),
  'InventoryListPage',
)
const InventoryHistoryPage = page(
  () => import('../features/inventory/InventoryHistoryPage'),
  'InventoryHistoryPage',
)
const InventoryFormPage = page(
  () => import('../features/inventory/InventoryFormPage'),
  'InventoryFormPage',
)
const InventoryDispensePage = page(
  () => import('../features/inventory/InventoryDispensePage'),
  'InventoryDispensePage',
)
const FollowUpListPage = page(
  () => import('../features/emergency-response/FollowUpListPage'),
  'FollowUpListPage',
)
const ReportsPage = page(() => import('../features/reports/ReportsPage'), 'ReportsPage')
const AdminReportsPage = page(
  () => import('../features/reports/AdminReportsPage'),
  'AdminReportsPage',
)
const SettingsPage = page(() => import('../features/settings/SettingsPage'), 'SettingsPage')
const SportsReportListPage = page(
  () => import('../features/reports/SportsReportListPage'),
  'SportsReportListPage',
)
const SportsReportPage = page(
  () => import('../features/reports/SportsReportPage'),
  'SportsReportPage',
)
const SportsReportFormPage = page(
  () => import('../features/reports/SportsReportFormPage'),
  'SportsReportFormPage',
)
const ParentNotificationPage = page(
  () => import('../features/emergency-response/ParentNotificationPage'),
  'ParentNotificationPage',
)
const IncidentReportPage = page(
  () => import('../features/emergency-response/IncidentReportPage'),
  'IncidentReportPage',
)
const UserListPage = page(() => import('../features/user-management/UserListPage'), 'UserListPage')
const UserFormPage = page(() => import('../features/user-management/UserFormPage'), 'UserFormPage')
const BackupStatusPage = page(
  () => import('../features/backup/BackupStatusPage'),
  'BackupStatusPage',
)
const AuditLogPage = page(() => import('../features/audit-log/AuditLogPage'), 'AuditLogPage')
const ArchivePage = page(() => import('../features/archive/ArchivePage'), 'ArchivePage')
const ChangePasswordPage = page(
  () => import('../features/auth/ChangePasswordPage'),
  'ChangePasswordPage',
)
const PrivacyPolicyPage = page(
  () => import('../features/legal/PrivacyPolicyPage'),
  'PrivacyPolicyPage',
)

type Viewer = { viewer: SessionUser }

function StudentProfileRoute({ viewer }: Viewer) {
  const { studentId } = useParams()
  return <StudentProfilePage viewer={viewer} studentId={studentId} />
}

function StudentEditRoute({ viewer }: Viewer) {
  const { studentId } = useParams()
  return <StudentFormPage viewer={viewer} studentId={studentId} />
}

function StaffProfileRoute({ viewer }: Viewer) {
  const { personnelId } = useParams()
  return <StaffProfilePage viewer={viewer} personnelId={personnelId!} />
}

function StaffEditRoute({ viewer }: Viewer) {
  const { personnelId } = useParams()
  return <StaffFormPage viewer={viewer} personnelId={personnelId} />
}

function IncidentCompleteRoute({ viewer }: Viewer) {
  const { incidentId } = useParams()
  return <IncidentEntryPage viewer={viewer} incidentId={incidentId} />
}

function VisitDetailRoute({ viewer }: Viewer) {
  const { visitId } = useParams()
  return <VisitDetailPage viewer={viewer} visitId={visitId} />
}

function ExcuseLetterRoute({ viewer }: Viewer) {
  const { visitId } = useParams()
  return <ExcuseLetterPage viewer={viewer} visitId={visitId} />
}
function IncidentNotificationRoute({ viewer }: Viewer) {
  const { incidentId } = useParams()
  return <ParentNotificationPage viewer={viewer} incidentId={incidentId} />
}
function IncidentReportRoute({ viewer }: Viewer) {
  const { incidentId } = useParams()
  return <IncidentReportPage viewer={viewer} incidentId={incidentId} />
}
function SportsReportRoute({ viewer }: Viewer) {
  const { reportId } = useParams()
  return <SportsReportPage reportId={reportId} viewer={viewer} />
}
function SportsReportEditRoute({ viewer }: Viewer) {
  const { reportId } = useParams()
  return <SportsReportFormPage reportId={reportId} viewer={viewer} />
}
function UserFormRoute({ viewer }: Viewer) {
  const { userId } = useParams()
  return <UserFormPage userId={userId} viewer={viewer} />
}
/**
 * Every app route requires a signed-in account (ADR-002, security clarification). Without one the
 * visitor goes to Login, which returns them here afterwards.
 */
function RequireLogin() {
  const location = useLocation()
  return (
    <Navigate to={paths.login} replace state={{ from: `${location.pathname}${location.search}` }} />
  )
}

interface AppRoute {
  path: string
  /** Browser-tab label, paired with the route so it changes with the active screen. */
  title: string
  roles: UserRole[]
  /** Sidebar item highlighted while this screen is open. */
  nav: NavKey | null
  render: (viewer: SessionUser) => ReactNode
}

function PageTitle({ children, title }: { children: ReactNode; title: string }) {
  useEffect(() => {
    document.title = `CLINIQ — ${title}`
  }, [title])

  return children
}

const APP_ROUTES: AppRoute[] = [
  {
    path: paths.dashboard,
    title: 'Clinic Overview',
    roles: ['staff', 'admin'],
    nav: 'dashboard',
    render: (viewer) => <DashboardPage viewer={viewer} />,
  },
  {
    path: paths.calendar,
    title: 'Activity calendar',
    roles: ['staff', 'admin'],
    nav: 'calendar',
    render: (viewer) => <CalendarPage viewer={viewer} />,
  },
  {
    path: paths.students,
    title: 'Student List',
    // ADR-038: the Admin reads the Student List, Student Profile, Incident Log and Incident Report.
    roles: ['staff', 'admin'],
    nav: 'students',
    render: (viewer) => <StudentListPage viewer={viewer} />,
  },
  {
    path: paths.studentNew,
    title: 'Add Student',
    roles: ['staff'],
    nav: 'students',
    render: (viewer) => <StudentFormPage viewer={viewer} />,
  },
  {
    path: paths.incompleteRecords,
    title: 'Incomplete Records',
    roles: ['staff'],
    nav: 'students',
    render: (viewer) => <IncompleteRecordsQueuePage viewer={viewer} />,
  },
  {
    path: '/students/:studentId',
    title: 'Student Profile',
    roles: ['staff', 'admin'],
    nav: 'students',
    render: (viewer) => <StudentProfileRoute viewer={viewer} />,
  },
  {
    path: '/students/:studentId/edit',
    title: 'Edit Student',
    roles: ['staff'],
    nav: 'students',
    render: (viewer) => <StudentEditRoute viewer={viewer} />,
  },
  // ADR-043: staff patients, School Clinician only (the Admin is redirected like any Staff-only screen).
  {
    path: paths.staff,
    title: 'Staff List',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffListPage viewer={viewer} />,
  },
  {
    path: paths.staffNew,
    title: 'Add Staff',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffFormPage viewer={viewer} />,
  },
  {
    path: paths.staffImport,
    title: 'Import Staff List',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffImportPage viewer={viewer} />,
  },
  {
    path: paths.staffIncomplete,
    title: 'Incomplete Staff Records',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffIncompleteRecordsPage viewer={viewer} />,
  },
  {
    path: '/staff/:personnelId',
    title: 'Staff Profile',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffProfileRoute viewer={viewer} />,
  },
  {
    path: '/staff/:personnelId/edit',
    title: 'Edit Staff',
    roles: ['staff'],
    nav: 'staff',
    render: (viewer) => <StaffEditRoute viewer={viewer} />,
  },
  {
    path: paths.visits,
    title: 'Visit Log',
    roles: ['staff'],
    nav: 'visits',
    render: () => <VisitLogListPage />,
  },
  {
    path: '/visits/new',
    title: 'New Visit',
    roles: ['staff'],
    nav: 'visits',
    render: (viewer) => <NewVisitEntryPage viewer={viewer} />,
  },
  {
    path: '/visits/:visitId',
    title: 'Visit Details',
    roles: ['staff'],
    nav: 'visits',
    render: (viewer) => <VisitDetailRoute viewer={viewer} />,
  },
  {
    path: '/visits/:visitId/excuse-letter',
    title: 'Excuse Letter',
    roles: ['staff'],
    nav: 'visits',
    render: (viewer) => <ExcuseLetterRoute viewer={viewer} />,
  },
  {
    path: paths.incidents,
    title: 'Incident Log',
    roles: ['staff', 'admin'],
    nav: 'incidents',
    render: (viewer) => <IncidentLogListPage viewer={viewer} />,
  },
  {
    path: '/incidents/new',
    title: 'Report Incident',
    roles: ['staff'],
    nav: 'incidents',
    render: (viewer) => <IncidentEntryPage viewer={viewer} />,
  },
  {
    path: '/incidents/:incidentId/complete',
    title: 'Complete Incident',
    roles: ['staff'],
    nav: 'incidents',
    render: (viewer) => <IncidentCompleteRoute viewer={viewer} />,
  },
  {
    path: '/incidents/notifications',
    title: 'Parent Notifications',
    roles: ['staff'],
    nav: 'incidents',
    render: (viewer) => <IncidentNotificationRoute viewer={viewer} />,
  },
  {
    path: '/incidents/:incidentId/notifications',
    title: 'Parent Notifications',
    roles: ['staff'],
    nav: 'incidents',
    render: (viewer) => <IncidentNotificationRoute viewer={viewer} />,
  },
  {
    path: '/incidents/report',
    title: 'Incident Report',
    roles: ['staff', 'admin'],
    nav: 'incidents',
    render: (viewer) => <IncidentReportRoute viewer={viewer} />,
  },
  {
    path: '/incidents/:incidentId/report',
    title: 'Incident Report',
    roles: ['staff', 'admin'],
    nav: 'incidents',
    render: (viewer) => <IncidentReportRoute viewer={viewer} />,
  },
  {
    path: paths.studentImport,
    title: 'Import Student List',
    roles: ['staff'],
    nav: 'students',
    render: (viewer) => <StudentImportPage viewer={viewer} />,
  },
  {
    path: paths.inventory,
    title: 'Inventory',
    roles: ['staff'],
    nav: 'inventory',
    render: () => <InventoryListPage />,
  },
  {
    path: paths.inventoryNew,
    title: 'Add Inventory Item',
    roles: ['staff'],
    nav: 'inventory',
    render: () => <InventoryFormPage />,
  },
  {
    path: paths.inventoryHistory,
    title: 'Inventory Usage History',
    roles: ['staff'],
    nav: 'inventory',
    render: () => <InventoryHistoryPage />,
  },
  {
    path: '/inventory/dispense',
    title: 'Dispense Item',
    roles: ['staff'],
    nav: 'inventory',
    render: () => <InventoryDispensePage />,
  },
  {
    path: paths.followUps,
    title: 'Follow-Ups',
    roles: ['staff'],
    nav: 'followUps',
    render: () => <FollowUpListPage />,
  },
  {
    path: paths.reports,
    title: 'Reports',
    roles: ['staff', 'admin'],
    nav: 'reports',
    // ADR-077: the Admin gets the month drop-down and the view-only monthly reports, nothing else.
    render: (viewer) =>
      viewer.role === 'admin' ? (
        <AdminReportsPage viewer={viewer} />
      ) : (
        <ReportsPage viewer={viewer} />
      ),
  },
  // Sports Reports (ADR-034): the clinician's only; the Admin/Principal can't open them.
  {
    path: paths.sportsReports,
    title: 'Sports Reports',
    roles: ['staff'],
    nav: 'reports',
    render: (viewer) => <SportsReportListPage viewer={viewer} />,
  },
  {
    path: paths.sportsReportNew,
    title: 'New Sports Report',
    roles: ['staff'],
    nav: 'reports',
    render: (viewer) => <SportsReportFormPage viewer={viewer} />,
  },
  {
    path: '/reports/sports/:reportId',
    title: 'Sports Report',
    roles: ['staff'],
    nav: 'reports',
    render: (viewer) => <SportsReportRoute viewer={viewer} />,
  },
  {
    path: '/reports/sports/:reportId/edit',
    title: 'Edit Sports Report',
    roles: ['staff'],
    nav: 'reports',
    render: (viewer) => <SportsReportEditRoute viewer={viewer} />,
  },
  {
    path: paths.auditLog,
    title: 'Audit Log',
    roles: ['staff', 'admin'],
    nav: 'auditLog',
    render: (viewer) => <AuditLogPage viewer={viewer} />,
  },
  {
    path: paths.archive,
    title: 'Archive',
    // Read-only for both; the Admin sees no Staff tab (ADR-038, ADR-043).
    roles: ['staff', 'admin'],
    nav: 'archive',
    render: (viewer) => <ArchivePage viewer={viewer} />,
  },
  {
    path: paths.changePassword,
    title: 'Change Password',
    roles: ['staff', 'admin'],
    nav: null,
    render: (viewer) => <ChangePasswordPage viewer={viewer} />,
  },
  {
    path: paths.privacyPolicy,
    title: 'Privacy Policy',
    roles: ['staff', 'admin'],
    nav: null,
    render: (viewer) => <PrivacyPolicyPage viewer={viewer} />,
  },
  {
    path: paths.users,
    title: 'User Accounts',
    roles: ['admin'],
    nav: 'accounts',
    render: (viewer) => <UserListPage viewer={viewer} />,
  },
  {
    path: paths.userNew,
    title: 'Add User',
    roles: ['admin'],
    nav: 'accounts',
    render: (viewer) => <UserFormPage viewer={viewer} />,
  },
  {
    path: '/users/:userId/edit',
    title: 'Edit User',
    roles: ['admin'],
    nav: 'accounts',
    render: (viewer) => <UserFormRoute viewer={viewer} />,
  },
  {
    path: paths.backup,
    title: 'Backup',
    // ADR-037: the Admin/Principal gets Backup too, with the same abilities as Staff.
    roles: ['staff', 'admin'],
    nav: 'backup',
    render: () => <BackupStatusPage />,
  },
  {
    // ADR-078: the idle sign-out minutes. Staff edit; the Admin reads.
    path: paths.settings,
    title: 'Settings',
    roles: ['staff', 'admin'],
    nav: 'settings',
    render: (viewer) => <SettingsPage viewer={viewer} />,
  },
]

function RouteLoading() {
  return (
    <div
      className="mx-auto flex max-w-page-wide flex-col gap-4 px-4 pt-10 pb-8 sm:px-8"
      aria-busy="true"
    >
      <p className="sr-only" role="status">
        Loading screen…
      </p>
      <Card className="p-5">
        <Skeleton className="h-7 w-56 max-w-full" />
        <Skeleton className="mt-2 h-4 w-96 max-w-full" />
      </Card>
      <Card className="p-5">
        <Skeleton className="h-10 w-full" />
        <Skeleton className="mt-4 h-40 w-full" />
      </Card>
    </div>
  )
}

function withShell(
  user: SessionUser,
  nav: NavKey | null,
  content: ReactNode,
  onLogout: (idleMinutes?: number) => void,
) {
  return (
    <AppShell user={user} active={nav} onLogout={onLogout}>
      {content}
    </AppShell>
  )
}

export function AppRoutes({
  user,
  onLogout,
  onLogin = () => {},
  signedOutAfterMinutes = null,
}: {
  /** Set after an idle sign-out, so Login can say how many minutes (ADR-078). */
  signedOutAfterMinutes?: number | null
  /** `null` until someone signs in; every route except Login and Force Password Change then redirects to Login. */
  user: SessionUser | null
  /** `idleMinutes` when the Admin was signed out for inactivity (ADR-048). */
  onLogout: (idleMinutes?: number) => void
  onLogin?: (user: SessionUser) => void
}) {
  if (user?.requiresAuthenticatorSetup) {
    return <RequiredAuthenticatorSetup user={user} onComplete={onLogin} onLogout={onLogout} />
  }
  return (
    <Routes>
      <Route
        path={paths.login}
        element={
          <PageTitle title="Sign In">
            <LoginPage onLogin={onLogin} signedOutAfterMinutes={signedOutAfterMinutes} />
          </PageTitle>
        }
      />
      <Route
        path={paths.forcePasswordChange}
        element={
          <PageTitle title="Change Password">
            <ForcePasswordChangePage onComplete={onLogin} />
          </PageTitle>
        }
      />
      {APP_ROUTES.map((route) => {
        if (!user) {
          // The privacy notice is static and holds no student data, so Login can link to it.
          const element =
            route.path === paths.privacyPolicy ? (
              <PageTitle title={route.title}>
                <main id="main-content" className="min-h-dvh bg-surface">
                  <Suspense fallback={<RouteLoading />}>
                    <PrivacyPolicyPage viewer={null} />
                  </Suspense>
                </main>
              </PageTitle>
            ) : (
              <RequireLogin />
            )
          return <Route key={route.path} path={route.path} element={element} />
        }
        const allowed = route.roles.includes(user.role)
        const content = (
          <PageTitle title={route.title}>
            <Suspense fallback={<RouteLoading />}>{route.render(user)}</Suspense>
          </PageTitle>
        )
        return (
          <Route
            key={route.path}
            path={route.path}
            element={
              !allowed ? (
                // ADR-077: a Staff-only report route (the Sports Report) sends the Admin to the Admin's Reports page.
                <Navigate
                  to={route.path.startsWith(`${paths.reports}/`) ? paths.reports : paths.dashboard}
                  replace
                />
              ) : (
                withShell(user, route.nav, content, onLogout)
              )
            }
          />
        )
      })}
      <Route
        path="/visits/pe-referral"
        element={
          user ? (
            withShell(
              user,
              null,
              <PageTitle title="Page Not Found">
                <NotFoundPage home={paths.dashboard} />
              </PageTitle>,
              onLogout,
            )
          ) : (
            <RequireLogin />
          )
        }
      />
      <Route
        path="*"
        element={
          user ? (
            withShell(
              user,
              null,
              <PageTitle title="Page Not Found">
                <NotFoundPage home={paths.dashboard} />
              </PageTitle>,
              onLogout,
            )
          ) : (
            <RequireLogin />
          )
        }
      />
    </Routes>
  )
}

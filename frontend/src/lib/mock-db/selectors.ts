import { SYMPTOM } from '../labels'
import type { FollowUpDueState } from '../../components/status/followUp'
import type { InventoryFlag } from '../../components/status/inventory'
import { addDays, diffDays, formatDateTime, isWithin } from '../dates'
import { fullLrnMatchesSearch, maskLrn, STUDENT_SEARCH_MIN_LENGTH } from '../lrn'
import {
  compareByLastName,
  formatPersonName,
  formatShortName,
  nameMatches,
  type NameParts,
} from '../personName'
import type {
  AuditActionType,
  AuditLogEntry,
  BackupLog,
  FollowUp,
  ISODate,
  InventoryItem,
  PatientRef,
  PatientSearchResult,
  Personnel,
  PersonnelSearchResult,
  Student,
  StudentListRef,
  StudentListRow,
  StudentSearchResult,
  UserRole,
} from '../../types/entities'
import type { DbState, PersonnelReview, RecordReview, SeedPersonnel, SeedStudent } from './types'

/**
 * SELECTORS: every derived value the screens show is computed here, from raw records, on every
 * read. Nothing below is stored in `mock-db.json`, and no component recomputes any of it. That's
 * what keeps every screen in sync: change a raw record and every count, flag, and status follows.
 *
 * All pure functions of (state, today, config), so they're unit-testable with a hand-built state.
 */

export const dateOf = (timestamp: string): ISODate => timestamp.slice(0, 10)

// ---- Audit log ------------------------------------------------------------------------------

export const auditTargetTypes = [
  'student',
  'visit',
  'incident',
  'inventory',
  'user',
  'report',
  'backup',
  'follow-up',
  'calendar-event',
  'sports-report',
  'staff',
  'backup-location',
  'school-year',
  'holiday-sync',
] as const

export type AuditTargetType = (typeof auditTargetTypes)[number]

export interface AuditLogQuery {
  from: ISODate
  to: ISODate
  userId: string
  actionTypes: ReadonlyArray<AuditActionType>
  targetTypes: ReadonlyArray<AuditTargetType>
}

export interface AuditLogRow {
  id: string
  timestamp: ISODate
  dateTime: string
  userId: string
  userName: string
  userRole: UserRole | null
  actionType: AuditActionType
  /** What changed, by field name only (never values); absent when the action and target say it all. */
  summary?: string
  target: {
    /** Filter/module bucket. */
    type: AuditTargetType
    /** The exact record kind as recorded, e.g. `incident-stage-2` or `excuse-letter`. */
    recordType: string
    /** Display word for the kind of record, e.g. "Incident" or "Excuse letter". */
    kind: string
    id: string
    /** Short identifier shown beside the kind (masked LRN, item or report name); may be empty. */
    label: string
    /** Set for a student-related record: links to that student's profile (by internal id). */
    studentId?: string
  } | null
}

export interface AuditLogList {
  rows: AuditLogRow[]
  users: Array<{ id: string; name: string }>
}

function auditTargetType(target: NonNullable<AuditLogEntry['targetRecord']>): AuditTargetType {
  if (target.type.startsWith('inventory')) return 'inventory'
  if (target.type === 'followup') return 'follow-up'
  // Incident stage saves and sign-offs are recorded against the incident itself.
  if (target.type.startsWith('incident-stage') || target.type === 'incident-report')
    return 'incident'
  if (auditTargetTypes.includes(target.type as AuditTargetType))
    return target.type as AuditTargetType
  return 'report'
}

const AUDIT_RECORD_KINDS: Record<string, string> = {
  student: 'Student',
  visit: 'Visit',
  incident: 'Incident',
  'incident-stage-1': 'Incident',
  'incident-stage-2': 'Incident',
  'incident-report': 'Incident report',
  'incident-escalation': 'Incident escalation',
  'parent-notification': 'Parent notification',
  'excuse-letter': 'Excuse letter',
  'pe-sports-referral': 'PE/Sports referral',
  inventory: 'Inventory',
  'inventory-restock': 'Inventory',
  'inventory-dispense': 'Inventory',
  'inventory-dispensation': 'Inventory',
  'inventory-adjustment': 'Inventory',
  user: 'User',
  'follow-up': 'Follow-up',
  followup: 'Follow-up',
  report: 'Report',
  backup: 'Backup',
  'issue-report': 'Issue report',
  'calendar-event': 'Calendar event',
  'sports-report': 'Sports Report',
  staff: 'Staff',
  'backup-location': 'Backup location',
  'school-year': 'School year',
  'print-document': 'Printed document',
  'holiday-sync': 'Holiday sync',
}

const REPORT_NAMES: Record<string, string> = {
  monthly: 'Monthly report',
  incident: 'Incident register',
  health_summary: `${SYMPTOM} summary`,
}

/**
 * A short, privacy-safe identifier for an audited record, shown beside its kind ("Visit · LRN 000000250009").
 * Internal ids (`visit-0001`) never reach the screen. Students appear by full LRN here (review round 2, R33,
 * Zean: "display it"; dated notes on ADR-040 and ADR-044), never by name.
 * A human-facing reference number is a backend-phase follow-up (Frontend-Issues-and-TODOs.md).
 */
/**
 * Built once per Audit Log read: with five years of records (about 12,000 entries, panel review 5.6)
 * a per-entry `find` over visits made the screen take seconds.
 */
function auditLookups(state: DbState) {
  const patientOf = (records: ReadonlyArray<PatientRef & { id: string }>) =>
    new Map<string, PatientRef>(records.map((record) => [record.id, record]))
  return {
    state,
    students: studentsById(state),
    personnel: new Map(state.personnel.map((person) => [person.id, person])),
    visits: patientOf(state.visits),
    incidents: patientOf(state.incidents),
    followUps: patientOf(state.followUps),
  }
}

function auditTargetIdentifier(
  lookups: ReturnType<typeof auditLookups>,
  target: NonNullable<AuditLogEntry['targetRecord']>,
  type: AuditTargetType,
): { label: string; studentId?: string } {
  const { state, students } = lookups
  const patient: PatientRef | undefined =
    type === 'student'
      ? { studentId: target.id, personnelId: null }
      : type === 'staff'
        ? { studentId: null, personnelId: target.id }
        : type === 'visit'
          ? lookups.visits.get(target.id)
          : type === 'incident'
            ? lookups.incidents.get(target.id)
            : type === 'follow-up'
              ? lookups.followUps.get(target.id)
              : undefined
  if (patient?.studentId) {
    const student = students.get(patient.studentId)
    return student ? { label: student.lrn, studentId: patient.studentId } : { label: '' }
  }
  // A staff patient appears by Staff No., never by name (ADR-043 item 6).
  if (patient?.personnelId)
    return { label: lookups.personnel.get(patient.personnelId)?.staffNumber ?? '' }
  if (patient) return { label: '' }
  if (type === 'inventory')
    return { label: state.inventoryItems.find((item) => item.id === target.id)?.name ?? '' }
  if (type === 'user')
    return { label: state.users.find((user) => user.id === target.id)?.name ?? '' }
  if (type === 'sports-report')
    return {
      label:
        state.frontendOnly.sportsReports.find((report) => report.id === target.id)?.title ?? '',
    }
  if (type === 'calendar-event')
    return {
      label: state.frontendOnly.calendarEvents.find((event) => event.id === target.id)?.title ?? '',
    }
  if (type === 'school-year') return { label: 'School year dates' }
  if (type === 'backup-location')
    return {
      label:
        state.frontendOnly.backupLocations.find((location) => location.id === target.id)?.label ??
        '',
    }
  if (target.type === 'report') return { label: REPORT_NAMES[target.id] ?? '' }
  if (target.type === 'print-document') return { label: target.id }
  if (target.type === 'backup')
    return { label: /^\d{4}-\d{2}-\d{2}T/.test(target.id) ? formatDateTime(target.id) : '' }
  return { label: '' }
}

function auditTarget(
  lookups: ReturnType<typeof auditLookups>,
  target: NonNullable<AuditLogEntry['targetRecord']>,
): NonNullable<AuditLogRow['target']> {
  const type = auditTargetType(target)
  return {
    type,
    recordType: target.type,
    kind: AUDIT_RECORD_KINDS[target.type] ?? 'Record',
    id: target.id,
    ...auditTargetIdentifier(lookups, target, type),
  }
}

/** Resolves audit actors and privacy-safe targets before a screen can render them. */
export function auditLogList(state: DbState, query: AuditLogQuery): AuditLogList {
  const usersById = new Map(state.users.map((user) => [user.id, user]))
  const lookups = auditLookups(state)
  const rows = state.auditLog
    .map((entry, index): AuditLogRow => ({
      id: `${entry.timestamp}|${entry.userId}|${entry.actionType}|${index}`,
      timestamp: dateOf(entry.timestamp),
      dateTime: entry.timestamp,
      userId: entry.userId,
      userName: usersById.get(entry.userId)?.name ?? 'Unknown user',
      userRole: usersById.get(entry.userId)?.role ?? null,
      actionType: entry.actionType,
      ...(entry.summary ? { summary: entry.summary } : {}),
      target: entry.targetRecord ? auditTarget(lookups, entry.targetRecord) : null,
    }))
    .filter((row) => row.timestamp >= query.from && row.timestamp <= query.to)
    .filter((row) => !query.userId || row.userId === query.userId)
    .filter((row) => query.actionTypes.length === 0 || query.actionTypes.includes(row.actionType))
    .filter(
      (row) =>
        query.targetTypes.length === 0 ||
        (row.target && query.targetTypes.includes(row.target.type)),
    )
    .sort((a, b) => b.dateTime.localeCompare(a.dateTime))
  return {
    rows,
    users: state.users
      .map((user) => ({ id: user.id, name: user.name }))
      .sort((a, b) => a.name.localeCompare(b.name)),
  }
}

// ---- Students ------------------------------------------------------------------------------

/**
 * Required fields per Module 2 ("full name, grade level, emergency contact, allergies,
 * conditions"). OPEN QUESTION: `allergies`/`medicalConditions` are string arrays, and an empty
 * array can't tell "none" from "not yet recorded", so those two can't be checked until the API
 * contract distinguishes them.
 */
export function missingRequiredFields(student: SeedStudent): string[] {
  const missing: string[] = []
  if (!student.firstName.trim()) missing.push('First name')
  if (!student.lastName.trim()) missing.push('Last name')
  if (!student.gradeLevel.trim()) missing.push('Grade level')
  if (student.sex !== 'male' && student.sex !== 'female') missing.push('Sex')
  // Review round 2, R14 (decision 2): no birthdate makes the record incomplete; saving never blocks (ADR-054, ADR-051).
  if (!student.birthDate) missing.push('Birthdate')
  if (!student.emergencyContacts.length) missing.push('Emergency contact')
  student.emergencyContacts.forEach((contact, index) => {
    const prefix =
      student.emergencyContacts.length === 1
        ? 'Emergency contact'
        : `Emergency contact ${index + 1}`
    if (!contact.name.trim()) missing.push(`${prefix} name`)
    if (!contact.relationship.trim()) missing.push(`${prefix} relationship`)
    if (!contact.phone.trim()) missing.push(`${prefix} phone`)
  })
  return missing
}

/** The §5 `Student` shape, with `recordComplete` and `fullName` derived rather than stored. */
export function toStudent(student: SeedStudent): Student {
  return {
    ...student,
    fullName: formatPersonName(student),
    displayName: formatShortName(student),
    sex: student.sex ?? 'female',
    recordComplete: missingRequiredFields(student).length === 0,
  }
}

/** A stored staff record with its derived `fullName` (ADR-064). */
export function toPersonnel(person: SeedPersonnel): Personnel {
  return { ...person, fullName: formatPersonName(person), displayName: formatShortName(person) }
}

/** A student on a multi-student screen: the list's columns and the masked LRN, nothing else (API contract Q2, ADR-038, ADR-057). */
export function toStudentRow(student: SeedStudent, fullLrn = false): StudentListRow {
  const { id, lrn, fullName, displayName, gradeLevel, archived, recordComplete } =
    toStudent(student)
  return {
    id,
    lrn: fullLrn ? lrn : maskLrn(lrn),
    fullName,
    displayName,
    gradeLevel,
    archived,
    recordComplete,
  }
}

export function toListRef(student: Pick<Student, 'id' | 'lrn'>): StudentListRef {
  // Only id + LRN leave this function. The name is dropped on purpose (ADR-004).
  return { id: student.id, lrn: student.lrn }
}

export function studentsById(state: DbState): Map<string, SeedStudent> {
  return new Map(state.students.map((s) => [s.id, s]))
}

export function activeStudents(state: DbState): SeedStudent[] {
  return state.students.filter((s) => !s.archived)
}

/**
 * Active students whose LRN starts with the typed digits or shows them in its last 4 (ADR-087), or
 * whose name contains the query, ignoring case. Spaces and dashes in a typed LRN are ignored. LRN
 * matches come first, then by name. Capped, so a search never reads as a roster (ADR-028).
 */
export function searchStudents(state: DbState, query: string, limit = 8): StudentSearchResult[] {
  const q = query.trim().toLowerCase()
  if (q.length < STUDENT_SEARCH_MIN_LENGTH) return []
  const digits = q.replace(/[\s-]/g, '')
  // Only a query of digits, spaces and dashes can be an LRN; "an-" stays a name search.
  const lrnQuery = /^[\d\s-]+$/.test(q) && digits.length > 0
  return activeStudents(state)
    .map((s) => ({ s, byLrn: lrnQuery && fullLrnMatchesSearch(s.lrn, digits) }))
    .filter(({ s, byLrn }) => byLrn || nameMatches(formatPersonName(s), q))
    .sort((a, b) => Number(b.byLrn) - Number(a.byLrn) || compareByLastName(a.s, b.s))
    .slice(0, limit)
    .map(({ s }) => ({
      id: s.id,
      lrn: s.lrn,
      fullName: formatPersonName(s),
      displayName: formatShortName(s),
      gradeLevel: s.gradeLevel,
    }))
}

// ---- Personnel: staff patients (ADR-043) ----------------------------------------------------

/**
 * What a staff record still lacks (ADR-067): a sex (only records saved before ADR-063) and at least one
 * emergency contact. Mirrors the student check, minus the Registrar import: saving never blocks on these.
 */
export function missingStaffFields(person: Pick<Personnel, 'sex' | 'emergencyContacts'>): string[] {
  const missing: string[] = []
  if (!person.sex) missing.push('Sex')
  if (!person.emergencyContacts.length) missing.push('Emergency contact')
  return missing
}

export interface StaffIncompleteRow {
  person: Personnel
  missingFields: string[]
  review: PersonnelReview | null
  status: 'open' | 'resolved'
}

/** The staff Incomplete Records page (ADR-067): as the student queue, open until Edit Staff saves the record complete. */
export function staffIncompleteQueue(state: DbState): StaffIncompleteRow[] {
  const reviews = new Map(
    (state.frontendOnly.personnelReviews ?? []).map((r) => [r.personnelId, r]),
  )
  return [...activePersonnel(state)].sort(compareByLastName).flatMap((person) => {
    const missingFields = missingStaffFields(person)
    const review = reviews.get(person.id) ?? null
    const resolved = Boolean(review?.resolvedAt)
    if (!missingFields.length && !resolved) return []
    return [{ person, missingFields, review, status: resolved ? 'resolved' : 'open' }]
  })
}

export function activePersonnel(state: DbState): Personnel[] {
  return state.personnel.filter((p) => !p.archived).map(toPersonnel)
}

/**
 * Active staff whose Staff No. starts with the typed value ("STF-0007", or its digits "0007") or
 * whose name contains the query. Capped like the student search; nothing medical.
 */
export function searchPersonnel(state: DbState, query: string, limit = 8): PersonnelSearchResult[] {
  const q = query.trim().toLowerCase()
  if (q.length < STUDENT_SEARCH_MIN_LENGTH) return []
  // Only a query with a digit can be a Staff No., so "st" stays a name search.
  const number = /\d/.test(q) ? q.toUpperCase().replace(/\s/g, '') : null
  return activePersonnel(state)
    .map((p) => ({
      p,
      byNumber:
        number !== null &&
        (p.staffNumber.startsWith(number) || p.staffNumber.slice(4).startsWith(number)),
    }))
    .filter(({ p, byNumber }) => byNumber || nameMatches(p.fullName, q))
    .sort((a, b) => Number(b.byNumber) - Number(a.byNumber) || compareByLastName(a.p, b.p))
    .slice(0, limit)
    .map(({ p }) => ({
      id: p.id,
      staffNumber: p.staffNumber,
      fullName: p.fullName,
      displayName: p.displayName,
      type: p.type,
    }))
}

/** One box for students and staff (ADR-043 item 5): both searches, labelled, by last name, capped at `limit`. */
export function searchPatients(state: DbState, query: string, limit = 8): PatientSearchResult[] {
  const names = new Map<string, NameParts>(
    [...state.students, ...state.personnel].map((record) => [record.id, record]),
  )
  return [
    ...searchStudents(state, query, limit).map((s) => ({ kind: 'student' as const, ...s })),
    ...searchPersonnel(state, query, limit).map((p) => ({ kind: 'personnel' as const, ...p })),
  ]
    .sort((a, b) => compareByLastName(names.get(a.id)!, names.get(b.id)!))
    .slice(0, limit)
}

/** Department or role values already used, for the Staff Form's suggestions (D4). */
/** Departments or roles in use, by staff type, so the form suggests only the chosen type's (Zean, November 5, 2026). */
export function personnelDepartments(state: DbState): Record<string, string[]> {
  const byType: Record<string, Set<string>> = {}
  for (const p of state.personnel)
    if (p.department) (byType[p.type] ??= new Set()).add(p.department)
  return Object.fromEntries(
    Object.entries(byType).map(([type, set]) => [
      type,
      [...set].sort((a, b) => a.localeCompare(b)),
    ]),
  )
}

/** The Students / Staff split of any set of clinical records (ADR-043 item 8). */
export function patientSplit(records: ReadonlyArray<PatientRef>): {
  students: number
  staff: number
} {
  const staff = records.filter((r) => r.personnelId !== null).length
  return { students: records.length - staff, staff }
}

/**
 * The New Visit complaint suggestions: the predefined visit complaint types plus every complaint
 * already saved on a visit, merged case-insensitively (a predefined type keeps its own spelling,
 * otherwise the most recent spelling wins). Ranked by how many visits used it, then by how recently;
 * never-used predefined types come last, alphabetically.
 */
export function complaintSuggestions(state: DbState): string[] {
  const pool = new Map<
    string,
    { label: string; count: number; last: string; predefined: boolean }
  >()
  for (const { label } of state.frontendOnly.visitComplaintTypes)
    pool.set(label.toLowerCase(), { label, count: 0, last: '', predefined: true })
  for (const v of state.visits) {
    const label = v.complaint.trim()
    if (!label) continue
    const key = label.toLowerCase()
    const entry = pool.get(key) ?? { label, count: 0, last: '', predefined: false }
    entry.count += 1
    if (v.dateTime > entry.last) {
      entry.last = v.dateTime
      if (!entry.predefined) entry.label = label
    }
    pool.set(key, entry)
  }
  return [...pool.values()]
    .sort(
      (a, b) => b.count - a.count || b.last.localeCompare(a.last) || a.label.localeCompare(b.label),
    )
    .map((entry) => entry.label)
}

/** School order: Kinder comes before Grade 1, not alphabetically after Grade 12. */
export function compareGradeLevels(a: string, b: string): number {
  const rank = (level: string) => (level === 'Kinder' ? 0 : 1)
  return rank(a) - rank(b) || a.localeCompare(b, undefined, { numeric: true })
}

export function gradeLevels(state: DbState): string[] {
  const levels = new Set(state.students.map((s) => s.gradeLevel).filter(Boolean))
  return [...levels].sort(compareGradeLevels)
}

// ---- Incomplete Records Review Queue (#9) ---------------------------------------------------

export interface IncompleteRecordRow {
  student: StudentListRow
  missingFields: string[]
  review: RecordReview | null
  status: 'open' | 'resolved'
}

/**
 * Queue rows: every active student whose record is currently incomplete, plus records Staff has
 * marked resolved. "Open" = incomplete and not yet resolved. The Dashboard's pending-records card
 * counts exactly these open rows, so the two screens can't disagree.
 */
export function incompleteRecordQueue(state: DbState, fullLrn = false): IncompleteRecordRow[] {
  const reviews = new Map(state.frontendOnly.recordReviews.map((r) => [r.studentId, r]))
  return [...activeStudents(state)].sort(compareByLastName).flatMap((student) => {
    const missingFields = missingRequiredFields(student)
    const review = reviews.get(student.id) ?? null
    const resolved = Boolean(review?.resolvedAt)
    if (!missingFields.length && !resolved) return []
    return [
      {
        student: toStudentRow(student, fullLrn),
        missingFields,
        review,
        status: resolved ? 'resolved' : 'open',
      },
    ]
  })
}

export function pendingRecordCount(state: DbState): number {
  return incompleteRecordQueue(state).filter((row) => row.status === 'open').length
}

// ---- Frequent visitors ---------------------------------------------------------------------

export interface FrequentVisitor {
  student: StudentListRef
  visitCount: number
}

/**
 * Students at or over `frequentVisitorMinVisits` in the range. Without a range, the default window
 * is the last `frequentVisitorWindowDays` days. A warning only, never a diagnosis (Module 9).
 */
export function frequentVisitors(
  state: DbState,
  range?: { from: ISODate; to: ISODate },
): FrequentVisitor[] {
  const { from, to } = range ?? {
    from: addDays(state.today, -(state.config.frequentVisitorWindowDays - 1)),
    to: state.today,
  }
  const byId = studentsById(state)
  const counts = new Map<string, number>()
  for (const v of countedVisits(state))
    // Students only (ADR-043 item 8): a staff visit has no student.
    if (v.studentId && isWithin(dateOf(v.dateTime), from, to))
      counts.set(v.studentId, (counts.get(v.studentId) ?? 0) + 1)
  return [...counts.entries()]
    .filter(([, n]) => n >= state.config.frequentVisitorMinVisits)
    .flatMap(([id, visitCount]) => {
      const student = byId.get(id)
      return student ? [{ student: toListRef(student), visitCount }] : []
    })
    .sort((a, b) => b.visitCount - a.visitCount || a.student.lrn.localeCompare(b.student.lrn))
}

// ---- Follow-ups ------------------------------------------------------------------------------

/**
 * How close a *pending* follow-up is to its date (ADR-051): Upcoming before it, Due today on it, Due
 * for the next `overdueAfterDays` days, then Overdue. Null once it's resolved.
 */
export function followUpDueState(
  followUp: FollowUp,
  today: ISODate,
  overdueAfterDays: number,
): FollowUpDueState | null {
  if (followUp.status !== 'pending') return null
  const passed = diffDays(followUp.followUpDate, today)
  return passed < 0
    ? 'upcoming'
    : passed === 0
      ? 'due_today'
      : passed <= overdueAfterDays
        ? 'due'
        : 'overdue'
}

export const AUTO_CLOSED_REASON = (days: number) =>
  `No response (closed automatically after ${days} days)`

/**
 * ADR-051: a pending follow-up more than `followUpAutoCloseDays` past its date reads as Missed with a
 * "no response" note. Computed on every read in the mock (the backend will need a daily job, `LATER`),
 * so the stored record stays pending and nothing is written by reading.
 */
/**
 * A follow-up rescheduled from this one exists: same patient, record and reason, created later. There
 * is no link field (the approved ERD has none).
 */
export function hasLaterFollowUp(followUps: FollowUp[], followUp: FollowUp): boolean {
  const after = followUps.slice(followUps.findIndex((f) => f.id === followUp.id) + 1)
  return after.some(
    (f) =>
      f.reason === followUp.reason &&
      f.studentId === followUp.studentId &&
      f.personnelId === followUp.personnelId &&
      f.relatedRecord?.type === followUp.relatedRecord?.type &&
      f.relatedRecord?.id === followUp.relatedRecord?.id &&
      !(f.status === 'cancelled' && f.statusReason === 'Undo reschedule'),
  )
}

export function withAutoClosedFollowUps(
  followUps: FollowUp[],
  today: ISODate,
  autoCloseDays: number,
): FollowUp[] {
  return followUps.map((f) =>
    f.status === 'pending' && diffDays(f.followUpDate, today) > autoCloseDays
      ? { ...f, status: 'missed', statusReason: AUTO_CLOSED_REASON(autoCloseDays) }
      : f,
  )
}

/** Pending follow-ups due on or before today + the upcoming window (overdue ones stay listed). */
export function dueFollowUps(state: DbState): FollowUp[] {
  const horizon = addDays(state.today, state.config.upcomingFollowUpDays)
  return state.followUps
    .filter((f) => f.status === 'pending' && f.followUpDate <= horizon)
    .sort((a, b) => a.followUpDate.localeCompare(b.followUpDate))
}

// ---- Inventory -------------------------------------------------------------------------------

export interface InventoryStatus {
  flags: InventoryFlag[]
  /** Usable, non-expired stock. Kept as `currentStock` for existing screen consumers. */
  currentStock: number
  expiredStock: number
  totalOnHand: number
  /** Earliest usable expiry, or null for a non-expiring item/no usable stock. */
  expirationDate: ISODate | null
  oldestExpiredDate: ISODate | null
  /** Negative = already expired; null if no usable batch expires. */
  daysUntilExpiry: number | null
  belowZero: boolean
}

/**
 * Low stock = at or below the threshold (ADR-051: stock exactly at it counts as low).
 * Low-stock and expiry flags are independent and can both apply (Module 8, stock flow step 5).
 */
export function inventoryStatus(
  item: InventoryItem,
  today: ISODate,
  expiryWarningDays: number,
): InventoryStatus {
  const expired = item.batches.filter(
    (batch) => batch.quantity > 0 && batch.expirationDate !== null && batch.expirationDate < today,
  )
  const usable = item.batches.filter(
    (batch) => !(batch.expirationDate !== null && batch.expirationDate < today),
  )
  const datedUsable = usable.filter((batch) => batch.quantity > 0 && batch.expirationDate !== null)
  const expirationDate = datedUsable.map((batch) => batch.expirationDate!).sort()[0] ?? null
  const oldestExpiredDate = expired.map((batch) => batch.expirationDate!).sort()[0] ?? null
  const daysUntilExpiry = expirationDate ? diffDays(today, expirationDate) : null
  const currentStock = usable.reduce((sum, batch) => sum + batch.quantity, 0)
  const expiredStock = expired.reduce((sum, batch) => sum + batch.quantity, 0)
  const flags: InventoryFlag[] = []
  if (currentStock <= item.lowStockThreshold) flags.push('low_stock')
  if (expiredStock > 0) flags.push('expired')
  else if (daysUntilExpiry !== null && daysUntilExpiry <= expiryWarningDays)
    flags.push('nearing_expiration')
  return {
    flags,
    currentStock,
    expiredStock,
    totalOnHand: item.batches.reduce((sum, batch) => sum + batch.quantity, 0),
    expirationDate,
    oldestExpiredDate,
    daysUntilExpiry,
    belowZero: item.batches.some((batch) => batch.quantity < 0),
  }
}

export function inventoryStatusFor(state: DbState, item: InventoryItem): InventoryStatus {
  return inventoryStatus(item, state.today, state.config.expiryWarningDays)
}

export function lowStockCount(state: DbState): number {
  return state.inventoryItems.filter((i) =>
    inventoryStatusFor(state, i).flags.includes('low_stock'),
  ).length
}

// ---- Backups -------------------------------------------------------------------------------

export interface BackupStatus {
  latest: BackupLog | null
  /** The latest run succeeded but nobody has checked it yet. */
  needsVerification: boolean
  /** The most recent failed run, if the latest run isn't it. */
  recentFailure: BackupLog | null
  history: BackupLog[]
}

export function backupStatus(state: DbState): BackupStatus {
  const history = [...state.backupLogs].reverse().sort((a, b) => b.lastRun.localeCompare(a.lastRun))
  const latest = history[0] ?? null
  return {
    latest,
    needsVerification: Boolean(latest && latest.status === 'ok' && !latest.verifiedByUserId),
    recentFailure: history.find((b) => b.status === 'failed') ?? null,
    history,
  }
}

// ---- Reports ---------------------------------------------------------------------------------

/**
 * Visits that count in totals, trends, the calendar and reports. A visit escalated to an incident is
 * left out, so the event counts once, as the incident (ADR-036, D3). It stays in lists with a chip.
 * Visits marked "Entered in error" are already gone from every read (`view()` in api.ts).
 */
export function countedVisits(state: DbState) {
  return state.visits.filter((v) => !v.escalatedIncidentId)
}

/**
 * Students in the clinic now: today's visits "Resting in clinic" with no Time out (panel review VS-1).
 * Only today's, so a visit left without a Time out yesterday doesn't keep a student "in the clinic".
 */
export function inClinicNow(state: DbState) {
  return state.visits.filter(
    (v) =>
      v.disposition === 'resting_in_clinic' && !v.timeOut && dateOf(v.dateTime) === state.today,
  )
}

/** One possible cluster: how many students with the same complaint and grade in the window (ADR-050). */
export interface ClusterAlert {
  complaint: string
  gradeLevel: string
  students: number
  from: ISODate
  to: ISODate
}

/**
 * ADR-050: `clusterMinStudents` or more different students with the same complaint and the same grade
 * (the grade at the time, ADR-047) within the last `clusterWindowDays` calendar days, today included.
 * Visits (escalated ones counted once, as the incident) and incidents; students only. A flag, nothing more.
 */
export function clusterAlerts(state: DbState): ClusterAlert[] {
  const { clusterMinStudents, clusterWindowDays } = state.config
  const from = addDays(state.today, -(clusterWindowDays - 1))
  const to = state.today
  const grades = new Map(state.students.map((student) => [student.id, student.gradeLevel]))
  const groups = new Map<string, { complaint: string; gradeLevel: string; students: Set<string> }>()
  const records = [
    ...countedVisits(state).map((v) => ({
      studentId: v.studentId,
      date: dateOf(v.dateTime),
      complaint: v.complaint,
      grade: v.gradeLevelAtTime,
    })),
    ...state.incidents.map((i) => ({
      studentId: i.studentId,
      date: dateOf(i.time),
      complaint: i.complaint,
      grade: i.gradeLevelAtTime,
    })),
  ]
  for (const record of records) {
    if (!record.studentId || !isWithin(record.date, from, to)) continue
    const gradeLevel = record.grade ?? grades.get(record.studentId) ?? ''
    const key = `${record.complaint.trim().toLowerCase()}|${gradeLevel}`
    const group = groups.get(key) ?? {
      complaint: record.complaint.trim(),
      gradeLevel,
      students: new Set<string>(),
    }
    group.students.add(record.studentId)
    groups.set(key, group)
  }
  return [...groups.values()]
    .filter((group) => group.students.size >= clusterMinStudents)
    .map((group) => ({
      complaint: group.complaint,
      gradeLevel: group.gradeLevel,
      students: group.students.size,
      from,
      to,
    }))
    .sort(
      (a, b) =>
        b.students - a.students ||
        compareGradeLevels(a.gradeLevel, b.gradeLevel) ||
        a.complaint.localeCompare(b.complaint),
    )
}

/** `month` is "YYYY-MM". */
export function monthlyCounts(state: DbState, month: string) {
  return {
    visits: countedVisits(state).filter((v) => v.dateTime.startsWith(month)).length,
    incidents: state.incidents.filter((i) => i.time.startsWith(month)).length,
    followUps: state.followUps.filter((f) => f.followUpDate.startsWith(month)).length,
  }
}

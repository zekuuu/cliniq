import { symptom } from '../../lib/labels'
import { useId, useRef, useState, type ChangeEvent, type FormEvent, type ReactNode } from 'react'
import { cleanComplaint, COMPLAINT_MAX_LENGTH } from '../../lib/complaints'
import { useLocation, useSearchParams } from 'react-router'
import {
  FIELD_HALF,
  FORM_DIVIDER,
  FormSection,
  BackButton,
  Button,
  Card,
  CardBody,
  CardHeader,
  Combobox,
  DatePicker,
  EmptyState,
  ErrorState,
  Icon,
  Input,
  StayHomeField,
  ItemsGivenField,
  ListRow,
  RowList,
  SegmentedControl,
  Select,
  Skeleton,
  StatusBadge,
  PatientPicker,
  SelectWithOther,
  VitalsWarning,
  type ItemLineDraft,
  type StatusMap,
} from '../../components'
import { useAsyncData } from '../../hooks/useAsyncData'
import { useCancelNavigation } from '../../hooks/useCancelNavigation'
import { ErrorSummary } from '../../components/forms/ErrorSummary'
import { paths } from '../../routes/paths'
import { notify } from '../../lib/notify'
import { scrollToTop } from '../../lib/scrollToTop'
import { CHOOSE_STUDENT_MESSAGE, useIdentifiedStudent } from '../../hooks/useIdentifiedStudent'
import { addDays, formatDateTime, formatTime, todayISO } from '../../lib/dates'
import { draftsFrom, formatItemGiven } from '../../lib/itemsGiven'
import {
  ageGroupOf,
  readingText,
  takenReadings,
  type ReadingKey,
  type ReadingValues,
} from '../../lib/vitals'
import {
  type AgeGroup,
  getMockSessionUser,
  StockRuleError,
  type SessionUser,
  type VitalsWarningRanges,
} from '../../lib/data'
import type {
  CalledContact,
  HospitalReferral,
  Incident,
  ParentNotificationOutcome,
} from '../../types/entities'
import {
  completeStageTwoIncident,
  fetchIncidentEntryContext,
  findIncidentPatient,
  searchIncidentPatients,
  saveStageOneIncident,
  type EscalationPrefill,
  type IncidentEntryContext,
} from './api/incidentEntryApi'
import { CalledContactField } from './CalledContactField'
import {
  calledContactText,
  OUTCOME_LABELS,
  PARENT_NOTIFICATION_OUTCOMES,
  initialCalledDraft,
  resolveCalledContact,
  type CalledContactDraft,
  type CalledContactErrors,
} from './notificationOutcomes'
import { StudentAlertCard } from './StudentAlertCard'
import { contactNoun, patientLine, patientRefOf, type Patient } from '../../lib/patients'
import type { PatientRef } from '../../types/entities'
import { FromVisit } from './FromVisit'

type ScreenStage = 'stage1' | 'stage2'
type IncidentStatus = 'needs_completion' | 'in_progress' | 'complete'

const incidentStatusMap = {
  needs_completion: {
    label: 'Needs completion',
    tone: 'warning',
    icon: 'alertTriangle',
    variant: 'soft',
  },
  in_progress: { label: 'In progress', tone: 'info', icon: 'clock', variant: 'soft' },
  complete: { label: 'Complete', tone: 'success', icon: 'checkCircle', variant: 'soft' },
} satisfies StatusMap<IncidentStatus>

/** Suggestions only; any text is accepted (D11). */
const BODY_PART_SUGGESTIONS = [
  'Head',
  'Face',
  'Neck',
  'Chest',
  'Abdomen',
  'Back',
  'Arm',
  'Hand',
  'Leg',
  'Foot',
]

interface Errors extends CalledContactErrors {
  complaint?: string
  incidentTime?: string
  arrivedAtClinic?: string
  oxygenSaturationPct?: string
  itemsGiven?: string
  referralDestination?: string
  departureClock?: string
  followUpReason?: string
  noFurtherActionReason?: string
}

function IncidentSkeleton({ back }: { back: ReactNode }) {
  return (
    <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      {back}
      <div aria-hidden="true" className="flex flex-col gap-4">
        <Card className="p-5">
          <Skeleton className="h-7 w-64 max-w-full" />
          <Skeleton className="mt-2 h-4 w-80 max-w-full" />
        </Card>
        <Card className="p-5">
          <div className="flex flex-col gap-4">
            <Skeleton className="h-9 w-full" />
            <Skeleton className="h-24 w-full" />
            <Skeleton className="h-10 w-56 max-w-full" />
          </div>
        </Card>
      </div>
    </div>
  )
}

function TextareaField({
  label,
  placeholder,
  value,
  onChange,
  error,
  required,
  rows = 4,
}: {
  label: string
  placeholder?: string
  value: string
  onChange: (value: string) => void
  error?: string
  required?: boolean
  rows?: number
}) {
  const id = useId()
  const errorId = error ? `${id}-error` : undefined
  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id} className="text-sm font-semibold text-text-primary">
        {label}
        {required && <span className="text-error"> *</span>}
      </label>
      <textarea
        id={id}
        placeholder={placeholder}
        rows={rows}
        required={required}
        value={value}
        aria-invalid={error ? true : undefined}
        aria-describedby={errorId}
        onChange={(event) => onChange(event.target.value)}
        className={`resize-y rounded-md border bg-background px-3 py-2 text-sm text-text-primary shadow-card transition-colors duration-150 hover:border-brand-green motion-reduce:transition-none ${
          error ? 'border-error' : 'border-border'
        }`}
      />
      {error && (
        <p id={errorId} role="alert" className="text-xs font-semibold text-error">
          {error}
        </p>
      )}
    </div>
  )
}

/** No reading is required ("don't force all 4"); a taken oximeter reading must be a whole percent. */
function readingErrors(readings: ReadingValues): Errors {
  const value = readings.oxygenSaturationPct.trim()
  if (value && !(Number.isInteger(Number(value)) && Number(value) >= 0 && Number(value) <= 100))
    return { oxygenSaturationPct: 'Enter the oxygen saturation as a whole percent from 0 to 100.' }
  return {}
}

function validateStageOne(complaint: string): Errors {
  const next: Errors = {}
  if (!cleanComplaint(complaint)) next.complaint = `Choose the emergency ${symptom}.`
  return next
}

function localNow(): string {
  return new Date()
    .toLocaleString('sv-SE', { timeZone: 'Asia/Manila', hour12: false })
    .replace(' ', 'T')
    .slice(0, 16)
}

function eventIso(date: string, clock: string): string {
  return `${date}T${clock}:00+08:00`
}

function isFuture(value: string): boolean {
  const parsed = Date.parse(value)
  return !Number.isFinite(parsed) || parsed > Date.now()
}

/** The readings saved on a record, for the Stage 2 summary: "37.2 °C · 98%", or none taken. */
function readingSummary(vitals: Incident['vitals']): string {
  const taken = takenReadings(vitals)
  return taken.length
    ? taken.map(([key, value]) => readingText(key, value)).join(' · ')
    : 'No readings taken'
}

/**
 * The four optional Stage 2 readings, in the logbook's order. Never collapsed: in an
 * emergency they are the main data. Temperature and pulse keep the non-blocking unusual-value warning;
 * the oximeter has none until the clinician gives a range (`vitalsWarningRanges.oxygenSaturationPct`).
 */
function ReadingsFields({
  values,
  onChange,
  error,
  ranges,
  ageGroup,
  times,
  onTimeChange,
  today,
}: {
  values: ReadingValues
  onChange: (key: ReadingKey, value: string) => void
  error?: string
  ranges: VitalsWarningRanges
  /** For the usual-range note (ADR-051); null until the patient is picked. */
  ageGroup: AgeGroup | null
  times: Partial<Record<ReadingKey, string>>
  onTimeChange: (key: ReadingKey, value: string) => void
  today: string
}) {
  const timeFields = (key: ReadingKey, name: string) =>
    values[key].trim() ? (
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:col-span-2">
        <DatePicker
          label={`${name} taken on`}
          value={times[key]?.slice(0, 10) ?? today}
          max={today}
          onChange={(date) => onTimeChange(key, `${date}T${times[key]?.slice(11, 16) ?? '00:00'}`)}
        />
        <Input
          type="time"
          label={`${name} taken at`}
          value={times[key]?.slice(11, 16) ?? ''}
          onChange={(event) =>
            onTimeChange(key, `${times[key]?.slice(0, 10) ?? today}T${event.target.value}`)
          }
        />
      </div>
    ) : null
  return (
    <fieldset className="flex flex-col gap-3">
      <legend className="mb-1 text-sm font-semibold text-text-primary">
        Readings{' '}
        <span className="font-normal text-text-secondary">
          (optional; take what the case needs)
        </span>
      </legend>
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <Input
          type="number"
          step="0.1"
          inputMode="decimal"
          label="Temperature (°C)"
          value={values.temperatureC}
          onChange={(event) => onChange('temperatureC', event.target.value)}
        />
        {timeFields('temperatureC', 'Temperature')}
        <Input
          type="number"
          inputMode="numeric"
          label="Pulse (bpm)"
          value={values.pulseBpm}
          onChange={(event) => onChange('pulseBpm', event.target.value)}
        />
        {timeFields('pulseBpm', 'Pulse')}
        <Input
          label="Blood pressure (mmHg)"
          value={values.bloodPressure}
          onChange={(event) => onChange('bloodPressure', event.target.value)}
        />
        {timeFields('bloodPressure', 'Blood pressure')}
        <Input
          type="number"
          step="1"
          min={0}
          max={100}
          inputMode="numeric"
          label="Oxygen saturation (%)"
          value={values.oxygenSaturationPct}
          onChange={(event) => onChange('oxygenSaturationPct', event.target.value)}
          error={error}
        />
        {timeFields('oxygenSaturationPct', 'Oxygen saturation')}
      </div>
      <VitalsWarning readings={values} ranges={ranges} ageGroup={ageGroup} />
    </fieldset>
  )
}

/**
 * Incident Entry (Screen #16 / #16b, Reference 5). Stage 1 needs only the patient and complaint;
 * Stage 2 completes the same incident with readings, treatment, referral,
 * notifications, and an optional follow-up.
 */
export function IncidentEntryPage({
  viewer = getMockSessionUser(),
  incidentId,
}: {
  viewer?: SessionUser
  /** Reopens this saved incident at Stage 2 (Screen #16b). */
  incidentId?: string
}) {
  // "Escalate to incident" (ADR-036): `?fromVisit=` from Visit Details, or what New Visit typed, in router state.
  const [searchParams] = useSearchParams()
  const fromVisit = searchParams.get('fromVisit') ?? undefined
  const staffId = searchParams.get('staff') ?? undefined
  const studentId = searchParams.get('student') ?? undefined
  const prefill = (useLocation().state as { escalate?: EscalationPrefill } | null)?.escalate
  const { data, status, reload } = useAsyncData(
    `incident-entry|${incidentId ?? ''}|${fromVisit ?? ''}|${staffId ?? ''}|${studentId ?? ''}|${prefill ? JSON.stringify(prefill) : ''}`,
    () =>
      fetchIncidentEntryContext(
        incidentId,
        incidentId ? undefined : { visitId: fromVisit, prefill, staffId, studentId },
      ),
  )

  const back = <BackButton fallback={paths.incidents} />

  if (status === 'error') {
    return (
      <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
        {back}
        <ErrorState asPageTitle title="Unable to load the incident form." onRetry={reload} />
      </div>
    )
  }
  if (!data) {
    return (
      <>
        <p className="sr-only" role="status">
          Loading incident form…
        </p>
        <IncidentSkeleton back={back} />
      </>
    )
  }
  return (
    <IncidentEntryForm
      key={data.incident?.id ?? data.student?.id ?? 'unidentified'}
      viewer={viewer}
      data={data}
    />
  )
}

function vital(incident: Incident | null, key: string): string {
  const value = incident?.vitals[key]
  return value === undefined ? '' : String(value)
}

/** A saved record's readings as form values; blank where none was taken. */
function savedReadings(incident: Incident | null): ReadingValues {
  return {
    temperatureC: vital(incident, 'temperatureC'),
    pulseBpm: vital(incident, 'pulseBpm'),
    bloodPressure: vital(incident, 'bloodPressure'),
    oxygenSaturationPct: vital(incident, 'oxygenSaturationPct'),
  }
}

/**
 * What an escalated visit carries into Stage 1 (ADR-036): the complaint when it is on the incident list,
 * otherwise it goes into Additional notes so nothing typed is lost; and the temperature.
 */
function escalationStart(data: IncidentEntryContext) {
  const escalation = data.escalation
  if (!escalation) return { complaint: '', temperatureC: '', notes: '' }
  const typed = escalation.complaint.trim()
  const match = data.complaintTypes.find((type) => type.toLowerCase() === typed.toLowerCase())
  return {
    complaint: match ?? '',
    temperatureC: escalation.temperatureC === null ? '' : String(escalation.temperatureC),
    notes: match || !typed ? '' : `Visit ${symptom}: ${typed}`,
  }
}

function IncidentEntryForm({ viewer, data }: { viewer: SessionUser; data: IncidentEntryContext }) {
  const today = todayISO()
  const existing = data.incident
  const start = escalationStart(data)
  const identified = useIdentifiedStudent<Patient, PatientRef>(data.student, findIncidentPatient)
  const student = identified.student
  const [stage, setStage] = useState<ScreenStage>(existing ? 'stage2' : 'stage1')
  const [incident, setIncident] = useState<Incident | null>(existing)
  const [completed, setCompleted] = useState(existing?.stage === 2)
  const [initialEvent] = useState(() => existing?.time ?? data.escalation?.time ?? localNow())
  const [eventDate, setEventDate] = useState(initialEvent.slice(0, 10))
  const [eventClock, setEventClock] = useState(initialEvent.slice(11, 16))
  const [arrivalDate, setArrivalDate] = useState(existing?.arrivedAtClinic?.slice(0, 10) ?? '')
  const [arrivalClock, setArrivalClock] = useState(existing?.arrivedAtClinic?.slice(11, 16) ?? '')
  const [readingTimes, setReadingTimes] = useState<Partial<Record<ReadingKey, string>>>(() =>
    Object.fromEntries(
      (['temperatureC', 'pulseBpm', 'bloodPressure', 'oxygenSaturationPct'] as ReadingKey[]).map(
        (key) => [
          key,
          (
            existing?.readingTimes?.[key] ??
            (existing?.vitals[key] !== undefined ? existing.time : localNow())
          ).slice(0, 16),
        ],
      ),
    ),
  )
  // The vitals note reads the age on the incident's own day (ADR-054), not today's.
  const incidentDate = eventDate
  const [complaint, setComplaint] = useState(existing?.complaint ?? start.complaint)
  const [readings, setReadings] = useState<ReadingValues>(() =>
    existing
      ? savedReadings(existing)
      : { ...savedReadings(null), temperatureC: start.temperatureC },
  )
  const occurredAt = eventIso(eventDate, eventClock)
  const arrivedAtClinic = arrivalDate && arrivalClock ? eventIso(arrivalDate, arrivalClock) : null
  const [generalNotes, setGeneralNotes] = useState(existing?.generalNotes ?? start.notes)
  const [treatmentNotes, setTreatmentNotes] = useState(vital(existing, 'treatmentNotes'))
  const savedReferral = existing?.hospitalReferral ?? null
  const [referToHospital, setReferToHospital] = useState(Boolean(savedReferral))
  const [referralDestination, setReferralDestination] = useState(savedReferral?.destination ?? '')
  const [transportMode, setTransportMode] = useState(savedReferral?.transportMode ?? '')
  const [departureDate, setDepartureDate] = useState(
    savedReferral?.departureTime.slice(0, 10) ?? '',
  )
  const [departureClock, setDepartureClock] = useState(
    savedReferral?.departureTime.slice(11, 16) ?? '',
  )
  const [notificationOutcome, setNotificationOutcome] =
    useState<ParentNotificationOutcome>('reached')
  const [notificationDetail, setNotificationDetail] = useState('')
  // null means the default: the primary contact of the student picked so far, or "Other" when none.
  const [calledDraftEdit, setCalledDraft] = useState<CalledContactDraft | null>(null)
  const calledDraft = calledDraftEdit ?? initialCalledDraft(student?.emergencyContacts ?? [])
  const [notifications, setNotifications] = useState<
    Array<{
      outcome: ParentNotificationOutcome
      timestamp: string
      detail: string
      calledContact: CalledContact
    }>
  >([])
  const [bodyPart, setBodyPart] = useState(existing?.bodyPart ?? '')
  const [needsFollowUp, setNeedsFollowUp] = useState(false)
  const [followUpDate, setFollowUpDate] = useState(addDays(today, 1))
  const [followUpReason, setFollowUpReason] = useState('')
  const [followUpNotes, setFollowUpNotes] = useState('')
  const [followUpStayHome, setFollowUpStayHome] = useState({ checked: false, note: '' })
  const [lines, setLines] = useState<ItemLineDraft[]>(() => draftsFrom(existing?.itemsGiven ?? []))
  const [errors, setErrors] = useState<Errors>({})
  const [savingStageOne, setSavingStageOne] = useState(false)
  const [savingStageTwo, setSavingStageTwo] = useState(false)
  const invalidRef = useRef<HTMLFormElement>(null)
  const departureClockRef = useRef<HTMLInputElement>(null)
  // After Save Stage 1 or Complete (professor's consultation, November 6, 2026): the result is a
  // toast and the page goes back to the top (ADR-083). A failure shows an error summary linking each
  // field, plus one "check the fields" toast.
  const [summary, setSummary] = useState({ messages: [] as string[], attempt: 0 })
  const reportErrors = (messages: Array<string | undefined>) => {
    notify.checkFields()
    setSummary((current) => ({
      messages: messages.filter((m): m is string => Boolean(m)),
      attempt: current.attempt + 1,
    }))
  }
  const reportSaved = () => {
    setSummary((current) => ({ ...current, messages: [] }))
    scrollToTop()
  }
  const readingsChanged = (from: Incident | null) =>
    Object.entries(savedReadings(from)).some(
      ([key, value]) => readings[key as ReadingKey] !== value,
    )
  // Stage 1 typed but not saved, or Stage 2 changed from the saved incident but not completed.
  const stageOneDirty =
    !incident &&
    (complaint !== '' ||
      occurredAt.slice(0, 16) !== initialEvent.slice(0, 16) ||
      generalNotes.trim() !== '' ||
      Boolean(data.escalation))
  const stageTwoDirty =
    incident !== null &&
    !completed &&
    (readingsChanged(incident) ||
      occurredAt.slice(0, 16) !== incident.time.slice(0, 16) ||
      (arrivedAtClinic?.slice(0, 16) ?? null) !==
        (incident.arrivedAtClinic?.slice(0, 16) ?? null) ||
      treatmentNotes !== vital(incident, 'treatmentNotes') ||
      referToHospital ||
      notifications.length > 0 ||
      notificationDetail.trim() !== '' ||
      bodyPart !== (incident.bodyPart ?? '') ||
      generalNotes !== (incident.generalNotes ?? '') ||
      needsFollowUp ||
      lines.length !== incident.itemsGiven.length)
  const { cancel, discardDialog } = useCancelNavigation(
    paths.incidents,
    stageOneDirty || stageTwoDirty,
  )

  function setReading(key: ReadingKey, value: string) {
    setReadings((current) => ({ ...current, [key]: value }))
    if (key === 'oxygenSaturationPct')
      setErrors((current) => ({ ...current, oxygenSaturationPct: undefined }))
  }

  // Stage 2's care, call and referral are all optional (Zean, November 5, 2026; ADR-065 reverses panel
  // review IN-3 and its "Nothing further was needed or done" tick).

  const statusValue: IncidentStatus = completed
    ? 'complete'
    : incident
      ? 'in_progress'
      : 'needs_completion'

  async function onStageOneSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    // Stage 1 is saved once; a second submit would create a duplicate incident.
    if (incident) return
    const nextErrors = validateStageOne(complaint)
    if (!eventDate || !eventClock || isFuture(occurredAt))
      nextErrors.incidentTime = 'Enter a date and time that is not in the future.'
    const studentOk = identified.validate()
    setErrors(nextErrors)
    if (Object.keys(nextErrors).length || !studentOk)
      return reportErrors([
        studentOk ? undefined : CHOOSE_STUDENT_MESSAGE,
        ...Object.values(nextErrors),
      ])
    setSavingStageOne(true)
    try {
      const target = await identified.resolve()
      if (!target) return
      const saved = await saveStageOneIncident(
        {
          ...patientRefOf(target),
          complaint: cleanComplaint(complaint),
          generalNotes,
          time: occurredAt.slice(0, 16) === initialEvent.slice(0, 16) ? initialEvent : occurredAt,
          carriedTemperatureC: data.escalation?.temperatureC,
          // Linked only to a saved visit of the same patient (the data layer checks).
          sourceVisitId:
            data.escalation?.visitId &&
            (data.escalation.studentId ?? data.escalation.personnelId) === target.id
              ? data.escalation.visitId
              : undefined,
        },
        viewer,
      )
      setIncident(saved)
      setReadingTimes((current) => ({
        ...current,
        ...Object.fromEntries(
          Object.entries(saved.readingTimes ?? {}).map(([key, value]) => [key, value.slice(0, 16)]),
        ),
      }))
      setStage('stage2')
      notify.success('Incident Stage 1 saved', {
        id: 'incident-stage-1',
        description: 'This incident still needs completion.',
      })
      reportSaved()
    } catch (cause) {
      notify.apiError(cause, 'Stage 1 was not saved. Please try again.')
    } finally {
      setSavingStageOne(false)
    }
  }

  /** R23: drops a half-filled attempt without logging it. */
  function cancelNotification() {
    setNotificationOutcome('reached')
    setNotificationDetail('')
    setCalledDraft(null)
    setErrors((current) => ({ ...current, calledName: undefined, calledPhone: undefined }))
  }

  function addNotification() {
    const called = resolveCalledContact(calledDraft, student?.emergencyContacts ?? [])
    setErrors((current) => ({
      ...current,
      calledName: called.errors?.calledName,
      calledPhone: called.errors?.calledPhone,
    }))
    if (!called.contact) return
    const calledContact = called.contact
    setNotifications((current) => [
      ...current,
      {
        outcome: notificationOutcome,
        timestamp: new Date().toISOString(),
        detail: notificationDetail.trim(),
        calledContact,
      },
    ])
    setNotificationDetail('')
    setCalledDraft(null)
  }

  function validateStageTwo(): Errors {
    const next = readingErrors(readings)
    if (!eventDate || !eventClock || isFuture(occurredAt))
      next.incidentTime = 'Enter a date and time that is not in the future.'
    if (
      (arrivalDate && !arrivalClock) ||
      (!arrivalDate && arrivalClock) ||
      (arrivedAtClinic && isFuture(arrivedAtClinic))
    )
      next.arrivedAtClinic =
        'Enter a complete clinic arrival date and time that is not in the future.'
    for (const [key, value] of Object.entries(readings)) {
      if (!value.trim()) continue
      const takenAt = readingTimes[key as ReadingKey]
      if (
        !takenAt ||
        takenAt.length < 16 ||
        isFuture(eventIso(takenAt.slice(0, 10), takenAt.slice(11, 16)))
      )
        next.oxygenSaturationPct = 'Check the time each reading was taken.'
    }
    if (referToHospital && !referralDestination.trim()) {
      next.referralDestination = 'Enter the hospital or clinic destination.'
    }
    // A half-typed time (e.g. 02:30 with no AM/PM) keeps the value empty, so only validity can tell.
    if (referToHospital && departureClockRef.current?.validity.badInput) {
      next.departureClock = 'Enter the full departure time, including AM or PM.'
    }
    if (needsFollowUp && !followUpReason.trim()) next.followUpReason = 'Enter the follow-up reason.'
    if (lines.some((line) => line.quantity < 1))
      next.itemsGiven = 'Each quantity must be at least 1.'
    return next
  }

  async function onStageTwoSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (!incident || !student) return
    const nextErrors = validateStageTwo()
    setErrors(nextErrors)
    if (Object.keys(nextErrors).length) return reportErrors(Object.values(nextErrors))
    setSavingStageTwo(true)
    try {
      const hospitalReferral: HospitalReferral | null = referToHospital
        ? {
            destination: referralDestination.trim(),
            transportMode: transportMode.trim() || 'Not recorded',
            departureTime:
              departureDate || departureClock
                ? `${departureDate || today}T${departureClock || '00:00'}`
                : new Date().toISOString(),
          }
        : null
      const result = await completeStageTwoIncident(
        {
          incidentId: incident.id,
          complaint: cleanComplaint(complaint),
          time:
            data.approved || occurredAt.slice(0, 16) === incident.time.slice(0, 16)
              ? incident.time
              : occurredAt,
          arrivedAtClinic:
            data.approved ||
            (arrivedAtClinic?.slice(0, 16) ?? null) ===
              (incident.arrivedAtClinic?.slice(0, 16) ?? null)
              ? (incident.arrivedAtClinic ?? null)
              : arrivedAtClinic,
          readingTimes: data.approved
            ? {}
            : Object.fromEntries(
                Object.entries(readingTimes).map(([key, value]) => {
                  const original = incident.readingTimes?.[key as ReadingKey]
                  return [
                    key,
                    original?.slice(0, 16) === value
                      ? original
                      : eventIso(value.slice(0, 10), value.slice(11, 16)),
                  ]
                }),
              ),
          readings: data.approved ? savedReadings(null) : readings,
          treatmentNotes,
          hospitalReferral,
          parentNotifications: notifications.map((item) => ({
            outcome: item.outcome,
            timestamp: item.timestamp,
            calledContact: item.calledContact,
          })),
          bodyPart,
          // An older record's reason (from the removed tick, ADR-065) is kept as it was.
          noFurtherActionReason: incident.noFurtherActionReason ?? '',
          ...(!data.approved && { generalNotes }),
          followUp: needsFollowUp
            ? {
                followUpDate,
                reason: followUpReason.trim(),
                notes: followUpNotes.trim() || null,
                ...(followUpStayHome.checked && {
                  stayHomeUntilCleared: true,
                  stayHomeNote: followUpStayHome.note.trim() || null,
                }),
              }
            : null,
          itemsGiven: lines.map((line) => ({
            itemId: line.itemId,
            quantity: line.quantity,
            instructions: line.instructions,
          })),
        },
        viewer,
      )
      setIncident(result.incident)
      setCompleted(true)
      notify.success('Incident completed', { id: 'incident-complete' })
      if (result.belowZero.length)
        notify.warning('Some stock is now below zero. Recount and restock in Inventory.', {
          id: 'incident-below-zero',
        })
      reportSaved()
    } catch (caught) {
      // The data layer rejected a medicine line; nothing was saved and stock is unchanged. The reason
      // names the item, so it stays beside the items, not in the toast (ADR-083 privacy).
      if (!(caught instanceof StockRuleError)) {
        notify.apiError(caught, 'The incident was not completed. Please try again.')
        return
      }
      const message = `${caught.message} Nothing was saved.`
      setErrors((current) => ({ ...current, itemsGiven: message }))
      reportErrors([message])
    } finally {
      setSavingStageTwo(false)
    }
  }

  return (
    <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      {discardDialog}
      <BackButton onBack={cancel} />
      <Card className="p-5">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-text-primary">
              {existing ? 'Complete Incident Record' : 'Report Incident'}
            </h1>
            <p className="mt-1 text-sm text-text-secondary">
              {student
                ? `${student.displayName} · ${patientLine(student)}`
                : 'Student or staff member not identified yet. Search by LRN, Staff No. or name in Stage 1.'}
            </p>
            {/* ADR-051: which form to use; the nurse is to confirm the wording. */}
            <p className="mt-2 text-xs text-text-secondary">
              Incident: a worse case that needs fast two-stage capture. A common, routine case is a
              Visit.
            </p>
          </div>
          <StatusBadge status={statusValue} map={incidentStatusMap} />
        </div>
      </Card>

      <ErrorSummary messages={summary.messages} formRef={invalidRef} attempt={summary.attempt} />
      <SegmentedControl
        label="Incident stage"
        value={stage}
        onChange={setStage}
        options={[
          { value: 'stage1', label: 'Stage 1: Fast capture', icon: 'alertTriangle' },
          { value: 'stage2', label: 'Stage 2: Complete later', icon: 'clipboardList' },
        ]}
        size="md"
      />

      {stage === 'stage1' ? (
        <form ref={invalidRef} onSubmit={onStageOneSubmit} noValidate>
          <Card aria-labelledby="stage-one-title">
            <CardHeader
              titleId="stage-one-title"
              title="Stage 1 fast capture"
              icon={<Icon name="alertTriangle" />}
              description="Capture only the essentials now. Stage 2 can be completed after the immediate situation is handled."
            />
            <CardBody className="flex flex-col gap-4">
              {data.escalation && (
                <p
                  role="status"
                  className="rounded-md border border-border bg-surface px-3 py-2 text-sm text-text-primary"
                >
                  Escalated from {data.escalation.visitId ? 'a saved visit' : 'the New Visit form'}:
                  the patient, complaint, time and temperature are carried over. Medicines given at
                  the visit stay on the visit.
                </p>
              )}
              {!data.student && (
                <div className={identified.student ? undefined : FIELD_HALF}>
                  <PatientPicker
                    search={searchIncidentPatients}
                    selected={identified.student}
                    onClear={identified.reset}
                    onSelect={(picked) => void identified.select(patientRefOf(picked))}
                    error={identified.error}
                    hint="No one was identified before this emergency. Type an LRN, a Staff No. or a name, then pick the student or staff member."
                    addStudentHref={viewer.role === 'staff' ? paths.studentNew : undefined}
                    addStaffHref={viewer.role === 'staff' ? paths.staffNew : undefined}
                  />
                </div>
              )}
              {student && <StudentAlertCard student={student} />}
              <SelectWithOther
                label={`Emergency ${symptom}`}
                otherLabel={`Specify other ${symptom}`}
                required
                value={complaint}
                placeholder={`Select ${symptom}`}
                onChange={(value) => {
                  setComplaint(value)
                  setErrors((current) => ({ ...current, complaint: undefined }))
                }}
                options={data.complaintTypes}
                maxLength={COMPLAINT_MAX_LENGTH}
                hint={`The ${symptom} only. Don't include names.`}
                error={errors.complaint}
              />
              <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <DatePicker
                  label="When it happened — date"
                  value={eventDate}
                  max={today}
                  clearable={false}
                  onChange={setEventDate}
                />
                <Input
                  type="time"
                  label="When it happened — time"
                  value={eventClock}
                  onChange={(event) => setEventClock(event.target.value)}
                  error={errors.incidentTime}
                />
              </div>
              <TextareaField
                label="Additional notes"
                placeholder="Optional"
                value={generalNotes}
                onChange={setGeneralNotes}
                rows={3}
              />
              <div className="flex flex-wrap justify-end gap-2 pt-2">
                <Button type="button" variant="neutral" className="h-11" onClick={cancel}>
                  Cancel
                </Button>
                <Button
                  type="submit"
                  variant="primary"
                  loading={savingStageOne}
                  disabled={Boolean(incident)}
                  className="h-11 bg-warning hover:bg-warning hover:brightness-90"
                  style={{ color: 'var(--color-text-primary)' }}
                >
                  Save Stage 1
                </Button>
              </div>
            </CardBody>
          </Card>
        </form>
      ) : (
        <form ref={invalidRef} onSubmit={onStageTwoSubmit} noValidate>
          <Card aria-labelledby="stage-two-title">
            <CardHeader
              titleId="stage-two-title"
              title="Stage 2 completion"
              icon={<Icon name="clipboardList" />}
              description={`Complete the same incident record with any further readings, treatment notes, referral details, and ${contactNoun(student?.kind ?? 'student')} notification attempts.`}
            />
            <CardBody className="flex flex-col gap-5">
              {!incident ? (
                <EmptyState
                  icon="alertTriangle"
                  title="Save Stage 1 first"
                  description="Stage 2 opens after the fast-capture record exists."
                  className="rounded-md border border-border bg-surface"
                />
              ) : (
                <>
                  {/* Titled sections like the other forms (cliniq-form-section-patterns, Zean, November 5, 2026). */}
                  <FormSection
                    id="stage-two-record-title"
                    title="Stage 1 record"
                    description="What was captured first. The notes stay editable until the report is approved."
                  >
                    <div className="rounded-md border border-border bg-surface p-3">
                      <p className="text-xs font-semibold text-text-secondary">Stage 1 summary</p>
                      <p className="mt-1 text-sm font-semibold text-text-primary">{complaint}</p>
                      <p className="text-xs text-text-secondary">
                        {readingSummary(incident.vitals)}
                      </p>
                      <p className="mt-2 text-xs text-text-secondary">
                        Recorded at: {formatDateTime(incident.recordedAt ?? incident.time)}
                      </p>
                      {data.approved && incident.generalNotes && (
                        <p className="mt-2 text-sm whitespace-pre-line text-text-primary">
                          <span className="text-xs font-semibold text-text-secondary">
                            Additional notes:{' '}
                          </span>
                          {incident.generalNotes}
                        </p>
                      )}
                    </div>
                    {!data.approved && (
                      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <DatePicker
                          label="When it happened — date"
                          value={eventDate}
                          max={today}
                          clearable={false}
                          onChange={setEventDate}
                        />
                        <Input
                          type="time"
                          label="When it happened — time"
                          value={eventClock}
                          onChange={(event) => setEventClock(event.target.value)}
                          error={errors.incidentTime}
                        />
                      </div>
                    )}
                    {data.approved && (
                      <p className="text-sm text-text-secondary">
                        When it happened: {incident.time}
                      </p>
                    )}
                    {!data.approved && (
                      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <DatePicker
                          label="Arrived at the clinic — date"
                          value={arrivalDate}
                          max={today}
                          onChange={setArrivalDate}
                        />
                        <Input
                          type="time"
                          label="Arrived at the clinic — time"
                          value={arrivalClock}
                          onChange={(event) => setArrivalClock(event.target.value)}
                          error={errors.arrivedAtClinic}
                        />
                      </div>
                    )}
                    {data.approved && incident.arrivedAtClinic && (
                      <p className="text-sm text-text-secondary">
                        Arrived at the clinic: {incident.arrivedAtClinic}
                      </p>
                    )}
                    {arrivedAtClinic && Date.parse(arrivedAtClinic) < Date.parse(occurredAt) && (
                      <p role="status" className="text-sm text-warning">
                        Clinic arrival is before the incident time. Check the times before saving.
                      </p>
                    )}
                    {/* ADR-049: correctable until the report is approved; each change is an audited edit. */}
                    {!data.approved && (
                      <TextareaField
                        label="Additional notes"
                        placeholder="Optional"
                        value={generalNotes}
                        onChange={setGeneralNotes}
                        rows={3}
                      />
                    )}
                    {incident.sourceVisitId && (
                      <FromVisit
                        visitId={incident.sourceVisitId}
                        given={data.sourceVisit?.itemsGiven ?? []}
                      />
                    )}
                  </FormSection>

                  <FormSection
                    id="stage-two-care-title"
                    title="Readings and care"
                    description="Any further readings, what was done, and medicines or supplies used."
                  >
                    {!data.approved ? (
                      <ReadingsFields
                        values={readings}
                        onChange={setReading}
                        error={errors.oxygenSaturationPct}
                        ranges={data.vitalsRanges}
                        ageGroup={
                          student
                            ? ageGroupOf(student, incidentDate, data.vitalsRanges.usual)
                            : null
                        }
                        times={readingTimes}
                        onTimeChange={(key, value) =>
                          setReadingTimes((current) => ({ ...current, [key]: value }))
                        }
                        today={today}
                      />
                    ) : (
                      <div className="grid gap-3 sm:grid-cols-2">
                        {takenReadings(incident.vitals).map(([key, value]) => (
                          <p key={key} className="text-sm text-text-primary">
                            {readingText(key, value)}
                            {incident.readingTimes?.[key] && (
                              <span className="block text-xs text-text-secondary">
                                Taken {formatDateTime(incident.readingTimes[key])}
                              </span>
                            )}
                          </p>
                        ))}
                      </div>
                    )}
                    <TextareaField
                      label="Treatment notes"
                      value={treatmentNotes}
                      onChange={(value) => {
                        setTreatmentNotes(value)
                      }}
                    />
                    <Combobox
                      label="Body part affected"
                      placeholder="Optional"
                      value={bodyPart}
                      onValueChange={setBodyPart}
                      options={BODY_PART_SUGGESTIONS}
                      optionKey={(option) => option}
                      optionLabel={(option) => option}
                      allowFreeText
                      openOnFocus
                      noMatchesText={null}
                      maxLength={60}
                      className={FIELD_HALF}
                    />
                    {completed &&
                      incident &&
                      !treatmentNotes.trim() &&
                      !incident.itemsGiven.length && (
                        <p className="text-sm text-text-secondary">No treatment recorded</p>
                      )}
                    {completed && incident ? (
                      <section
                        aria-labelledby="incident-items-title"
                        className="rounded-md border border-border p-4"
                      >
                        <h2
                          id="incident-items-title"
                          className="text-sm font-semibold text-text-primary"
                        >
                          Medicines &amp; supplies given
                        </h2>
                        {incident.itemsGiven.length ? (
                          <ul className="mt-1 flex flex-col gap-1 text-sm text-text-primary">
                            {incident.itemsGiven.map((line) => (
                              <li key={line.itemId}>{formatItemGiven(line)}</li>
                            ))}
                          </ul>
                        ) : (
                          <p className="mt-1 text-sm text-text-secondary">None recorded.</p>
                        )}
                        <p className="mt-2 text-xs text-text-secondary">
                          Recorded when Stage 2 was completed; these can't be changed here.
                        </p>
                      </section>
                    ) : (
                      <ItemsGivenField
                        items={data.items}
                        lines={lines}
                        onChange={(next) => {
                          setLines(next)
                          setErrors((current) => ({ ...current, itemsGiven: undefined }))
                        }}
                        allergies={student?.allergies ?? null}
                        error={errors.itemsGiven}
                      />
                    )}
                  </FormSection>

                  <FormSection
                    id="stage-two-referral-title"
                    title="Hospital referral"
                    description="Only when the patient was taken to a hospital or another clinic."
                  >
                    <label className="flex items-start gap-2 rounded-md px-2 py-1.5 transition-colors motion-reduce:transition-none">
                      <input
                        type="checkbox"
                        checked={referToHospital}
                        onChange={(event: ChangeEvent<HTMLInputElement>) =>
                          setReferToHospital(event.target.checked)
                        }
                        className="mt-0.5 size-4 cursor-pointer accent-brand-green-dark"
                      />
                      <span className="text-sm font-semibold text-text-primary">
                        Referred to hospital
                      </span>
                    </label>
                    {referToHospital && (
                      <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Input
                          label="Destination (hospital or clinic)"
                          value={referralDestination}
                          required
                          onChange={(event) => {
                            setReferralDestination(event.target.value)
                            setErrors((current) => ({ ...current, referralDestination: undefined }))
                          }}
                          error={errors.referralDestination}
                        />
                        <Input
                          label="Transport mode"
                          value={transportMode}
                          onChange={(event) => setTransportMode(event.target.value)}
                        />
                        <DatePicker
                          label="Departure date"
                          value={departureDate}
                          max={today}
                          onChange={setDepartureDate}
                        />
                        <Input
                          ref={departureClockRef}
                          type="time"
                          label="Departure time"
                          value={departureClock}
                          onChange={(event) => {
                            setDepartureClock(event.target.value)
                            setErrors((current) => ({ ...current, departureClock: undefined }))
                          }}
                          error={errors.departureClock}
                        />
                      </div>
                    )}
                    {referToHospital &&
                      arrivedAtClinic &&
                      departureDate &&
                      departureClock &&
                      Date.parse(eventIso(departureDate, departureClock)) <
                        Date.parse(arrivedAtClinic) && (
                        <p role="status" className="text-sm text-warning">
                          Hospital departure is before clinic arrival. Check the times before
                          saving.
                        </p>
                      )}
                  </FormSection>

                  <FormSection
                    id="stage-two-notification-title"
                    title={
                      student?.kind === 'personnel'
                        ? 'Emergency contact notification log'
                        : 'Parent notification log'
                    }
                    description="Each call attempt, added as it happens. Nothing is saved until Complete Incident."
                  >
                    <div
                      onKeyDown={(event) => {
                        // Escape that closes an open list stays with that list.
                        if (
                          event.key === 'Escape' &&
                          !(event.target as HTMLElement).closest(
                            '[role="listbox"], [aria-expanded="true"]',
                          )
                        )
                          cancelNotification()
                      }}
                    >
                      {/* Outcome and Who was called share a row (Zean, November 5, 2026); "Other" opens the name and
                        number on the row below. A select, as on the Parent Notification page: the four labels don't
                        fit side by side on a phone. */}
                      <div className="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Select
                          label="Outcome"
                          value={notificationOutcome}
                          onChange={(value) =>
                            setNotificationOutcome(value as ParentNotificationOutcome)
                          }
                          options={PARENT_NOTIFICATION_OUTCOMES}
                        />
                        <CalledContactField
                          className="contents"
                          contacts={student?.emergencyContacts ?? []}
                          draft={calledDraft}
                          onChange={(next) => {
                            setCalledDraft(next)
                            setErrors((current) => ({
                              ...current,
                              calledName: undefined,
                              calledPhone: undefined,
                            }))
                          }}
                          errors={errors}
                        />
                      </div>
                      <div className="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                        <Input
                          label="Attempt note"
                          value={notificationDetail}
                          onChange={(event) => setNotificationDetail(event.target.value)}
                        />
                        <Button
                          type="button"
                          variant="secondary"
                          className="self-end"
                          onClick={addNotification}
                        >
                          Add Attempt
                        </Button>
                      </div>
                      {notifications.length ? (
                        <RowList className="mt-3 rounded-md border border-border">
                          {notifications.map((item, index) => {
                            // 12-hour Philippine time; the slice of the ISO string read as UTC (Zean, November 5, 2026).
                            const time = formatTime(item.timestamp)
                            return (
                              <ListRow
                                key={`${item.timestamp}-${index}`}
                                primary={OUTCOME_LABELS[item.outcome]}
                                secondary={[calledContactText(item.calledContact), item.detail]
                                  .filter(Boolean)
                                  .join(' · ')}
                                // An attempt added by mistake is removed here; nothing is saved until Complete Incident
                                // (Zean, November 5, 2026; this replaces R23's Cancel beside Add Attempt). The time and the
                                // delete button sit on one line, time left and icon right; the button is the Sports Report's.
                                trailing={
                                  <span className="flex items-center gap-3">
                                    <span className="text-xs text-text-secondary tabular-nums">
                                      {time}
                                    </span>
                                    <button
                                      type="button"
                                      aria-label={`Remove attempt: ${OUTCOME_LABELS[item.outcome]} at ${time}`}
                                      onClick={() =>
                                        setNotifications((current) =>
                                          current.filter((_, i) => i !== index),
                                        )
                                      }
                                      className="inline-flex cursor-pointer rounded-sm text-error transition-[filter] hover:brightness-75 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green motion-reduce:transition-none"
                                    >
                                      <Icon name="trash" size={18} />
                                    </button>
                                  </span>
                                }
                              />
                            )
                          })}
                        </RowList>
                      ) : (
                        <p className="mt-3 text-xs text-text-secondary">
                          No notification attempts added yet.
                        </p>
                      )}
                    </div>
                  </FormSection>

                  <FormSection
                    id="stage-two-follow-up-title"
                    title="Follow-up prompt"
                    description="Plan a recheck after the incident."
                  >
                    <label className="flex items-start gap-2 rounded-md px-2 py-1.5 transition-colors motion-reduce:transition-none">
                      <input
                        type="checkbox"
                        checked={needsFollowUp}
                        onChange={(event: ChangeEvent<HTMLInputElement>) =>
                          setNeedsFollowUp(event.target.checked)
                        }
                        className="mt-0.5 size-4 cursor-pointer accent-brand-green-dark"
                      />
                      <span className="text-sm font-semibold text-text-primary">
                        This incident needs a follow-up
                      </span>
                    </label>
                    {needsFollowUp && (
                      <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <DatePicker
                          label="Follow-up date"
                          value={followUpDate}
                          min={today}
                          required
                          onChange={setFollowUpDate}
                        />
                        <Input
                          label="Reason"
                          value={followUpReason}
                          required
                          onChange={(event) => {
                            setFollowUpReason(event.target.value)
                            setErrors((current) => ({ ...current, followUpReason: undefined }))
                          }}
                          error={errors.followUpReason}
                        />
                        <div className="sm:col-span-2">
                          <TextareaField
                            label="Notes"
                            value={followUpNotes}
                            onChange={setFollowUpNotes}
                            rows={3}
                          />
                        </div>
                        <div className="sm:col-span-2">
                          <StayHomeField
                            checked={followUpStayHome.checked}
                            note={followUpStayHome.note}
                            onChange={setFollowUpStayHome}
                          />
                        </div>
                      </div>
                    )}
                  </FormSection>

                  <div
                    className={`flex flex-wrap items-center justify-end gap-2 pt-4 ${FORM_DIVIDER}`}
                  >
                    <Button type="button" variant="neutral" onClick={cancel}>
                      Cancel
                    </Button>
                    <Button type="submit" variant="primary" loading={savingStageTwo}>
                      Complete Incident
                    </Button>
                  </div>
                </>
              )}
            </CardBody>
          </Card>
        </form>
      )}
    </div>
  )
}

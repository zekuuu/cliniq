import { useId, useRef, useState, type FormEvent, type ReactNode } from 'react'
import { PATIENT_KIND_LABELS, patientGroup, patientIdText, patientLine } from '../../lib/patients'
import { Link, useNavigate } from 'react-router'
import {
  ActionMenu,
  BackButton,
  Badge,
  Button,
  buttonClassName,
  Card,
  CardBody,
  CardHeader,
  DatePicker,
  ErrorState,
  Icon,
  Input,
  ItemsGivenField,
  Modal,
  SegmentedControl,
  Textarea,
  PrintButton,
  PrintDocument,
  PrintFields,
  PrintSection,
  Skeleton,
  type ItemLineDraft,
} from '../../components'
import { useAsyncData } from '../../hooks/useAsyncData'
import { DiscardChangesDialog, UnsavedChangesGuard } from '../../components/forms/UnsavedChanges'
import { useFocusFirstInvalid } from '../../hooks/useFocusFirstInvalid'
import { cn } from '../../lib/cn'
import { cleanComplaint } from '../../lib/complaints'
import { formatDate, formatDateRange, formatDateTime, todayISO } from '../../lib/dates'
import { draftsFrom, formatItemGiven } from '../../lib/itemsGiven'
import { formatDecimal } from '../../lib/numbers'
import { ageGroupOf } from '../../lib/vitals'
import {
  getMockSessionUser,
  outcomeChangedSinceApproval,
  StockRuleError,
  type SessionUser,
} from '../../lib/data'
import { paths } from '../../routes/paths'
import { notify } from '../../lib/notify'
import { scrollToTop } from '../../lib/scrollToTop'
import type { Disposition } from '../../types/entities'
import { ComplaintField } from './ComplaintField'
import { ExtraComplaintsField } from './ExtraComplaintsField'
import { MedicineInNotesHint } from './MedicineInNotesHint'
import { DispositionFields } from './DispositionFields'
import {
  dispositionErrors,
  emptyDispositionValues,
  hasExcuseLetter,
  type DispositionErrors,
} from './dispositionValues'
import { LogbookFields } from './LogbookFields'
import {
  currentClock,
  filledLogbookCount,
  formatClock,
  logbookErrors,
  type LogbookErrors,
  type LogbookValues,
} from './logbookValues'
import {
  fetchVisitDetail,
  markEnteredInError,
  undoEnteredInError,
  updateVisitDetail,
  valuesFromVisit,
  type VisitDetail,
  type VisitDetailValues,
} from './api/visitDetailApi'
import {
  dispositionLabel,
  dispositionOptionsFor,
  DISPOSITION_TONES as dispositionTone,
} from '../../lib/dispositions'
import { RELEASED_TO, SYMPTOM, symptom, symptoms } from '../../lib/labels'

interface Errors extends DispositionErrors, LogbookErrors {
  visitTime?: string
  complaint?: string
  itemsGiven?: string
}

function VisitDetailSkeleton({ back }: { back: ReactNode }) {
  return (
    <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      {back}
      <div aria-hidden="true" className="flex flex-col gap-4">
        <Card className="p-5">
          <Skeleton className="h-7 w-64 max-w-full" />
          <Skeleton className="mt-2 h-4 w-96 max-w-full" />
        </Card>
        <div className="grid grid-cols-1 gap-4">
          {Array.from({ length: 3 }, (_, index) => (
            <Card key={index} className="p-5">
              <Skeleton className="h-5 w-40" />
              <div className="mt-4 flex flex-col gap-3">
                <Skeleton className="h-4 w-full" />
                <Skeleton className="h-4 w-5/6" />
                <Skeleton className="h-4 w-2/3" />
              </div>
            </Card>
          ))}
        </div>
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
  required = true,
  hint,
}: {
  label: string
  placeholder?: string
  value: string
  onChange: (value: string) => void
  error?: string
  required?: boolean
  hint?: string
}) {
  const id = useId()
  const errorId = error ? `${id}-error` : undefined
  const hintId = hint ? `${id}-hint` : undefined
  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id} className="text-sm font-semibold text-text-primary">
        {label} {required && <span className="text-error">*</span>}
      </label>
      <textarea
        id={id}
        placeholder={placeholder}
        rows={4}
        value={value}
        aria-invalid={error ? true : undefined}
        aria-describedby={cn(hintId, errorId) || undefined}
        onChange={(event) => onChange(event.target.value)}
        className={cn(
          'resize-y rounded-md border bg-background px-3 py-2 text-sm text-text-primary shadow-card',
          'transition-colors duration-150 hover:border-brand-green motion-reduce:transition-none',
          error ? 'border-error' : 'border-border',
        )}
      />
      {hint && !error && (
        <p id={hintId} className="text-xs text-text-secondary">
          {hint}
        </p>
      )}
      {error && (
        <p id={errorId} role="alert" className="text-xs font-semibold text-error">
          {error}
        </p>
      )}
    </div>
  )
}

/**
 * The visit on A4 (ADR-049, ADR-053): one deliberately opened patient, so the full name and number
 * are correct (ADR-004, ADR-044). Staff only, like the page; the Admin has none (ADR-038).
 */
function VisitPrint({ visit, viewer }: { visit: VisitDetail; viewer: SessionUser }) {
  const { student } = visit
  const letter = visit.approval ?? visit.excuseLetterDraft
  const stayHome = letter?.stayHomeUntilCleared
    ? ['Stay home until cleared.', letter.stayHomeNote?.trim()].filter(Boolean).join(' ')
    : null
  const collected =
    visit.collectedBy &&
    [
      visit.collectedBy.name,
      visit.collectedBy.relationship && `(${visit.collectedBy.relationship})`,
      visit.collectedBy.time && formatClock(visit.collectedBy.time),
    ]
      .filter(Boolean)
      .join(' ')
  return (
    <PrintDocument
      title="Visit Details"
      viewer={viewer}
      scope={`${student.fullName} (${patientIdText(student)}), ${patientGroup(student).value}. Clinic visit on ${formatDateTime(visit.dateTime)}.`}
    >
      {/* A voided visit says so on paper, like the void excuse letter and the Stage 1 incident notice. */}
      {visit.enteredInError && (
        <p
          data-print-void
          className="mb-[4mm] border-2 border-text-primary px-[3mm] py-[2mm] text-[11pt] font-bold"
        >
          Entered in error. This visit is not valid. Reason: {visit.enteredInError.reason}. Marked
          by {visit.enteredInErrorBy ?? 'Unknown user'}, {formatDateTime(visit.enteredInError.at)}.
        </p>
      )}
      <div className="text-[11pt]">
        <PrintSection title={PATIENT_KIND_LABELS[student.kind]}>
          <PrintFields
            fields={[
              { label: 'Full name', value: student.fullName },
              {
                label: student.kind === 'student' ? 'LRN' : 'Staff No.',
                value: patientIdText(student).replace(/^LRN /, ''),
              },
              patientGroup(student),
              { label: 'Logged by', value: visit.loggedBy },
            ]}
          />
        </PrintSection>
        <PrintSection title="Visit">
          <PrintFields
            fields={[
              { label: 'Date and time', value: formatDateTime(visit.dateTime) },
              ...(visit.timeOut ? [{ label: 'Time out', value: formatClock(visit.timeOut) }] : []),
              { label: SYMPTOM, value: visit.complaint },
              ...(visit.extraComplaints.length
                ? [{ label: `Other ${symptoms}`, value: visit.extraComplaints.join(', ') }]
                : []),
              ...(visit.temperatureC !== null
                ? [{ label: 'Body temperature', value: `${formatDecimal(visit.temperatureC)} °C` }]
                : []),
              { label: 'Disposition', value: dispositionLabel(visit.disposition, student.kind) },
              ...(visit.referredTo ? [{ label: 'Referred to', value: visit.referredTo }] : []),
              ...(collected ? [{ label: RELEASED_TO, value: collected }] : []),
              ...(stayHome ? [{ label: 'Stay home', value: stayHome, wide: true }] : []),
            ]}
          />
        </PrintSection>
        <PrintSection title="Treatment">
          <p className="whitespace-pre-line">
            {visit.treatment.trim() ||
              (visit.itemsGiven.length ? 'No treatment notes.' : 'No treatment recorded.')}
          </p>
          {visit.itemsGiven.length > 0 && (
            <>
              <p className="mt-[2mm] font-semibold">Medicines and supplies given</p>
              <ul className="list-disc pl-[5mm]">
                {visit.itemsGiven.map((line) => (
                  <li key={line.itemId}>{formatItemGiven(line)}</li>
                ))}
              </ul>
            </>
          )}
        </PrintSection>
        {(visit.assistedBy || visit.parentGuardian || visit.remarks) && (
          <PrintSection title="Other details">
            <PrintFields
              fields={[
                ...(visit.assistedBy ? [{ label: 'Assisted by', value: visit.assistedBy }] : []),
                ...(visit.parentGuardian
                  ? [{ label: 'Parent or guardian', value: visit.parentGuardian }]
                  : []),
                ...(visit.remarks ? [{ label: 'Remarks', value: visit.remarks, wide: true }] : []),
              ]}
            />
          </PrintSection>
        )}
      </div>
    </PrintDocument>
  )
}

function VisitDetailEditor({
  initialVisit,
  viewer,
}: {
  initialVisit: VisitDetail
  viewer: SessionUser
}) {
  const [visit, setVisit] = useState(initialVisit)
  const [editing, setEditing] = useState(false)
  const [askingDiscard, setAskingDiscard] = useState(false)
  const [values, setValues] = useState<VisitDetailValues>(() => valuesFromVisit(initialVisit))
  const [lines, setLines] = useState<ItemLineDraft[]>(() => draftsFrom(initialVisit.itemsGiven))
  const [errors, setErrors] = useState<Errors>({})
  const [saving, setSaving] = useState(false)
  /** Set after a successful save; lists any items the edit took below zero. */
  const [saved, setSaved] = useState<null | { belowZero: string[] }>(null)
  const invalidRef = useRef<HTMLFormElement>(null)
  const invalid = useFocusFirstInvalid(invalidRef)
  /** "Show more fields": opens by itself when the visit already has a value in it, or an error sits in it. */
  const [moreOpen, setMoreOpen] = useState(false)
  const timeOutRef = useRef<HTMLInputElement>(null)
  const navigate = useNavigate()
  // "Entered in error" (panel review VS-9, D2): a confirmation with a required reason.
  const [markingError, setMarkingError] = useState(false)
  const [errorReason, setErrorReason] = useState('')
  const [errorReasonMessage, setErrorReasonMessage] = useState('')
  const [markingSaving, setMarkingSaving] = useState(false)
  const locked = Boolean(visit.enteredInError)
  /** Set by "Save and approve now" (ADR-049, D3) for the submit it starts. */
  const approveNowRef = useRef(false)
  const preparingLetter =
    !visit.approval &&
    visit.student.kind === 'student' &&
    hasExcuseLetter(values.disposition) &&
    values.prepareLetter

  async function confirmEnteredInError() {
    if (!errorReason.trim()) {
      setErrorReasonMessage('Give the reason this visit was entered in error.')
      return
    }
    setMarkingSaving(true)
    try {
      const marked = await markEnteredInError(visit.id, errorReason)
      setVisit(marked)
      setMarkingError(false)
      setSaved(null)
      notify.undoable(
        'Visit marked as entered in error',
        async () => {
          const restored = await undoEnteredInError(visit.id)
          setVisit(restored)
          setValues(valuesFromVisit(restored))
          setLines(draftsFrom(restored.itemsGiven))
        },
        {
          undone: 'Undone: visit reinstated',
          checkCurrent: async () =>
            (await fetchVisitDetail(visit.id)).enteredInError?.at === marked.enteredInError?.at,
        },
      )
      scrollToTop()
    } catch (cause) {
      notify.apiError(cause, 'The visit was not marked. Please try again.')
    } finally {
      setMarkingSaving(false)
    }
  }

  function startEdit() {
    setMoreOpen(filledLogbookCount(valuesFromVisit(visit)) > 0)
    setEditing(true)
  }

  function setField<K extends keyof VisitDetailValues>(field: K, value: VisitDetailValues[K]) {
    setValues((current) => ({ ...current, [field]: value }))
    setErrors((current) => ({ ...current, [field]: undefined }))
    setSaved(null)
  }

  function setDisposition(disposition: Disposition) {
    // Disposition-specific fields start fresh whenever the disposition changes.
    setValues((current) => ({
      ...current,
      ...emptyDispositionValues(visit.dateTime.slice(0, 10)),
      disposition,
    }))
    setErrors((current) => ({ ...current, excusedUntil: undefined }))
    setSaved(null)
  }

  function validate(): Errors {
    const next: Errors = {}
    if (!cleanComplaint(values.complaint)) next.complaint = `Choose the ${symptom} for this visit.`
    if (!values.visitDate || !values.visitClock) next.visitTime = 'Enter the visit date and time.'
    else if (`${values.visitDate}T${values.visitClock}` > `${todayISO()}T${currentClock()}`)
      next.visitTime = "The visit date and time can't be in the future."
    if (lines.some((line) => line.quantity < 1))
      next.itemsGiven = 'Each quantity must be at least 1.'
    return {
      ...next,
      ...dispositionErrors(
        values.disposition,
        values,
        Boolean(visit.approval) || visit.student.kind === 'personnel',
        values.visitDate,
      ),
      ...logbookErrors(
        values,
        values.visitClock || visit.dateTime.slice(11, 16),
        timeOutRef.current?.validity.badInput,
      ),
    }
  }

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const approveNow = approveNowRef.current && preparingLetter
    approveNowRef.current = false
    const nextErrors = validate()
    setErrors(nextErrors)
    if (nextErrors.timeOut) setMoreOpen(true)
    invalid.report(Object.keys(nextErrors).length)
    if (Object.keys(nextErrors).length) return
    setSaved(null)
    setSaving(true)
    try {
      const before = visit
      const { visit: updated, belowZero } = await updateVisitDetail(
        visit,
        values,
        lines.map((line) => ({
          itemId: line.itemId,
          quantity: line.quantity,
          instructions: line.instructions,
        })),
        undefined,
        approveNow,
      )
      setVisit(updated)
      setValues(valuesFromVisit(updated))
      setLines(draftsFrom(updated.itemsGiven))
      setEditing(false)
      setSaved({ belowZero })
      // ADR-083: the form shows what was saved, from the top.
      if (approveNow)
        notify.success('Visit updated and excuse letter approved', { id: 'visit-update' })
      else
        notify.undoable(
          'Visit updated',
          async () => {
            const { visit: restored } = await updateVisitDetail(
              before,
              valuesFromVisit(before),
              before.itemsGiven.map((line) => ({
                itemId: line.itemId,
                quantity: line.quantity,
                instructions: line.instructions,
              })),
            )
            setVisit(restored)
            setValues(valuesFromVisit(restored))
            setLines(draftsFrom(restored.itemsGiven))
          },
          {
            undone: 'Undone: visit details restored',
            checkCurrent: async () => {
              const current = await fetchVisitDetail(updated.id)
              return (
                JSON.stringify(valuesFromVisit(current)) ===
                  JSON.stringify(valuesFromVisit(updated)) &&
                JSON.stringify(draftsFrom(current.itemsGiven)) ===
                  JSON.stringify(draftsFrom(updated.itemsGiven)) &&
                current.enteredInError === null
              )
            },
          },
        )
      if (belowZero.length)
        notify.warning('Some stock is now below zero. Recount and restock in Inventory.', {
          id: 'visit-below-zero',
        })
      scrollToTop()
    } catch (caught) {
      // The data layer rejected a line; nothing was saved and stock is unchanged. The reason names
      // the item, so it stays beside the items, not in the toast (ADR-083 privacy).
      if (!(caught instanceof StockRuleError)) {
        notify.apiError(caught, 'The visit was not saved. Please try again.')
        return
      }
      setErrors((current) => ({ ...current, itemsGiven: `${caught.message} Nothing was saved.` }))
      invalid.report(1)
    } finally {
      setSaving(false)
    }
  }

  const unsaved =
    editing &&
    (JSON.stringify(values) !== JSON.stringify(valuesFromVisit(visit)) ||
      JSON.stringify(lines) !== JSON.stringify(draftsFrom(visit.itemsGiven)))

  function discardEdit() {
    setAskingDiscard(false)
    setValues(valuesFromVisit(visit))
    setLines(draftsFrom(visit.itemsGiven))
    setErrors({})
    setEditing(false)
  }

  function cancelEdit() {
    if (unsaved) setAskingDiscard(true)
    else discardEdit()
  }

  return (
    <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
      {/* While editing, Back is the in-page Cancel: it returns to the read view, never saves. */}
      <BackButton {...(editing ? { onBack: cancelEdit } : { fallback: paths.visits })} />
      <Card className="p-5">
        {/* The date keeps the top-right corner; the actions get their own row so a long set of
            buttons wraps among themselves instead of pushing the date below the title. */}
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-text-primary">Visit Details</h1>
            <p className="mt-1 text-sm text-text-secondary">
              {visit.student.displayName} · {patientLine(visit.student)}
            </p>
          </div>
          <Badge tone="info" variant="soft" icon="calendarClock">
            {formatDateTime(visit.dateTime)}
          </Badge>
        </div>
        {!editing && (
          <div className="mt-4 flex flex-wrap gap-2">
            <PrintButton viewer={viewer} />
            {!locked && (
              <Button variant="secondary" icon="fileText" onClick={startEdit}>
                Edit
              </Button>
            )}
            {!locked && !visit.escalatedIncidentId && (
              <Button
                variant="secondary"
                icon="alertTriangle"
                onClick={() =>
                  navigate(`${paths.incidentNew}?fromVisit=${encodeURIComponent(visit.id)}`)
                }
              >
                Escalate to incident
              </Button>
            )}
            {!locked && (
              <ActionMenu
                label={`More actions for ${visit.student.displayName}'s visit`}
                items={[
                  {
                    key: 'error',
                    label: 'Entered in error',
                    icon: 'alertTriangle',
                    variant: 'destructive',
                    onSelect: () => {
                      setErrorReason('')
                      setErrorReasonMessage('')
                      setMarkingError(true)
                    },
                  },
                ]}
              />
            )}
          </div>
        )}
      </Card>

      {visit.enteredInError && (
        <div
          role="status"
          className="rounded-md border border-error bg-error/10 px-4 py-3 text-sm text-text-primary"
        >
          <p className="font-semibold">
            Entered in error. This visit is kept but left out of lists, counts and reports.
          </p>
          <p className="mt-1">
            Reason: {visit.enteredInError.reason}. Marked by{' '}
            {visit.enteredInErrorBy ?? 'Unknown user'}, {formatDateTime(visit.enteredInError.at)}.
            Its medicines went back to stock and its excuse letter is void. It can no longer be
            edited.
          </p>
        </div>
      )}

      {visit.escalatedIncidentId && (
        <div
          role="status"
          className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-warning bg-warning-fill px-4 py-3 text-sm font-semibold text-text-primary"
        >
          Escalated to incident. The event counts once, as the incident.
          <Link
            to={paths.incidentReport(visit.escalatedIncidentId)}
            className={buttonClassName({ size: 'sm' })}
          >
            Open the incident
          </Link>
        </div>
      )}

      <div className="grid grid-cols-1 gap-4">
        <Card aria-labelledby="visit-context-title">
          <CardHeader
            titleId="visit-context-title"
            title="Visit context"
            icon={<Icon name="stethoscope" />}
          />
          <CardBody className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <p className="text-xs font-semibold text-text-secondary">
                {PATIENT_KIND_LABELS[visit.student.kind]}
              </p>
              <p className="text-sm font-semibold text-text-primary">{visit.student.displayName}</p>
            </div>
            <div>
              <p className="text-xs font-semibold text-text-secondary">
                {visit.student.kind === 'student' ? 'LRN' : 'Staff No.'}
              </p>
              <p className="text-sm font-semibold text-text-primary tabular-nums">
                {visit.student.kind === 'student' ? visit.student.lrn : visit.student.staffNumber}
              </p>
            </div>
            <div>
              <p className="text-xs font-semibold text-text-secondary">Logged by</p>
              <p className="text-sm font-semibold text-text-primary">{visit.loggedBy}</p>
            </div>
            <div>
              <p className="text-xs font-semibold text-text-secondary">Event tag</p>
              <p className="text-sm font-semibold text-text-primary">
                {visit.eventTag || 'No event tag'}
              </p>
            </div>
            {visit.lateEntry && (
              <div className="sm:col-span-2">
                <p className="text-xs font-semibold text-text-secondary">Entered late</p>
                <p className="text-sm font-semibold text-text-primary">
                  Recorded more than 30 minutes after the visit time.
                  {visit.lateEntryReason
                    ? ` Reason: ${visit.lateEntryReason}`
                    : ' No reason given.'}
                </p>
              </div>
            )}
          </CardBody>
        </Card>

        <Card aria-labelledby="visit-detail-title">
          <CardHeader
            titleId="visit-detail-title"
            title={editing ? 'Edit visit details' : 'Visit details'}
            description={
              editing
                ? 'Updating this record writes an audit entry.'
                : 'Clinical details are visible because this is one deliberately opened visit.'
            }
            icon={<Icon name="clipboardList" />}
          />
          <CardBody>
            {editing ? (
              <form ref={invalidRef} noValidate onSubmit={onSubmit} className="flex flex-col gap-4">
                <p role="status" className="sr-only">
                  {invalid.announcement}
                </p>
                {/* Correcting when the visit happened (Zean, Thursday, October 22, 2026); audited as "date and time". */}
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <DatePicker
                    label="Visit date"
                    value={values.visitDate}
                    max={todayISO()}
                    onChange={(next) => {
                      setField('visitDate', next)
                      setErrors((current) => ({ ...current, visitTime: undefined }))
                    }}
                    error={errors.visitTime}
                  />
                  <Input
                    type="time"
                    label="Time"
                    value={values.visitClock}
                    onChange={(event) => {
                      setField('visitClock', event.target.value)
                      setErrors((current) => ({ ...current, visitTime: undefined }))
                    }}
                  />
                </div>
                <ComplaintField
                  value={values.complaint}
                  onChange={(value) => setField('complaint', value)}
                  suggestions={visit.complaintSuggestions}
                  error={errors.complaint}
                />
                <ExtraComplaintsField
                  value={values.extraComplaints}
                  onChange={(next) => setField('extraComplaints', next)}
                  main={values.complaint}
                  suggestions={visit.complaintSuggestions}
                />
                <TextareaField
                  label="Treatment notes"
                  required={false}
                  placeholder="Optional"
                  hint="Care that isn't stock: rest, cold compress, wound cleaning, advice."
                  value={values.treatment}
                  onChange={(value) => setField('treatment', value)}
                />
                <MedicineInNotesHint
                  notes={values.treatment}
                  items={visit.items}
                  lines={lines}
                  onAdd={(line) => {
                    setLines((current) => [...current, line])
                    setSaved(null)
                  }}
                />
                <ItemsGivenField
                  items={visit.items}
                  lines={lines}
                  saved={visit.itemsGiven}
                  allergies={visit.student.allergies}
                  symptoms={[values.complaint, ...values.extraComplaints]}
                  error={errors.itemsGiven}
                  onChange={(next) => {
                    setLines(next)
                    setSaved(null)
                    setErrors((current) => ({ ...current, itemsGiven: undefined }))
                  }}
                />
                <div>
                  <p className="mb-1 text-sm font-semibold text-text-primary">Disposition</p>
                  <SegmentedControl
                    label="Disposition"
                    // Four options: two by two on a phone, one row from sm up (panel review VS-1 added Resting).
                    className="gap-1.5! border border-border max-sm:grid max-sm:w-full max-sm:grid-cols-2"
                    value={values.disposition}
                    onChange={setDisposition}
                    options={dispositionOptionsFor(visit.student.kind)}
                    size="md"
                  />
                </div>
                <DispositionFields
                  disposition={values.disposition}
                  values={values}
                  onChange={(next) => {
                    setValues((current) => ({ ...current, ...next }))
                    setErrors((current) => ({
                      ...current,
                      excusedUntil: undefined,
                      collectedRelationshipOther: undefined,
                    }))
                    setSaved(null)
                  }}
                  errors={errors}
                  approvedPeriod={visit.approval}
                  noLetter={visit.student.kind === 'personnel'}
                />
                <Input
                  label="Event tag"
                  value={values.eventTag}
                  placeholder="Optional school event"
                  onChange={(event) => setField('eventTag', event.target.value)}
                />
                <LogbookFields
                  values={values}
                  onChange={(next: LogbookValues) => {
                    setValues((current) => ({ ...current, ...next }))
                    setErrors((current) => ({ ...current, timeOut: undefined }))
                    setSaved(null)
                  }}
                  errors={errors}
                  open={moreOpen}
                  onOpenChange={setMoreOpen}
                  ranges={visit.vitalsRanges}
                  timeOutRef={timeOutRef}
                  ageGroup={ageGroupOf(
                    visit.student,
                    values.visitDate || visit.dateTime.slice(0, 10),
                    visit.vitalsRanges.usual,
                  )}
                />
                <div className="flex flex-wrap items-center justify-end gap-2 border-t border-border pt-4">
                  {!values.treatment.trim() && !lines.length && (
                    <p className="mr-auto text-xs text-text-secondary">
                      No treatment recorded. You can still save.
                    </p>
                  )}
                  <Button variant="neutral" onClick={cancelEdit}>
                    Cancel
                  </Button>
                  {preparingLetter && (
                    <Button
                      variant="secondary"
                      icon="checkCircle"
                      disabled={saving}
                      onClick={() => {
                        approveNowRef.current = true
                        invalidRef.current?.requestSubmit()
                      }}
                    >
                      Save and approve now
                    </Button>
                  )}
                  <Button
                    type="submit"
                    variant="primary"
                    icon="checkCircle"
                    loading={saving}
                    done={Boolean(saved)}
                  >
                    Save Changes
                  </Button>
                </div>
              </form>
            ) : (
              <div className="flex flex-col gap-4">
                <section>
                  <h2 className="text-sm font-bold text-text-primary">{SYMPTOM}</h2>
                  <p className="mt-1 text-sm text-text-primary">{visit.complaint}</p>
                </section>
                {visit.extraComplaints.length > 0 && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Other {symptoms}</h2>
                    <p className="mt-1 text-sm text-text-primary">
                      {visit.extraComplaints.join(', ')}
                    </p>
                  </section>
                )}
                <section>
                  <h2 className="text-sm font-bold text-text-primary">Treatment notes</h2>
                  {visit.treatment.trim() ? (
                    <p className="mt-1 text-sm text-text-primary">{visit.treatment}</p>
                  ) : (
                    <p className="mt-1 text-sm text-text-secondary">
                      {visit.itemsGiven.length ? 'No treatment notes.' : 'No treatment recorded.'}
                    </p>
                  )}
                </section>
                <section>
                  <h2 className="text-sm font-bold text-text-primary">
                    Medicines &amp; supplies given
                  </h2>
                  {visit.itemsGiven.length ? (
                    <ul className="mt-1 flex flex-col gap-1 text-sm text-text-primary">
                      {visit.itemsGiven.map((line) => (
                        <li key={line.itemId}>{formatItemGiven(line)}</li>
                      ))}
                    </ul>
                  ) : (
                    <p className="mt-1 text-sm text-text-secondary">None recorded.</p>
                  )}
                </section>
                <section>
                  <h2 className="text-sm font-bold text-text-primary">Disposition</h2>
                  <Badge tone={dispositionTone[visit.disposition]} variant="soft">
                    {dispositionLabel(visit.disposition, visit.student.kind)}
                  </Badge>
                </section>
                {visit.referredTo && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Referred to</h2>
                    <p className="mt-1 text-sm text-text-primary">{visit.referredTo}</p>
                  </section>
                )}
                {visit.collectedBy && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">{RELEASED_TO}</h2>
                    <p className="mt-1 text-sm text-text-primary">
                      {[
                        visit.collectedBy.name,
                        visit.collectedBy.relationship && `(${visit.collectedBy.relationship})`,
                      ]
                        .filter(Boolean)
                        .join(' ')}
                      {visit.collectedBy.time && ` · ${formatClock(visit.collectedBy.time)}`}
                    </p>
                  </section>
                )}
                {/* The optional logbook fields: only the filled ones, nothing collapsed. */}
                {visit.temperatureC !== null && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Body temperature</h2>
                    <p className="mt-1 text-sm text-text-primary">
                      {formatDecimal(visit.temperatureC)} °C
                    </p>
                  </section>
                )}
                {visit.timeOut && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Time out</h2>
                    {/* The input is time only (a same-day visit); the date shows with it (Sir Rey, October 25, 2026). */}
                    <p className="mt-1 text-sm text-text-primary">
                      {formatDate(visit.dateTime.slice(0, 10))} · {formatClock(visit.timeOut)}
                    </p>
                  </section>
                )}
                {visit.assistedBy && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Assisted by</h2>
                    <p className="mt-1 text-sm text-text-primary">{visit.assistedBy}</p>
                  </section>
                )}
                {visit.parentGuardian && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Parent or guardian</h2>
                    <p className="mt-1 text-sm text-text-primary">{visit.parentGuardian}</p>
                  </section>
                )}
                {visit.remarks && (
                  <section>
                    <h2 className="text-sm font-bold text-text-primary">Remarks</h2>
                    <p className="mt-1 text-sm whitespace-pre-line text-text-primary">
                      {visit.remarks}
                    </p>
                  </section>
                )}
              </div>
            )}
          </CardBody>
        </Card>

        {/* A staff visit has no excuse letter (ADR-043, D13). */}
        {visit.student.kind === 'student' && <ExcuseLetterCard visit={visit} />}
      </div>

      <Modal
        open={markingError}
        title="Mark this visit as entered in error?"
        onClose={() => setMarkingError(false)}
      >
        <p className="text-sm text-text-secondary">
          Nothing is deleted. The visit leaves every list and count, its medicines go back to stock,
          and its excuse letter is voided. It can't be edited afterwards. You can undo from the
          result message. from this screen.
        </p>
        <Textarea
          className="mt-4"
          label="Reason"
          required
          rows={3}
          maxLength={300}
          value={errorReason}
          onChange={(value) => {
            setErrorReason(value)
            setErrorReasonMessage('')
          }}
          error={errorReasonMessage}
        />
        <div className="mt-5 flex flex-wrap justify-end gap-2">
          <Button variant="neutral" data-autofocus onClick={() => setMarkingError(false)}>
            Cancel
          </Button>
          <Button variant="primary" loading={markingSaving} onClick={confirmEnteredInError}>
            Mark entered in error
          </Button>
        </div>
      </Modal>
      <DiscardChangesDialog
        open={askingDiscard}
        onKeep={() => setAskingDiscard(false)}
        onDiscard={discardEdit}
      />
      <UnsavedChangesGuard dirty={unsaved} />
      <VisitPrint visit={visit} viewer={viewer} />
    </div>
  )
}

/**
 * The visit's excuse letter (Staff only, like the whole page and the profile's Excuse Letters card).
 * An approved letter wins: its stored period and note are shown, the same ones the profile lists.
 * Before approval the draft saved with the visit is shown; approval clears that draft.
 */
function ExcuseLetterCard({ visit }: { visit: VisitDetail }) {
  const letter = visit.approval ?? visit.excuseLetterDraft
  // A letter whose visit was entered in error is void, draft or approved (D2).
  const voided = Boolean(visit.enteredInError && letter)
  const status = voided
    ? 'Voided'
    : visit.approval
      ? 'Approved'
      : visit.excuseLetterDraft
        ? 'Pending approval'
        : 'Not prepared'
  // ADR-049 (D7): the letter stands, but the visit no longer sends the student out.
  const outcomeChanged = Boolean(visit.approval && !voided && outcomeChangedSinceApproval(visit))
  return (
    <Card aria-labelledby="visit-excuse-letter-title">
      <CardHeader
        titleId="visit-excuse-letter-title"
        title="Excuse letter"
        icon={<Icon name="fileText" />}
        actions={
          <div className="flex flex-wrap justify-end gap-2">
            {outcomeChanged && (
              <Badge tone="warning" variant="soft">
                Outcome changed since approval
              </Badge>
            )}
            <Badge
              tone={
                voided
                  ? 'error'
                  : visit.approval
                    ? 'success'
                    : visit.excuseLetterDraft
                      ? 'warning'
                      : 'neutral'
              }
              variant="soft"
            >
              {status}
            </Badge>
          </div>
        }
      />
      <CardBody className="flex flex-col gap-4">
        {letter ? (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <p className="text-xs font-semibold text-text-secondary">Excused period</p>
              <p className="text-sm font-semibold text-text-primary">
                {formatDateRange(letter.excusedFrom, letter.excusedUntil)}
              </p>
            </div>
            <div>
              <p className="text-xs font-semibold text-text-secondary">Note for the teacher</p>
              <p
                className={cn('text-sm', letter.note ? 'text-text-primary' : 'text-text-secondary')}
              >
                {letter.note || 'No note.'}
              </p>
            </div>
          </div>
        ) : (
          <p className="text-sm text-text-secondary">
            No excuse letter has been prepared for this visit.
          </p>
        )}
        {voided ? (
          <p className="text-sm text-text-secondary">
            Voided because the visit was entered in error. It is not a valid excuse letter.
          </p>
        ) : (
          !visit.enteredInError && (
            <div>
              <Link to={paths.excuseLetter(visit.id)} className={buttonClassName({ size: 'sm' })}>
                {visit.approval
                  ? 'View excuse letter'
                  : visit.excuseLetterDraft
                    ? 'Review excuse letter'
                    : 'Prepare excuse letter'}
              </Link>
            </div>
          )
        )}
      </CardBody>
    </Card>
  )
}

export function VisitDetailPage({
  viewer = getMockSessionUser(),
  visitId,
}: {
  viewer?: SessionUser
  visitId?: string
}) {
  const { data, status, reload } = useAsyncData(`visit-detail|${visitId ?? 'default'}`, () =>
    fetchVisitDetail(visitId),
  )

  if (viewer.role !== 'staff') {
    return (
      <div className="mx-auto max-w-page-narrow px-4 pt-10 pb-8 sm:px-8">
        <ErrorState asPageTitle title="Staff access required." />
      </div>
    )
  }

  const back = <BackButton fallback={paths.visits} />

  if (status === 'error') {
    return (
      <div className="mx-auto flex max-w-page-narrow flex-col gap-4 px-4 pt-10 pb-8 sm:px-8">
        {back}
        <ErrorState asPageTitle title="Unable to load visit detail." onRetry={reload} />
      </div>
    )
  }

  if (!data) {
    return (
      <>
        <p className="sr-only" role="status">
          Loading visit detail...
        </p>
        <VisitDetailSkeleton back={back} />
      </>
    )
  }

  return <VisitDetailEditor initialVisit={data} viewer={viewer} />
}

import { renderWithRouter } from '../../test/renderWithRouter'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { StudentListPage } from './StudentListPage'
import { fetchStudentList } from './api/studentListApi'
import { getStudent, listStudents } from '../../lib/mock-db'
import { db } from '../../lib/mock-db/store'
import { lrnLabel } from '../../lib/lrn'

describe('Student List', () => {
  it('renders the masterlist without inline medical details', async () => {
    renderWithRouter(<StudentListPage />)

    expect(await screen.findByRole('heading', { name: 'Student List' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Full name' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'LRN' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Record status' })).toBeInTheDocument()
    expect(screen.getByRole('columnheader', { name: 'Actions' })).toBeInTheDocument()
    expect(screen.getAllByRole('link', { name: 'View Profile' }).length).toBeGreaterThan(0)
    const table = screen.getByRole('table', { name: 'Student masterlist' })
    expect(table).toHaveClass('table-fixed')
    expect(table.querySelector('caption')).toHaveClass('sr-only')
    expect(Array.from(table.querySelectorAll('col')).map((column) => column.style.width)).toEqual([
      '27%',
      '16%',
      '12%',
      '21%',
      '24%', // View Profile and Edit side by side (Zean, November 30, 2026)
    ])
    expect(screen.queryByRole('columnheader', { name: /allergies/i })).not.toBeInTheDocument()
    expect(
      screen.queryByRole('columnheader', { name: /medical conditions/i }),
    ).not.toBeInTheDocument()
    expect(screen.queryByText('Peanuts')).not.toBeInTheDocument()
    expect(screen.queryByText('Asthma')).not.toBeInTheDocument()
  })

  it('searches by LRN', async () => {
    const user = userEvent.setup()
    const student = await getStudent(
      (
        await fetchStudentList({
          search: '',
          gradeLevel: '',
          includeArchived: false,
        })
      )[0].id,
    )

    renderWithRouter(<StudentListPage />)
    await screen.findByRole('heading', { name: 'Student List' })
    await user.type(screen.getByLabelText('Search'), student.lrn)

    expect(await screen.findByText('1 result shown')).toBeInTheDocument()
    expect(screen.getByRole('rowheader', { name: student.fullName })).toBeInTheDocument()
    expect(screen.getByRole('cell', { name: lrnLabel(student.lrn) })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'View Profile' })).toHaveAttribute(
      'href',
      `/students/${student.id}`,
    )
  })

  it('keeps archived records hidden until requested', async () => {
    const user = userEvent.setup()
    const rows = await listStudents({ includeArchived: true, fullLrn: true })
    const archivedStudent = rows.find((student) => student.archived)

    expect(archivedStudent).toBeDefined()
    renderWithRouter(<StudentListPage />)
    await screen.findByRole('heading', { name: 'Student List' })

    await user.type(screen.getByLabelText('Search'), archivedStudent!.lrn)
    expect(await screen.findByText('No students found')).toBeInTheDocument()

    await user.click(screen.getByLabelText('Include archived'))
    const row = await screen.findByRole('row', { name: new RegExp(lrnLabel(archivedStudent!.lrn)) })
    expect(within(row).getByText('Archived')).toBeInTheDocument()
  })

  it('filters by grade level', async () => {
    const user = userEvent.setup()
    renderWithRouter(<StudentListPage />)

    await screen.findByRole('heading', { name: 'Student List' })
    await user.click(screen.getByLabelText('Grade level'))
    await user.click(await screen.findByRole('option', { name: 'Grade 12' })) // grade options load from the data layer

    await waitFor(() => {
      expect(screen.getByText(/results? shown/)).toBeInTheDocument()
    })
    for (const gradeCell of screen.getAllByRole('cell', { name: 'Grade 12' })) {
      expect(gradeCell).toBeInTheDocument()
    }
  })

  it('opens on incomplete records from ?record=incomplete', async () => {
    const incomplete = await listStudents({ recordStatus: 'incomplete' })
    expect(incomplete.length).toBeGreaterThan(0)
    renderWithRouter(<StudentListPage />, { route: '/students?record=incomplete' })

    expect(
      await screen.findByText(
        `${incomplete.length} result${incomplete.length === 1 ? '' : 's'} shown`,
      ),
    ).toBeInTheDocument()
    const table = within(screen.getByRole('table', { name: 'Student masterlist' }))
    expect(table.queryByText('Complete')).not.toBeInTheDocument()
    expect(table.getAllByText('Incomplete').length).toBeGreaterThan(0)
  })

  // The list used to fetch at most 80 students, so the rest were reachable only by search (Zean, November 17, 2026).
  it('pages through every matching student, 10 a page, with no cap', async () => {
    const user = userEvent.setup()
    const state = db()
    const template = state.students.find((student) => !student.archived)!
    for (let i = 0; i < 100; i += 1) {
      state.students.push({
        ...template,
        id: `paging-student-${i}`,
        lrn: String(910000000000 + i),
        firstName: 'Paging',
        lastName: `Zz Student ${String(i).padStart(3, '0')}`,
      })
    }
    const total = (await listStudents()).length
    expect(total).toBeGreaterThan(80)
    const pages = Math.ceil(total / 10)

    renderWithRouter(<StudentListPage />)
    expect(await screen.findByText(`${total} results shown`)).toBeInTheDocument()
    expect(screen.getByText(`Showing 1–10 of ${total} students`)).toBeInTheDocument()
    expect(screen.getByText(`Page 1 of ${pages}`)).toBeInTheDocument()
    const table = screen.getByRole('table', { name: 'Student masterlist' })
    expect(within(table).getAllByRole('row')).toHaveLength(11)

    await user.click(screen.getByRole('button', { name: 'Last page' }))
    expect(screen.getByText(`Page ${pages} of ${pages}`)).toBeInTheDocument()
    expect(screen.getByRole('rowheader', { name: /Zz Student 099/ })).toBeInTheDocument()
  })
})

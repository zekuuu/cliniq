import { useState } from 'react'
import { usePageSize, type PageSize } from '../../hooks/usePageSize'
import { sortTableRows, toggleTableSort, type TableSortState } from '../../lib/tableSort'

/**
 * Sorting and paging for a console table (cliniq-sorting-patterns, cliniq-pagination-patterns):
 * the whole list is sorted before a page is cut, and a new sort or filter returns to page 1.
 */
export function useTable<Row, Key extends string>(
  rows: readonly Row[],
  initial: TableSortState<Key>,
  valueFor: (row: Row, key: Key) => string | number | null | undefined,
) {
  const [sort, setSort] = useState(initial)
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = usePageSize()
  const sorted = sortTableRows(rows, sort, valueFor)
  const pageCount = Math.max(1, Math.ceil(sorted.length / pageSize))
  const current = Math.min(page, pageCount)
  return {
    pageRows: sorted.slice((current - 1) * pageSize, current * pageSize),
    resetPage: () => setPage(1),
    sortColumn: (key: Key, label: string) => ({
      label,
      direction: sort.key === key ? sort.direction : undefined,
      onSort: () => {
        setSort(toggleTableSort(sort, key))
        setPage(1)
      },
    }),
    pagination: {
      page: current,
      pageCount,
      total: sorted.length,
      pageSize,
      onPageChange: setPage,
      onPageSizeChange: (size: PageSize) => {
        setPageSize(size)
        setPage(1)
      },
    },
  }
}

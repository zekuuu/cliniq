/**
 * Adjust Stock's first batch: an expired batch that still holds stock (to dispose of it), else the
 * first batch with stock, else the first batch. An empty batch first would make every Remove fail.
 */
export function defaultAdjustBatchId(
  batches: { id: string; quantity: number; expirationDate: string | null }[],
  today: string,
): string {
  const withStock = batches.filter((batch) => batch.quantity > 0)
  return (
    withStock.find((batch) => batch.expirationDate && batch.expirationDate < today)?.id ??
    withStock[0]?.id ??
    batches[0]?.id ??
    ''
  )
}

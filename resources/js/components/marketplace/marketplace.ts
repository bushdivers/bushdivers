/** An aircraft type for sale (ShowMarketPlaceController). */
export interface MarketType {
  id: number
  name: string
  manufacturer: string
  type: string
  aircraftType: number | null
  imageUrl: string | null
  /** Null when it isn't built new any more. */
  newPrice: number | null
  /** The low used price; null when it isn't sold used. */
  usedFrom: number | null
  payload: number
  seats: number
  cruise: number
  hasFloats: boolean
}

export type MarketShow = 'all' | 'new' | 'used'

export interface MarketFilters {
  show: MarketShow
  search: string
  kinds: number[]
  makers: string[]
  floats: boolean
  inBudget: boolean
  /** Null for any price. */
  maxPrice: number | null
}

export const emptyFilters = (): MarketFilters => ({
  show: 'all',
  search: '',
  kinds: [],
  makers: [],
  floats: false,
  inBudget: false,
  maxPrice: null,
})

/** The cheapest way to buy the type, new or used as asked; null if neither. */
export function lowestPrice(t: MarketType, show: MarketShow): number | null {
  const prices = [
    show !== 'used' ? t.newPrice : null,
    show !== 'new' ? t.usedFrom : null,
  ].filter((p): p is number => p !== null)
  return prices.length ? Math.min(...prices) : null
}

export function filterMarket(
  list: MarketType[],
  f: MarketFilters,
  balance: number
): MarketType[] {
  const q = f.search.trim().toLowerCase()
  return list.filter((t) => {
    const price = lowestPrice(t, f.show)
    return (
      price !== null &&
      (!q ||
        [t.name, t.type, t.manufacturer].some((s) =>
          s.toLowerCase().includes(q)
        )) &&
      (f.kinds.length === 0 ||
        (t.aircraftType !== null && f.kinds.includes(t.aircraftType))) &&
      (f.makers.length === 0 || f.makers.includes(t.manufacturer)) &&
      (!f.floats || t.hasFloats) &&
      (!f.inBudget || price <= balance) &&
      (f.maxPrice === null || price <= f.maxPrice)
    )
  })
}

/** How many of the list fall under each key, for filter counts. */
export function countBy<K extends string | number>(
  list: MarketType[],
  key: (t: MarketType) => K | null
): Map<K, number> {
  const counts = new Map<K, number>()
  for (const t of list) {
    const k = key(t)
    if (k !== null) counts.set(k, (counts.get(k) ?? 0) + 1)
  }
  return counts
}

/** One line on a purchase invoice (CalcAircraftPurchase). */
export interface InvoiceLine {
  key: string
  label: string
  amount: number
}

export interface Invoice {
  lines: InvoiceLine[]
  total: number
}

/** Does the buyer's registration differ from the aircraft's? Case doesn't count. */
export const changesRegistration = (current: string, wanted: string) =>
  wanted.trim() !== '' &&
  wanted.trim().toUpperCase() !== current.trim().toUpperCase()

/**
 * A used aircraft's invoice with the optional fees the buyer picked, the
 * same rule the server charges by (CalcAircraftPurchase::forUsed).
 */
export function usedInvoice(
  base: Invoice,
  fees: { reRegistration: number; inspection: number },
  opts: { reRegister: boolean; inspection: boolean }
): Invoice {
  const lines = [...base.lines]
  if (opts.reRegister)
    lines.push({
      key: 'reRegistration',
      label: 'Re-registration',
      amount: fees.reRegistration,
    })
  if (opts.inspection)
    lines.push({
      key: 'inspection',
      label: 'Pre-purchase inspection',
      amount: fees.inspection,
    })
  const total =
    Math.round(lines.reduce((sum, l) => sum + l.amount, 0) * 100) / 100
  return { lines, total }
}

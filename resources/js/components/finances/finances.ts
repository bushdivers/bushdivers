/** Types and helpers for My finances (`ShowUserFinancesController`). */

export type Category =
  | 'contract'
  | 'bonus'
  | 'fuel'
  | 'rental'
  | 'maintenance'
  | 'aircraft'
  | 'loan'
  | 'fees'

export type TransactionFilter = 'all' | 'income' | 'costs' | 'loan' | 'flights'

export interface Transaction {
  id: number
  date: string
  label: string
  category: Category
  amount: number
  /** The balance after this transaction. */
  balance: number
  flight: {
    id: string
    from: string | null
    to: string | null
    registration: string | null
    /** Only flown flights have a logbook page. */
    inLogbook: boolean
  } | null
}

export interface Summary {
  balance: number
  change30Days: number
  netWorth: number
}

export interface Credit {
  limit: number
  owed: number
  available: number
  nextRank: { name: string; points: number; limit: number } | null
}

export interface Loan {
  borrowed: number
  owed: number
  monthlyPayment: number
  nextPaymentAt: string | null
  dueAtNextPayment: number
  interestSoFar: number
  autoPay: boolean
  /** Missed payments not yet made up; behind while above 0. */
  arrears: number
  paidOffBy: string | null
}

export interface LoanTerms {
  /** 0.065 for 6.5%. */
  apr: number
  termMonths: number
  lateFee: number
}

export interface UpcomingCost {
  date: string
  title: string
  detail: string
  amount: number
  estimate: boolean
}

export interface DailyBalance {
  date: string
  balance: number
}

export interface MonthSummary {
  in: number
  out: number
  net: number
  categories: { category: Category; total: number }[]
  bestEarner: { registration: string; total: number } | null
}

export const categories: Record<Category, { label: string; badge: string }> = {
  contract: { label: 'Contract', badge: 'bg-good-soft text-good' },
  bonus: { label: 'Bonus', badge: 'bg-good-soft text-good' },
  fuel: { label: 'Fuel', badge: 'bg-info-soft text-info' },
  rental: { label: 'Rental', badge: 'bg-warn-soft text-warn' },
  maintenance: { label: 'Maintenance', badge: 'bg-warn-soft text-warn' },
  aircraft: { label: 'Aircraft', badge: 'bg-primary-soft text-primary-text' },
  loan: { label: 'Loan', badge: 'bg-primary-soft text-primary-text' },
  fees: { label: 'Fees', badge: 'bg-sunken text-foreground-2' },
}

export const filters: { value: TransactionFilter; label: string }[] = [
  { value: 'all', label: 'All' },
  { value: 'income', label: 'Income' },
  { value: 'costs', label: 'Costs' },
  { value: 'loan', label: 'Loan' },
  { value: 'flights', label: 'Flight-related' },
]

export type Range = '30d' | '90d' | '1y'

export const ranges: {
  value: Range
  label: string
  days: number
  title: string
}[] = [
  { value: '30d', label: '30d', days: 30, title: 'last 30 days' },
  { value: '90d', label: '90d', days: 90, title: 'last 90 days' },
  { value: '1y', label: '1y', days: 365, title: 'last year' },
]

/** The last `days` of a daily series (the whole series when shorter). */
export function lastDays(series: DailyBalance[], days: number): DailyBalance[] {
  return series.slice(-days)
}

/**
 * Points for a line chart of balances in a `width` × `height` box, oldest on
 * the left. The vertical scale runs from a little under the lowest balance to
 * a little over the highest, on round gridlines.
 */
export function chartGeometry(
  series: DailyBalance[],
  width: number,
  height: number
): {
  points: [number, number][]
  gridlines: { value: number; y: number }[]
} {
  if (series.length === 0) return { points: [], gridlines: [] }

  const values = series.map((d) => d.balance)
  const { min, max, step } = niceScale(Math.min(...values), Math.max(...values))
  const y = (v: number) => height - ((v - min) / (max - min)) * height
  const x = (i: number) =>
    series.length === 1 ? width : (i / (series.length - 1)) * width

  const gridlines = []
  for (let v = min; v <= max + step / 2; v += step) {
    gridlines.push({ value: v, y: y(v) })
  }

  return {
    points: series.map((d, i) => [x(i), y(d.balance)]),
    gridlines,
  }
}

/** A range covering `low`–`high` in about four round steps (1, 2, 2.5 or 5 × 10ⁿ). */
export function niceScale(
  low: number,
  high: number
): { min: number; max: number; step: number } {
  // A flat line gets some room around it; whole dollars at the least.
  const span = high - low || Math.abs(high) || 1000
  const rough = span / 4
  const power = 10 ** Math.floor(Math.log10(rough))
  const step =
    [1, 2, 2.5, 5, 10].map((m) => m * power).find((s) => s >= rough) ??
    10 * power
  const min = Math.floor(low / step) * step
  let max = Math.ceil(high / step) * step
  if (max === min) max = min + step
  return { min, max, step }
}

/** Share of what was borrowed that has been paid back, 0–1. */
export function repaidShare(loan: Pick<Loan, 'owed' | 'borrowed'>): number {
  if (loan.borrowed <= 0) return 0
  return Math.min(1, Math.max(0, 1 - loan.owed / loan.borrowed))
}

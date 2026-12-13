/**
 * Shared formatters for aviation data. Use these rather than formatting
 * inline, and render the result in the mono font (`font-mono`).
 */

const whole = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 })

type Numeric = number | string | null | undefined

function toNumber(value: Numeric): number | null {
  if (value === null || value === undefined || value === '') return null
  const n = typeof value === 'number' ? value : Number(value)
  return Number.isFinite(n) ? n : null
}

/** Weight in pounds: `2,050 lb`. */
export function lb(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${whole.format(n)} lb`
}

/** Distance in nautical miles: `168 nm`. */
export function nm(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${whole.format(n)} nm`
}

/** A plain count with thousands separators: `12,480`. */
export function count(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : whole.format(n)
}

/** Money in whole dollars: `$4,920`, `-$310`. */
export function money(value: Numeric): string {
  const n = toNumber(value)
  if (n === null) return '—'
  const formatted = `$${whole.format(Math.abs(n))}`
  return n < 0 ? `-${formatted}` : formatted
}

/** Duration in minutes as hours:minutes: `1:01`. */
export function hhmm(minutes: Numeric): string {
  const n = toNumber(minutes)
  if (n === null) return '—'
  const total = Math.round(n)
  return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`
}

const relativeDays = new Intl.RelativeTimeFormat('en', { numeric: 'auto' })

/** Calendar days since a date: `today`, `yesterday`, `3 days ago`. */
export function daysAgo(date: string | Date, now: Date = new Date()): string {
  const then = new Date(date)
  if (Number.isNaN(then.getTime())) return '—'
  const startOfDay = (d: Date) =>
    new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime()
  const days = Math.round((startOfDay(now) - startOfDay(then)) / 86_400_000)
  return relativeDays.format(-days, 'day')
}

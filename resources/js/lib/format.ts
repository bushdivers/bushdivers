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

const twoPlaces = new Intl.NumberFormat('en-US', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

/**
 * Money to the cent, for ledgers: `$1,506.00`, `-$123.30`. With `signed`,
 * income gets a plus: `+$1,506.00`.
 */
export function cents(value: Numeric, signed = false): string {
  const n = toNumber(value)
  if (n === null) return '—'
  const formatted = `$${twoPlaces.format(Math.abs(n))}`
  if (n < 0) return `-${formatted}`
  return signed && n > 0 ? `+${formatted}` : formatted
}

/** Altitude in feet: `9,500 ft`. */
export function ft(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${whole.format(n)} ft`
}

/** Speed in knots: `142 kt`. */
export function kt(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${whole.format(n)} kt`
}

/** Vertical speed, signed when climbing: `+800 fpm`, `-600 fpm`, `0 fpm`. */
export function fpm(value: Numeric): string {
  const n = toNumber(value)
  if (n === null) return '—'
  const rounded = Math.round(n)
  return `${rounded > 0 ? '+' : ''}${whole.format(rounded)} fpm`
}

/** Heading in whole degrees: `312°`, `005°`. */
export function deg(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${String(Math.round(n) % 360).padStart(3, '0')}°`
}

/** Clock time in UTC (Zulu): `14:52Z`. */
export function zulu(date: string | Date | null | undefined): string {
  if (!date) return '—'
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '—'
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}Z`
}

/** Time elapsed since a moment: `just now`, `58 min ago`, `2 h 5 min ago`. */
export function elapsed(
  date: string | Date | null | undefined,
  now: Date = new Date()
): string {
  if (!date) return '—'
  const then = new Date(date)
  if (Number.isNaN(then.getTime())) return '—'
  const minutes = Math.max(
    0,
    Math.floor((now.getTime() - then.getTime()) / 60_000)
  )
  if (minutes < 1) return 'just now'
  if (minutes < 60) return `${minutes} min ago`
  const rest = minutes % 60
  return `${Math.floor(minutes / 60)} h${rest ? ` ${rest} min` : ''} ago`
}

/** Duration in minutes as hours:minutes: `1:01`. */
export function hhmm(minutes: Numeric): string {
  const n = toNumber(minutes)
  if (n === null) return '—'
  const total = Math.round(n)
  return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`
}

const tenth = new Intl.NumberFormat('en-US', {
  minimumFractionDigits: 1,
  maximumFractionDigits: 1,
})

/** Hours from minutes, to a tenth: `1,023.7 h` (airframe and engine times). */
export function hours(minutes: Numeric): string {
  const n = toNumber(minutes)
  return n === null ? '—' : `${tenth.format(n / 60)} h`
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

/**
 * Time until a deadline, coarse: `8 days left`, `1 day left`, `5 h left`,
 * `40 min left`, `Expired`.
 */
export function timeLeft(
  date: string | Date | null | undefined,
  now: Date = new Date()
): string {
  if (!date) return '—'
  const then = new Date(date)
  if (Number.isNaN(then.getTime())) return '—'
  const minutes = Math.floor((then.getTime() - now.getTime()) / 60_000)
  if (minutes <= 0) return 'Expired'
  if (minutes < 60) return `${minutes} min left`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours} h left`
  const days = Math.floor(hours / 24)
  return `${days} ${days === 1 ? 'day' : 'days'} left`
}

/** Fuel price per US gallon, in cents: `$6.85/gal`. */
export function perGallon(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `$${n.toFixed(2)}/gal`
}

/** A volume of fuel in US gallons: `1,371 gal`. */
export function gal(value: Numeric): string {
  const n = toNumber(value)
  return n === null ? '—' : `${whole.format(n)} gal`
}

/**
 * A fraction as a percentage: `percent(0.42)` → `42%`, `percent(0.065, 1)`
 * → `6.5%` (APR).
 */
export function percent(fraction: Numeric, places = 0): string {
  const n = toNumber(fraction)
  if (n === null) return '—'
  return `${(n * 100).toFixed(places)}%`
}

const dayDateFormat = new Intl.DateTimeFormat('en-GB', {
  weekday: 'short',
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  timeZone: 'UTC',
})

/** A calendar date in UTC, to sit with Zulu times: `Wed 2 Jul 2025`. */
export function dayDate(date: string | Date | null | undefined): string {
  if (!date) return '—'
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '—'
  return dayDateFormat.format(d).replace(',', '')
}

const shortDateFormat = new Intl.DateTimeFormat('en-GB', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  timeZone: 'UTC',
})

/** A calendar date without the weekday: `13 Aug 2026`. */
export function shortDate(date: string | Date | null | undefined): string {
  if (!date) return '—'
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '—'
  return shortDateFormat.format(d)
}

const dayMonthFormat = new Intl.DateTimeFormat('en-GB', {
  day: 'numeric',
  month: 'short',
  timeZone: 'UTC',
})

/** Day and month, for lists within the year: `14 Dec`. */
export function dayMonth(date: string | Date | null | undefined): string {
  if (!date) return '—'
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '—'
  return dayMonthFormat.format(d)
}

const monthYearFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'short',
  year: 'numeric',
  timeZone: 'UTC',
})

/**
 * The `YYYY-MM` month (UTC) a date falls in, as the server groups by month:
 * the key `monthName` and `monthLabel` take.
 */
export function monthKey(date: string | Date | null | undefined): string {
  if (!date) return ''
  const d = new Date(date)
  return Number.isNaN(d.getTime()) ? '' : d.toISOString().slice(0, 7)
}

const monthNameFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'short',
  timeZone: 'UTC',
})
const longMonthNameFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'long',
  timeZone: 'UTC',
})
const monthLabelFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'long',
  year: 'numeric',
  timeZone: 'UTC',
})

const fromMonthKey = (key: string): Date | null => {
  const d = new Date(`${key}-01T00:00:00Z`)
  return Number.isNaN(d.getTime()) ? null : d
}

/** `2026-12` → `Dec` (or `December` with `long`). */
export function monthName(key: string, long = false): string {
  const d = fromMonthKey(key)
  if (!d) return '—'
  return (long ? longMonthNameFormat : monthNameFormat).format(d)
}

/** `2025-07` → `July 2025`, for month group headings. */
export function monthLabel(key: string): string {
  const d = fromMonthKey(key)
  return d ? monthLabelFormat.format(d) : '—'
}

/** Month and year: `Mar 2021`. */
export function monthYear(date: string | Date | null | undefined): string {
  if (!date) return '—'
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '—'
  return monthYearFormat.format(d)
}

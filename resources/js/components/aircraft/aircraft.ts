import { hours, shortDate } from '@/lib/format'

/**
 * Shared types and rules for the My aircraft pages. Condition and check
 * limits match the server (Aircraft::maintenance_status,
 * DescribeAircraftHealth); the server decides `needsMaintenance`.
 */

export interface AirportRef {
  icao: string
  name: string
}

export interface EngineHealth {
  id: number
  number: number
  condition: number
  minsSince100hr: number
  minsSinceTbo: number
  tboMins: number
}

export interface AircraftHealth {
  condition: number
  needsMaintenance: boolean
  annual: { lastAt: string | null; dueAt: string | null; overdue: boolean }
  engines: EngineHealth[]
}

/** A filed flight in this aircraft, or one being flown. */
export type ActiveFlight = 'filed' | 'flying' | null

export type Tone = 'good' | 'warn' | 'danger' | 'info' | 'muted'

/** Aircraft at or below this condition can only fly empty (to maintenance). */
export const MAINTENANCE_CONDITION = 25
/** Below this, maintenance costs more (PerformMaintenanceController). */
export const COSTLIER_CONDITION = 70
export const HUNDRED_HOUR_MINS = 100 * 60
/** Warn this long before a check is due. */
const SOON_MINS = 10 * 60
const SOON_DAYS = 30

/** The colour for a condition bar or figure. */
export function conditionTone(condition: number): Tone {
  if (condition >= 85) return 'good'
  if (condition > MAINTENANCE_CONDITION) return 'warn'
  return 'danger'
}

export const toneText: Record<Tone, string> = {
  good: 'text-good',
  warn: 'text-warn',
  danger: 'text-danger',
  info: 'text-info',
  muted: 'text-muted-foreground',
}

export const toneBar: Record<Tone, string> = {
  good: 'bg-good',
  warn: 'bg-warn',
  danger: 'bg-danger',
  info: 'bg-info',
  muted: 'bg-muted-foreground',
}

export interface Status {
  tone: Tone
  label: string
}

/** One line for where the aircraft stands right now. */
export function aircraftStatus(
  flight: ActiveFlight,
  needsMaintenance: boolean
): Status {
  if (flight === 'flying') return { tone: 'info', label: 'In flight' }
  if (flight === 'filed') return { tone: 'info', label: 'Dispatched' }
  if (needsMaintenance) return { tone: 'warn', label: 'Needs maintenance' }
  return { tone: 'good', label: 'Parked' }
}

export interface Note {
  tone: Tone
  text: string
}

/** Whole days until a date, rounded up; 0 or less once it's passed. */
export const daysUntil = (date: string, now: Date = new Date()) =>
  Math.ceil((new Date(date).getTime() - now.getTime()) / 86_400_000)

/** How far `now` is through the period from `start` to `end`, 0–100. */
export function periodProgress(
  start: string,
  end: string,
  now: Date = new Date()
): number {
  const from = new Date(start).getTime()
  const to = new Date(end).getTime()
  if (to <= from) return 100
  return Math.min(
    100,
    Math.max(0, ((now.getTime() - from) / (to - from)) * 100)
  )
}

/** The annual inspection's place in its year: progress 0–100 and days left. */
export function annualStatus(
  annual: AircraftHealth['annual'],
  now: Date = new Date()
): { progress: number; days: number | null } {
  const { lastAt, dueAt } = annual
  return {
    progress: lastAt && dueAt ? periodProgress(lastAt, dueAt, now) : 0,
    days: dueAt ? daysUntil(dueAt, now) : null,
  }
}

/** The engine closest to its 100-hour check, and the minutes left (≤ 0 when due). */
export function next100hr(engines: EngineHealth[]): number | null {
  if (engines.length === 0) return null
  return Math.min(...engines.map((e) => HUNDRED_HOUR_MINS - e.minsSince100hr))
}

/** The engine closest to overhaul, and the minutes left (≤ 0 when due). */
export function nextOverhaul(engines: EngineHealth[]): number | null {
  if (engines.length === 0) return null
  return Math.min(...engines.map((e) => e.tboMins - e.minsSinceTbo))
}

/**
 * What a pilot should know about an owned aircraft's upkeep, most urgent
 * first: condition, the annual inspection, the 100-hour check and overhaul.
 */
export function healthNotes(
  health: AircraftHealth,
  now: Date = new Date()
): Note[] {
  const notes: Note[] = []
  const c = Math.round(health.condition)

  if (c <= MAINTENANCE_CONDITION) {
    notes.push({
      tone: 'danger',
      text: `Condition ${c}%: it can only fly empty until it's maintained`,
    })
  } else if (c < COSTLIER_CONDITION) {
    notes.push({
      tone: 'warn',
      text: `Condition ${c}%: maintenance costs more below ${COSTLIER_CONDITION}%`,
    })
  }

  const { lastAt, dueAt, overdue } = health.annual
  if (overdue && dueAt) {
    notes.push({
      tone: 'danger',
      text: `Annual inspection overdue since ${shortDate(dueAt)}`,
    })
  } else if (dueAt && daysUntil(dueAt, now) <= SOON_DAYS) {
    const days = daysUntil(dueAt, now)
    notes.push({
      tone: 'warn',
      text: `Annual inspection due in ${days} ${days === 1 ? 'day' : 'days'}`,
    })
  } else if (lastAt) {
    notes.push({
      tone: 'good',
      text: `Annual inspection done ${shortDate(lastAt)}`,
    })
  }

  const hundred = next100hr(health.engines)
  if (hundred !== null) {
    if (hundred <= 0) {
      notes.push({ tone: 'danger', text: '100-hour check overdue' })
    } else {
      notes.push({
        tone: hundred <= SOON_MINS ? 'warn' : 'muted',
        text: `100-hour check in ${hours(hundred)}`,
      })
    }
  }

  const overhaul = nextOverhaul(health.engines)
  if (overhaul !== null && overhaul <= 0) {
    notes.push({ tone: 'danger', text: 'Engine past TBO: overhaul due' })
  }

  const order: Tone[] = ['danger', 'warn', 'good', 'info', 'muted']
  return notes.sort((a, b) => order.indexOf(a.tone) - order.indexOf(b.tone))
}

export interface RentalCharges {
  /** Hourly charges already paid after each flight. */
  flown: number
  /** What returning it now would add (minimum, late, drop-off). */
  lines: { key: string; label: string; amount: number }[]
  total: number
}

export interface RentalPeriod {
  /** How much of the rental period has gone, 0–100. */
  used: number
  late: boolean
  /** "2 days left", "5 h left", "1 day late". */
  label: string
}

/** Where a rental is in its period, or null for one without dates. */
export function rentalPeriod(
  startedAt: string | null,
  returnBy: string | null,
  now: Date = new Date()
): RentalPeriod | null {
  if (!startedAt || !returnBy) return null
  const left = new Date(returnBy).getTime() - now.getTime()
  const used = periodProgress(startedAt, returnBy, now)
  const hours = Math.abs(left) / 3_600_000
  const days = Math.ceil(hours / 24)

  if (left < 0) {
    return {
      used: 100,
      late: true,
      label: `${days} ${days === 1 ? 'day' : 'days'} late`,
    }
  }
  const daysLeft = Math.round(hours / 24)
  return {
    used,
    late: false,
    label:
      hours < 24
        ? `${Math.max(1, Math.floor(hours))} h left`
        : `${daysLeft} ${daysLeft === 1 ? 'day' : 'days'} left`,
  }
}

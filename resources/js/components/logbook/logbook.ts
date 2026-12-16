/** Types and helpers for a logbook flight (`ShowPirepController`). */
import type { AirportInfo } from '@/components/airport/airport'

export interface LogbookAirport {
  icao: string
  name: string
  lat: number
  lon: number
}

export type LandingBand = 'Butter' | 'Smooth' | 'Firm' | 'Hard'

export interface Landing {
  /** fpm, always positive. */
  rate: number
  band: LandingBand
  /** Degrees; the sim reports nose up as negative. */
  pitch: number | null
  bank: number | null
  unusualBank: boolean
  lat: number | null
  lon: number | null
}

export interface LogbookFlight {
  id: string
  inReview: boolean
  isManual: boolean
  submittedAt: string | null
  blockOff: string | null
  blockOn: string | null
  /** Minutes. */
  flightTime: number | null
  distance: number
  /** US gallons. */
  fuelUsed: number | null
  score: number
  /** The full airport, for its hover card. */
  departure: LogbookAirport & AirportInfo
  arrival: LogbookAirport & AirportInfo
  aircraft: {
    /** Null for rentals, which have no aircraft page. */
    id: number | null
    registration: string
    type: string
    source: 'fleet' | 'owned' | 'rental'
  } | null
  tour: { id: number; title: string } | null
  landing: Landing | null
}

export interface Narrative {
  route: string[]
  landing: string[]
}

/**
 * The landing scale, matching `DescribeFlight`'s bands: each band's upper
 * limit (fpm) and its status colour. The bar ends at 1,000+ fpm.
 */
export const landingBands: {
  band: LandingBand
  below: number
  bar: string
  badge: string
}[] = [
  {
    band: 'Butter',
    below: 200,
    bar: 'bg-good',
    badge: 'bg-good-soft text-good',
  },
  {
    band: 'Smooth',
    below: 400,
    bar: 'bg-info',
    badge: 'bg-info-soft text-info',
  },
  { band: 'Firm', below: 600, bar: 'bg-warn', badge: 'bg-warn-soft text-warn' },
  {
    band: 'Hard',
    below: 1000,
    bar: 'bg-danger',
    badge: 'bg-danger-soft text-danger',
  },
]

export const LANDING_SCALE_MAX = 1000

export const bandBadge = (band: LandingBand): string =>
  landingBands.find((b) => b.band === band)!.badge

/** Where a touchdown rate sits on the scale, 0–100 (%). */
export function scalePosition(rate: number): number {
  return (
    (Math.min(Math.max(rate, 0), LANDING_SCALE_MAX) / LANDING_SCALE_MAX) * 100
  )
}

/** Pitch as pilots say it: `6.9° nose up`, `2.0° nose down`, `level`. */
export function pitchText(pitch: number | null): string {
  if (pitch === null) return '—'
  const size = Math.abs(pitch).toFixed(1)
  if (Number(size) === 0) return 'level'
  return `${size}° nose ${pitch < 0 ? 'up' : 'down'}`
}

/** Bank angle without a side (the sim's sign isn't reliable): `62.8°`. */
export function bankText(bank: number | null): string {
  return bank === null ? '—' : `${Math.abs(bank).toFixed(1)}°`
}

/** A row of the logbook list (`ShowLogbookController`). */
export interface LogbookRow {
  id: string
  submittedAt: string | null
  inReview: boolean
  departure: { icao: string | null; name: string | null }
  arrival: { icao: string | null; name: string | null }
  aircraft: { registration: string; type: string | null } | null
  tour: string | null
  flightTime: number | null
  distance: number
  /** fpm, positive; null when none was recorded (manual pireps). */
  landingRate: number | null
  landingBand: LandingBand | null
  score: number
  pay: number
}

/** Totals for a month of matching flights, keyed `YYYY-MM`. */
export interface LogbookMonth {
  month: string
  flights: number
  minutes: number
  pay: number
}

/** The `YYYY-MM` (UTC) a flight belongs to, as the server groups them. */
export const monthKey = (date: string | null): string =>
  date ? new Date(date).toISOString().slice(0, 7) : ''

const monthFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'long',
  year: 'numeric',
  timeZone: 'UTC',
})

/** `2025-07` → `July 2025`. */
export const monthLabel = (key: string): string =>
  monthFormat.format(new Date(`${key}-01T00:00:00Z`))

/** Day of the month for a list row: `Jul 02`. */
export function shortDay(date: string | null): string {
  if (!date) return '—'
  const d = new Date(date)
  const month = d.toLocaleString('en-GB', { month: 'short', timeZone: 'UTC' })
  return `${month} ${String(d.getUTCDate()).padStart(2, '0')}`
}

/** Loaded rows in their months, keeping the server's order. */
export function groupByMonth(
  rows: LogbookRow[],
  months: LogbookMonth[]
): { month: LogbookMonth; rows: LogbookRow[] }[] {
  const byKey = new Map<string, LogbookRow[]>()
  for (const row of rows) {
    const key = monthKey(row.submittedAt)
    byKey.set(key, [...(byKey.get(key) ?? []), row])
  }
  return months
    .filter((m) => byKey.has(m.month))
    .map((m) => ({ month: m, rows: byKey.get(m.month)! }))
}

/** Career totals for the logbook header. */
export interface LogbookStats {
  flights: number
  flightsThisMonth: number
  minutes: number
  averageMinutes: number | null
  points: number
  rank: string | null
  distance: number
  longest: number
}

export interface MapPoint {
  icao: string
  lat: number
  lon: number
}

/** An airport pair flown (either way round) and how often. */
export interface FlownRoute {
  from: MapPoint
  to: MapPoint
  flights: number
}

/** One flight's recorded track, asked for when it's picked on the map. */
export interface FlightTrack {
  id: string
  from: MapPoint
  to: MapPoint
  /** [lon, lat] in time order. */
  track: [number, number][]
  touchdown: [number, number] | null
}

export type LogbookView = 'map' | 'list'

/** Route line width in px: 2 for a route flown once, up to 7 for the busiest. */
export function routeWidth(flights: number, busiest: number): number {
  if (busiest <= 1) return 2
  return 2 + ((Math.min(flights, busiest) - 1) / (busiest - 1)) * 5
}

/** Types and helpers for the Bush Divers HQ tabs (`App\Http\Controllers\Hq`). */
import type { Tone } from '@/components/aircraft/aircraft'

/** Shown in the tab labels on every HQ page. */
export interface HqCounts {
  fleet: number
  hubs: number
}

export type FleetStatus = 'available' | 'dispatched' | 'flying' | 'maintenance'

export interface CompanyFlight {
  pilotId: string | null
  pilot: string | null
  from: string | null
  to: string | null
}

export interface CompanyAircraft {
  id: number
  registration: string
  name: string
  seats: number
  payload: number
  hub: string | null
  location: string | null
  atHub: boolean
  status: FleetStatus
  maintenanceReason: string | null
  flight: CompanyFlight | null
  airframeMins: number
  /** Minutes to the next 100-hour check; 0 or less when due. */
  nextCheckMins: number | null
  condition: number
  /** Available at the pilot's current airport. */
  canFly: boolean
}

export interface Hub {
  icao: string
  name: string
  location: string | null
  country: string | null
  runway: { length: number | null; surface: string | null }
  avgas: boolean
  jetFuel: boolean
  aircraft: number
  onGround: number
  types: string[]
  openContracts: number
}

export interface HubWeather {
  tempC: number | null
  windDegrees: number | null
  windKts: number | null
  gustKts: number | null
  flightCategory: string | null
}

export interface MonthTotals {
  /** `2026-12` */
  month: string
  income: number
  /** Positive: what went out. */
  costs: number
  /** Closing balance. */
  balance: number
}

export type CostCategory =
  | 'income'
  | 'fuel'
  | 'pay'
  | 'maintenance'
  | 'fees'
  | 'hubs'
  | 'aircraft'
  | 'other'

export interface CompanyTransaction {
  id: number
  date: string
  label: string
  memo: string | null
  category: CostCategory
  amount: number
  balance: number
  flight: {
    from: string | null
    to: string | null
    registration: string | null
  } | null
}

export interface Health {
  status: 'healthy' | 'watch' | 'risk'
  monthsCovered: number | null
  lastMonthNet: number | null
}

export const statuses: Record<FleetStatus, { label: string; tone: Tone }> = {
  available: { label: 'Available', tone: 'good' },
  dispatched: { label: 'Dispatched', tone: 'info' },
  flying: { label: 'Flying', tone: 'info' },
  maintenance: { label: 'Maintenance', tone: 'warn' },
}

/** Badge classes per tone. */
export const toneBadge: Record<Tone, string> = {
  good: 'bg-good-soft text-good',
  warn: 'bg-warn-soft text-warn',
  danger: 'bg-danger-soft text-danger',
  info: 'bg-info-soft text-info',
  muted: 'bg-sunken text-foreground-2',
}

export const costCategories: Record<
  CostCategory,
  { label: string; badge: string }
> = {
  income: { label: 'Income', badge: 'bg-good-soft text-good' },
  fuel: { label: 'Fuel', badge: 'bg-info-soft text-info' },
  pay: { label: 'Pilot pay', badge: 'bg-primary-soft text-primary-text' },
  maintenance: { label: 'Maintenance', badge: 'bg-warn-soft text-warn' },
  fees: { label: 'Landing & handling', badge: 'bg-sunken text-foreground-2' },
  hubs: { label: 'Hub rent', badge: 'bg-sunken text-foreground-2' },
  aircraft: { label: 'Aircraft fees', badge: 'bg-sunken text-foreground-2' },
  other: { label: 'Other', badge: 'bg-sunken text-foreground-2' },
}

/** In use = dispatched or flying; the filter groups them. */
export type FleetFilter = 'all' | 'available' | 'inUse' | 'maintenance'

export function matchesFilter(
  aircraft: Pick<CompanyAircraft, 'status'>,
  filter: FleetFilter
): boolean {
  if (filter === 'all') return true
  if (filter === 'inUse')
    return aircraft.status === 'flying' || aircraft.status === 'dispatched'
  return aircraft.status === filter
}

/** How many aircraft are in each filter. */
export function filterCounts(
  fleet: Pick<CompanyAircraft, 'status'>[]
): Record<FleetFilter, number> {
  const count = (f: FleetFilter) =>
    fleet.filter((a) => matchesFilter(a, f)).length
  return {
    all: fleet.length,
    available: count('available'),
    inUse: count('inUse'),
    maintenance: count('maintenance'),
  }
}

const monthFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'short',
  timeZone: 'UTC',
})
const longMonthFormat = new Intl.DateTimeFormat('en-GB', {
  month: 'long',
  timeZone: 'UTC',
})

/** `2026-12` → `Dec` (or `December` with `long`). */
export function monthName(month: string, long = false): string {
  const d = new Date(`${month}-01T00:00:00Z`)
  if (Number.isNaN(d.getTime())) return '—'
  return (long ? longMonthFormat : monthFormat).format(d)
}

/** One sentence for the health banner. */
export function healthSentence(health: Health): string {
  const covered =
    health.monthsCovered === null
      ? 'No costs recorded yet'
      : `Cash covers about ${Math.round(health.monthsCovered)} ${Math.round(health.monthsCovered) === 1 ? 'month' : 'months'} of costs`
  if (health.lastMonthNet === null) return `${covered}.`
  if (health.lastMonthNet > 0)
    return `${covered}, and income beat costs last month.`
  if (health.lastMonthNet < 0)
    return `${covered}, and costs beat income last month.`
  return `${covered}, and last month broke even.`
}

export const healthLabels: Record<
  Health['status'],
  { label: string; tone: Tone }
> = {
  healthy: { label: 'Healthy', tone: 'good' },
  watch: { label: 'Watch', tone: 'warn' },
  risk: { label: 'At risk', tone: 'danger' },
}

/** Wind as `080/09`, with gusts `080/09G18`, or `Calm`; null when unknown. */
export function wind(weather: HubWeather): string | null {
  if (weather.windKts === null) return null
  if (weather.windKts === 0) return 'Calm'
  const speed = String(Math.round(weather.windKts)).padStart(2, '0')
  const gust = weather.gustKts ? `G${Math.round(weather.gustKts)}` : ''
  if (weather.windDegrees === null) return `VRB/${speed}${gust}`
  return `${String(Math.round(weather.windDegrees) % 360).padStart(3, '0')}/${speed}${gust}`
}

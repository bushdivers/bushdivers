/** Types and helpers for the admin dashboard (`App\Services\Admin\AdminDashboard`). */

export interface DashboardSummary {
  flights: number
  flightsBefore: number
  hours: number
  hoursBefore: number
  activePilots: number
  members: number
  newPilots: number
  newPilotsYetToFly: number
  toReview: number
  oldestReviewDays: number | null
}

export interface DayFlights {
  date: string
  flights: number
}

export interface TopPilot {
  id: number
  pilotId: string | null
  name: string
  flights: number
  hours: number
}

export interface Share {
  label: string
  pilots: number
  percent: number
}

export interface TrackerVersions {
  latest: string | null
  versions: Share[]
  /** Pilots not on the latest version. */
  behind: number
}

/** The periods the dashboard can show, in days (ShowDashboardController). */
export const periods = [
  { value: '7', label: '7 days' },
  { value: '30', label: '30 days' },
  { value: '90', label: '3 months' },
] as const
export type Period = (typeof periods)[number]['value']

/** "7 days", "30 days", "3 months". */
export function periodLabel(days: number): string {
  return periods.find((p) => p.value === String(days))?.label ?? `${days} days`
}

/** "+9%" / "−4%" against the period before; null when there's nothing to compare. */
export function change(now: number, before: number): string | null {
  if (before <= 0) return null
  const pct = Math.round(((now - before) / before) * 100)
  if (pct === 0) return '±0%'
  return pct > 0 ? `+${pct}%` : `−${Math.abs(pct)}%`
}

/** A round top for the chart's y axis (at least 10; steps of 10, then half a power of ten). */
export function axisMax(values: number[]): number {
  const max = Math.max(1, ...values)
  if (max <= 10) return 10
  const step = max <= 60 ? 10 : 10 ** Math.floor(Math.log10(max)) / 2
  return Math.ceil(max / step) * step
}

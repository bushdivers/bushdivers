/** Types and helpers for the Community jobs page. */
import type { AirportInfo } from '@/components/airport/airport'

/** The full airport, for its hover card, plus the `icao` the map reads. */
export type MissionAirport = AirportInfo & {
  icao: string
  lat: number
  lon: number
}

export interface Mission {
  id: number
  name: string
  /** HTML from the admin editor; sanitise before showing. */
  description: string | null
  allowPrivate: boolean
  hub: MissionAirport | null
}

export interface MissionJob {
  id: number
  from: MissionAirport | null
  to: MissionAirport | null
  kind: 'cargo' | 'passenger'
  cargo: string
  qty: number
  remaining: number
  completed: boolean
  distance: number | null
}

export interface Ferry {
  id: number
  registration: string
  type: string | null
  name: string | null
  location: MissionAirport | null
  /** Nautical miles from where it is to the hub. */
  distance: number | null
  pilot: { pilotId: string; name: string } | null
  isMe: boolean
}

export interface Contributor {
  rank: number
  pilotId: string
  name: string
  cargo: number
  pax: number
  flights: number
  lastDelivery: string | null
  isMe: boolean
}

export interface LastMission {
  name: string
  hub: MissionAirport | null
  completedAt: string | null
  jobs: number
  pilots: number
}

/** Amount of a job delivered so far, never below 0 or above the total. */
export function deliveredQty(job: Pick<MissionJob, 'qty' | 'remaining'>) {
  return Math.min(job.qty, Math.max(0, job.qty - job.remaining))
}

export interface MissionProgress {
  done: number
  total: number
  /** Jobs done, 0–100. */
  pct: number
  cargo: { delivered: number; total: number }
  pax: { delivered: number; total: number }
}

/** The whole mission's progress: jobs done, cargo and passengers delivered. */
export function missionProgress(jobs: MissionJob[]): MissionProgress {
  const cargo = { delivered: 0, total: 0 }
  const pax = { delivered: 0, total: 0 }
  for (const j of jobs) {
    const into = j.kind === 'cargo' ? cargo : pax
    into.total += j.qty
    into.delivered += j.completed ? j.qty : deliveredQty(j)
  }
  const done = jobs.filter((j) => j.completed).length
  return {
    done,
    total: jobs.length,
    pct: jobs.length ? Math.round((done / jobs.length) * 100) : 0,
    cargo,
    pax,
  }
}

/** Initials for a pilot's disc: "Jo Bloggs" → "JB". */
export function initials(name: string): string {
  return name
    .split(' ')
    .filter(Boolean)
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
}

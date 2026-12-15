/** Types and helpers for the admin Missions pages. */

export type MissionStatus = 'draft' | 'live' | 'completed'

export const missionStatus: Record<
  MissionStatus,
  { label: string; badge: string }
> = {
  live: { label: 'Live', badge: 'bg-info-soft text-info' },
  draft: { label: 'Draft', badge: 'bg-sunken text-foreground-2' },
  completed: { label: 'Completed', badge: 'bg-good-soft text-good' },
}

export interface MissionJob {
  id: number
  from: string | null
  to: string | null
  kind: 'cargo' | 'passenger'
  cargo: string
  qty: number
  remaining: number
  recurring: boolean
  completed: boolean
}

export interface HubAircraft {
  id: number
  registration: string
  type: string | null
  location: string | null
  isFerry: boolean
  ferryUserId: number | null
}

/** The columns a bulk job file needs, in order. */
export const jobCsvColumns = [
  'departure_icao',
  'arrival_icao',
  'cargo_type',
  'cargo',
  'qty',
  'is_recurring',
]

/** Share of a job delivered so far, 0–100. */
export function delivered(job: Pick<MissionJob, 'qty' | 'remaining'>): number {
  if (job.qty <= 0) return 0
  const done = Math.min(job.qty, Math.max(0, job.qty - job.remaining))
  return Math.round((done / job.qty) * 100)
}

/** "BDV0042" for user 42; pilot IDs are the user id padded to four digits. */
export function pilotId(userId: number | null): string {
  return userId === null ? '' : `BDV${String(userId).padStart(4, '0')}`
}

/** The user id in "BDV0042", "bdv42" or "42"; null if it isn't one. */
export function userIdFromPilotId(text: string): number | null {
  const m = /^\s*(?:bdv)?0*(\d+)\s*$/i.exec(text)
  return m ? Number(m[1]) : null
}

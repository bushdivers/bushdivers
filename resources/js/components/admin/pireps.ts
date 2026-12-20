/** Types for the admin PIREPs list (`App\Services\Admin\ListPirepsForReview`). */

export type PirepView = 'review' | 'all'

export interface AdminPirep {
  id: string
  state: 'review' | 'accepted'
  isManual: boolean
  submittedAt: string | null
  pilot: { id: number; pilotId: string; name: string } | null
  from: string | null
  to: string | null
  aircraft: {
    registration: string
    type: string | null
    name: string | null
    isRental: boolean
  } | null
  flightTime: number | null
  distance: number
  directDistance: number | null
  plannedFuel: number
  fuelUsed: number | null
  /** Null for manual PIREPs, which don't record a landing. */
  landingRate: number | null
  load: { pax: number; payload: number }
  pay: number
  checks: {
    speed: { average: number | null; cruise: number | null; tooFast: boolean }
    shortDistance: boolean
  }
}

/** "P-88412": the start of the PIREP's id, enough to find it again. */
export function pirepNumber(id: string): string {
  return `P-${id.slice(0, 8).toUpperCase()}`
}

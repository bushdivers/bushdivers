/** A flight on the live map, as ShowLiveFlightsController sends it. */
export interface LiveAirport {
  icao: string
  name: string
  lat: number
  lon: number
}

export type Phase =
  'dispatched' | 'boarding' | 'climb' | 'cruise' | 'descent' | 'landed'

export interface LiveFlight {
  id: string
  callsign: string
  pilot: string
  isTour: boolean
  phase: Phase
  departure: LiveAirport
  arrival: LiveAirport
  position: { lat: number; lon: number; heading: number | null }
  altitudeFt: number | null
  groundSpeedKts: number | null
  verticalSpeedFpm: number | null
  flownNm: number
  toGoNm: number
  progress: number
  etaAt: string | null
  departedAt: string | null
  aircraft: { type: string | null; registration: string } | null
  cargo: {
    weightLb: number
    pax: number
    items: {
      id: number
      name: string
      qty: number
      type: 'lb' | 'pax'
      from: string | null
      to: string | null
    }[]
  }
  /** Logged positions as [lon, lat]. */
  trail: [number, number][]
}

/** Map colour group: the legend's On ground / Climb / Cruise / Descent. */
export type PhaseGroup = 'ground' | 'climb' | 'cruise' | 'descent'

interface PhaseMeta {
  label: string
  group: PhaseGroup
  /** Badge colours (soft tint + ink). */
  badge: string
}

export const phases: Record<Phase, PhaseMeta> = {
  dispatched: {
    label: 'Dispatched',
    group: 'ground',
    badge: 'bg-sunken text-foreground-2',
  },
  boarding: {
    label: 'Boarding',
    group: 'ground',
    badge: 'bg-sunken text-foreground-2',
  },
  climb: { label: 'Climb', group: 'climb', badge: 'bg-info-soft text-info' },
  cruise: {
    label: 'Cruise',
    group: 'cruise',
    badge: 'bg-primary-soft text-primary-text',
  },
  descent: {
    label: 'Descent',
    group: 'descent',
    badge: 'bg-warn-soft text-warn',
  },
  landed: { label: 'Landed', group: 'ground', badge: 'bg-good-soft text-good' },
}

/** Colour token per group, for markers, lines and the legend. */
export const groupToken: Record<PhaseGroup, string> = {
  ground: '--text-3',
  climb: '--info',
  cruise: '--accent',
  descent: '--warn',
}

export const groupLabel: Record<PhaseGroup, string> = {
  ground: 'On ground',
  climb: 'Climb',
  cruise: 'Cruise',
  descent: 'Descent',
}

/** The steps shown in the detail panel (no taxi: the tracker doesn't report it). */
export const phaseSteps: Phase[] = [
  'boarding',
  'climb',
  'cruise',
  'descent',
  'landed',
]

export const isAirborne = (phase: Phase) =>
  phase === 'climb' || phase === 'cruise' || phase === 'descent'

/**
 * Dispatch data as `ShowDispatchController` sends it, and the calculations
 * the page makes from it: load, takeoff weight, the fuel plan and what still
 * stops the flight being filed. The server checks everything again when the
 * dispatch is filed; these are for showing the pilot where they stand.
 */
import type { AirportInfo } from '@/components/airport/airport'
import {
  type AircraftKind,
  PERSON_WEIGHT_LB,
  aircraftKind,
  isPassenger,
  loadLb,
} from '@/components/contracts/contract'
import { lb } from '@/lib/format'

/** Matches `App\Models\Enums\FuelType`. */
export const AVGAS = 1
export const JET = 2
export type FuelType = typeof AVGAS | typeof JET

/** Matches `App\Models\Enums\WeightConsts` (lb per US gallon). */
export const FUEL_LB_PER_GAL: Record<FuelType, number> = {
  [AVGAS]: 5.99,
  [JET]: 6.79,
}

export const fuelName = (type: FuelType) => (type === AVGAS ? '100LL' : 'Jet A')

/** Fuel planning allowances, in minutes at cruise burn. */
export const TAXI_MIN = 5
export const RESERVE_MIN = 45
/** Extra fuel "Set minimum" adds on top of the minimum. */
export const EXTRA_MIN = 15

/** Aircraft at or below this condition can only fly empty (to maintenance). */
export const MAINTENANCE_CONDITION = 25

export interface Variant {
  id: number
  name: string
  is_default: boolean
  pax_capacity: number
  cargo_capacity: number
  fuel_capacity: number
  mtow: number
  /** Used as the empty weight. */
  zfw: number
  /** Nautical miles. */
  range?: number
  sim_type: string[] | null
}

/** A fleet or owned aircraft, or a rental (with `rental_airport_id`). */
export interface DispatchAircraft {
  id: number
  registration: string
  fuel_onboard: number | string
  fleet_variant_id: number | null
  owner_id?: number
  rental_airport_id?: number
  is_ferry?: boolean
  maintenance_status?: boolean
  total_condition?: number
  fleet: {
    id: number
    type: string
    manufacturer: string
    name: string
    fuel_type: FuelType
    /** Gallons per hour; may be missing. */
    fuel_consumption: number | string | null
    /** Knots. */
    cruise_speed: number | null
    variants: Variant[]
  }
}

/** A contract waiting at the pilot's airport. */
export interface DispatchContract {
  id: number
  arr_airport_id: number
  distance: number | string
  heading: number
  payload: number | string | null
  pax: number | null
  contract_value: number | string
  expires_at: string
  cargo_type: 1 | 2
  cargo: string
  cargo_qty: number | string
  min_cargo_split: number | null
  user_id: number | null
  is_shared: boolean
  is_custom?: boolean
  is_fuel?: boolean
  arr_airport: AirportInfo
  community_job_contract?: {
    community_job?: { id: number; allow_private?: boolean } | null
  } | null
}

export interface Tour {
  id: number
  title: string
  aircraft: { fleet: { id: number } }[]
}

export interface Suggestion {
  type: 'previous' | 'hub' | 'tour' | 'fuel' | 'cargo'
  identifier: string
  name: string
  tour_id?: number
}

export const sourceOf = (ac: DispatchAircraft, userId: number): AircraftKind =>
  aircraftKind(ac, userId)

/** How each aircraft source is labelled (DESIGN.md status colours). */
export const sourceBadge: Record<
  AircraftKind,
  { label: string; class: string }
> = {
  fleet: { label: 'Fleet', class: 'bg-info-soft text-info' },
  owned: { label: 'Owned', class: 'bg-primary-soft text-primary-text' },
  rental: { label: 'Rental', class: 'bg-warn-soft text-warn' },
}

/** The variant to start with: the aircraft's own, else the default. */
export function defaultVariant(ac: DispatchAircraft): Variant | null {
  const variants = ac.fleet.variants
  return (
    variants.find((v) => v.id === ac.fleet_variant_id) ??
    variants.find((v) => v.is_default) ??
    variants[0] ??
    null
  )
}

export function needsMaintenance(ac: DispatchAircraft): boolean {
  return (
    Boolean(ac.maintenance_status) ||
    (ac.total_condition !== undefined &&
      ac.total_condition <= MAINTENANCE_CONDITION)
  )
}

// --- Load and weight ---------------------------------------------------------

export interface Load {
  /** Everything on board in lb, passengers at the standard weight. */
  weight: number
  pax: number
}

export function loadOf(contracts: DispatchContract[]): Load {
  return contracts.reduce(
    (sum, c) => ({
      weight: sum.weight + loadLb(c),
      pax: sum.pax + (isPassenger(c) ? Number(c.cargo_qty) : 0),
    }),
    { weight: 0, pax: 0 }
  )
}

export const fuelWeight = (type: FuelType, gallons: number) =>
  gallons * FUEL_LB_PER_GAL[type]

export interface Takeoff {
  empty: number
  pilot: number
  cargo: number
  fuel: number
  total: number
  max: number
}

export function takeoffWeight(
  variant: Variant,
  load: Load,
  fuelType: FuelType,
  fuelGal: number
): Takeoff {
  const parts = {
    empty: variant.zfw,
    pilot: PERSON_WEIGHT_LB,
    cargo: load.weight,
    fuel: fuelWeight(fuelType, fuelGal),
  }
  return {
    ...parts,
    total: parts.empty + parts.pilot + parts.cargo + parts.fuel,
    max: variant.mtow,
  }
}

/** Why the load doesn't fit, in words; empty when it does. */
export function weightProblems(
  variant: Variant,
  takeoff: Takeoff,
  pax: number
): string[] {
  const problems: string[] = []
  if (pax > variant.pax_capacity) {
    problems.push(`${pax - variant.pax_capacity} more passengers than seats`)
  }
  if (takeoff.cargo > variant.cargo_capacity) {
    problems.push(
      `Payload over by ${lb(takeoff.cargo - variant.cargo_capacity)}`
    )
  }
  if (takeoff.total > takeoff.max) {
    problems.push(`Takeoff weight over by ${lb(takeoff.total - takeoff.max)}`)
  }
  return problems
}

export type Fit = 'fits' | 'noRoom' | 'tooHeavy'

/**
 * Whether a contract can go on board: on its own (`tooHeavy` if not; it
 * needs splitting), and with what's already chosen (`noRoom`).
 */
export function fitOf(
  c: DispatchContract,
  variant: Variant,
  chosen: Load,
  alreadyChosen: boolean
): Fit {
  const own = loadOf([c])
  if (own.weight > variant.cargo_capacity || own.pax > variant.pax_capacity) {
    return 'tooHeavy'
  }
  if (alreadyChosen) return 'fits'
  return chosen.weight + own.weight > variant.cargo_capacity ||
    chosen.pax + own.pax > variant.pax_capacity
    ? 'noRoom'
    : 'fits'
}

/**
 * Where the split form starts: as much as the aircraft can take in one go
 * (seats for passengers, payload for cargo), else half. Always in whole
 * steps of the contract's minimum split, leaving at least one step on each
 * side.
 */
export function splitStart(
  c: DispatchContract,
  variant: Variant | null
): number {
  const step = Math.max(1, c.min_cargo_split ?? 1)
  const total = Number(c.cargo_qty)
  const clamp = (n: number) => Math.min(Math.max(n, step), total - step)
  const half = clamp(Math.round(total / 2 / step) * step)
  if (!variant) return half
  const capacity = isPassenger(c)
    ? variant.pax_capacity
    : variant.cargo_capacity
  const fits = Math.floor(capacity / step) * step
  return fits > 0 && fits < total ? clamp(fits) : half
}

// --- Fuel --------------------------------------------------------------------

export interface FuelPlan {
  eteMinutes: number
  taxi: number
  trip: number
  reserve: number
  /** Taxi + trip + reserve. */
  minimum: number
  /** Gallons per minute at cruise. */
  perMinute: number
}

/** The fuel a leg needs, or null when the aircraft's burn or speed is unknown. */
export function fuelPlan(
  fleet: DispatchAircraft['fleet'],
  distanceNm: number
): FuelPlan | null {
  const gph = Number(fleet.fuel_consumption)
  const kt = Number(fleet.cruise_speed)
  if (!(gph > 0) || !(kt > 0)) return null
  const perMinute = gph / 60
  const eteMinutes = (distanceNm / kt) * 60
  const taxi = Math.ceil(TAXI_MIN * perMinute)
  const trip = Math.ceil(eteMinutes * perMinute)
  const reserve = Math.ceil(RESERVE_MIN * perMinute)
  return {
    eteMinutes: Math.round(eteMinutes),
    taxi,
    trip,
    reserve,
    minimum: taxi + trip + reserve,
    perMinute,
  }
}

/** The minimum plus some extra, within what can be loaded. */
export function suggestedFuel(plan: FuelPlan, maxLoad: number): number {
  return Math.min(Math.ceil(plan.minimum + EXTRA_MIN * plan.perMinute), maxLoad)
}

type FuelAirport = Pick<
  AirportInfo,
  'is_hub' | 'avgas_qty' | 'jetfuel_qty' | 'avgas_price' | 'jetfuel_price'
>

/** Gallons for sale here; null for unlimited (hubs, or no stock kept). */
export function fuelForSale(
  airport: FuelAirport,
  type: FuelType
): number | null {
  if (airport.is_hub) return null
  const qty = type === AVGAS ? airport.avgas_qty : airport.jetfuel_qty
  return qty === null ? null : Math.max(0, qty)
}

/** The most that can be in the tanks: capacity, or less if fuel is short. */
export function maxFuelLoad(
  airport: FuelAirport,
  type: FuelType,
  onboard: number,
  capacity: number
): number {
  const forSale = fuelForSale(airport, type)
  return forSale === null
    ? capacity
    : Math.min(capacity, Math.max(onboard, onboard + forSale))
}

/** What filling to `load` costs here (negative when draining). */
export function fuelCost(
  airport: FuelAirport,
  type: FuelType,
  onboard: number,
  load: number
): number {
  const price = Number(
    (type === AVGAS ? airport.avgas_price : airport.jetfuel_price) ?? 0
  )
  return (load - onboard) * price
}

// --- Filing ------------------------------------------------------------------

export interface DispatchState {
  aircraft: DispatchAircraft | null
  source: AircraftKind | null
  variant: Variant | null
  destination: string
  departure: string
  cargo: DispatchContract[]
  flyEmpty: boolean
  fuel: number
  maxFuel: number
  takeoff: Takeoff | null
  pax: number
  tour: Tour | null
}

export type Step = 'aircraft' | 'destination' | 'cargo' | 'fuel' | 'weight'

export interface Check {
  step: Step
  label: string
  /** Shown after the label in mono: the aircraft's registration. */
  detail?: string
  done: boolean
  /** Why it isn't done, when there is something to fix. */
  problem?: string
}

/** The five things a dispatch needs, in order, and what's wrong with each. */
export function checklist(s: DispatchState): Check[] {
  const aircraftProblem = (() => {
    if (!s.aircraft) return undefined
    if (!s.variant) return 'This aircraft has no variant to fly'
    if (s.tour) {
      const onTour = s.tour.aircraft.some(
        (a) => a.fleet.id === s.aircraft!.fleet.id
      )
      if (!onTour || s.source === 'fleet') {
        return `Not an aircraft for ${s.tour.title}`
      }
    }
    const community = s.cargo.some(
      (c) =>
        c.community_job_contract?.community_job &&
        !c.community_job_contract.community_job.allow_private
    )
    if (!s.flyEmpty && community && s.source !== 'fleet') {
      return 'Community contracts need a fleet aircraft'
    }
    return undefined
  })()

  const destinationProblem =
    s.destination && s.destination === s.departure
      ? 'Pick somewhere other than here'
      : undefined

  const fuelProblem = (() => {
    if (!s.aircraft || !s.variant) return undefined
    if (s.fuel <= 0) return 'Load some fuel'
    if (s.fuel > s.variant.fuel_capacity) return 'More than the tanks hold'
    if (s.fuel > s.maxFuel) return 'Not that much fuel for sale here'
    return undefined
  })()

  const weightProblem =
    s.variant && s.takeoff
      ? weightProblems(s.variant, s.takeoff, s.pax)[0]
      : undefined

  const checks: Check[] = [
    {
      step: 'aircraft',
      label: 'Aircraft',
      detail: s.aircraft?.registration,
      done: Boolean(s.aircraft) && !aircraftProblem,
      problem: aircraftProblem,
    },
    {
      step: 'destination',
      label: 'Destination',
      done: Boolean(s.destination) && !destinationProblem,
      problem: destinationProblem,
    },
    {
      step: 'cargo',
      label: 'Cargo',
      done: s.flyEmpty || s.cargo.length > 0,
    },
    {
      step: 'fuel',
      label: 'Fuel',
      done: Boolean(s.aircraft) && !fuelProblem,
      problem: fuelProblem,
    },
    {
      step: 'weight',
      label: 'Weight',
      done: Boolean(s.takeoff) && !weightProblem,
      problem: weightProblem,
    },
  ]
  return checks
}

/** Pay for the contracts delivered on this flight (to its destination). */
export function estimatedPay(
  cargo: Pick<DispatchContract, 'arr_airport' | 'contract_value'>[],
  destination: string
): number {
  return cargo
    .filter((c) => c.arr_airport.identifier === destination)
    .reduce((sum, c) => sum + Number(c.contract_value), 0)
}

/** Each chosen contract's destination once, nearest first, as suggestions. */
export function cargoSuggestions(cargo: DispatchContract[]): Suggestion[] {
  const seen = new Set<string>()
  return [...cargo]
    .sort((a, b) => Number(a.distance) - Number(b.distance))
    .filter((c) => {
      if (seen.has(c.arr_airport.identifier)) return false
      seen.add(c.arr_airport.identifier)
      return true
    })
    .map((c) => ({
      type: 'cargo',
      identifier: c.arr_airport.identifier,
      name: c.arr_airport.name,
    }))
}

export interface SuggestionMatches {
  /** What was typed, offered first when it isn't a suggestion itself. */
  typed: string | null
  matches: Suggestion[]
}

/**
 * The destination suggestions that match what's typed (by ICAO prefix or
 * name), each airport once, in the order given.
 */
export function matchSuggestions(
  suggestions: Suggestion[],
  typed: string
): SuggestionMatches {
  const q = typed.trim().toUpperCase()
  const seen = new Set<string>()
  const matches = suggestions.filter((s) => {
    if (seen.has(s.identifier)) return false
    seen.add(s.identifier)
    return !q || s.identifier.startsWith(q) || s.name.toUpperCase().includes(q)
  })
  return {
    typed: q.length >= 3 && !seen.has(q) ? q : null,
    matches,
  }
}

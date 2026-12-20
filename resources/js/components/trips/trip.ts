/**
 * Trip data as the trip controllers send it, and what the pages work out
 * from it for each leg: the load, the fuel it needs and the takeoff weight,
 * using the same helpers Dispatch uses. The server decides which contracts
 * ride which leg; Dispatch checks everything again when a leg is filed.
 */
import type { AirportInfo } from '@/components/airport/airport'
import {
  type Contract,
  PERSON_WEIGHT_LB,
} from '@/components/contracts/contract'
import {
  type DispatchAircraft,
  type DispatchContract,
  type FuelPlan,
  type FuelType,
  type Load,
  type Takeoff,
  type Variant,
  fuelCost,
  fuelForSale,
  fuelPlan,
  fuelWeight,
  loadOf,
  takeoffWeight,
  weightProblems,
} from '@/components/dispatch/dispatch'

/** Matches `App\Models\Enums\TripStatus`. */
export type TripStatus = 'draft' | 'planned' | 'active' | 'completed'

export type TripContract = DispatchContract &
  Pick<
    Contract,
    'dep_airport_id' | 'current_airport_id' | 'dep_airport' | 'current_airport'
  > & { is_completed: boolean }

export interface TripStop {
  id: number
  position: number
  airport: AirportInfo
}

/** One hop between two stops; contracts by id. */
export interface TripLeg {
  index: number
  /** Stop ids. */
  from: number
  to: number
  /** Nautical miles. */
  distance: number
  /** Loaded at the start of the leg. */
  board: number[]
  /** Unloaded (and paid) at the end of the leg. */
  leave: number[]
  /** Everything on board for the hop, including cargo riding through. */
  on_board: number[]
}

export interface Trip {
  id: number
  name: string
  status: TripStatus
  aircraft: DispatchAircraft | null
  is_rental: boolean
  fleet_variant_id: number | null
  stops: TripStop[]
  contracts: TripContract[]
  legs: TripLeg[]
  /** Index of the stop the trip has got to; legs before it are flown. */
  reached: number
  /** Contracts in the trip whose stops aren't on the route in order. */
  off_route: number[]
}

/** A contract the search found, and where it would go on the trip. */
export interface Candidate {
  contract: TripContract
  /** Current legs it would ride. */
  legs: number[]
  /** It also rides past the current last stop. */
  extends: boolean
  /** Nautical miles it adds to the trip. */
  detour: number
  /** Airports it adds as stops. */
  new_stops: string[]
}

export type SearchScope = 'leg' | 'trip' | 'anywhere'

export interface TripSearch {
  scope: SearchScope
  leg: number
  radius: number
  icao: string
  /** False when the searched ICAO isn't an airport. */
  airport_found: boolean
  /** The searched airport is low on contracts: ask for more. */
  needs_contracts: boolean
}

export function planningVariant(
  trip: Pick<Trip, 'aircraft' | 'fleet_variant_id'>
): Variant | null {
  return (
    trip.aircraft?.fleet.variants.find((v) => v.id === trip.fleet_variant_id) ??
    null
  )
}

export interface LegPlan {
  leg: TripLeg
  from: AirportInfo
  to: AirportInfo
  load: Load
  /** Null when the aircraft's burn or speed is unknown. */
  fuel: FuelPlan | null
  /** Gallons to buy at the departure stop to have the minimum on board. */
  fuelToBuy: number
  fuelCost: number
  /** The departure stop sells less than `fuelToBuy`. */
  fuelShort: boolean
  /** The minimum fuel is more than the tanks hold. */
  outOfRange: boolean
  takeoff: Takeoff | null
  /** Weight that could still go on board, in lb (never below 0). */
  freeWeight: number
  freeSeats: number
  /** Why the load doesn't fit, in words; empty when it does. */
  problems: string[]
  /** Pay for the contracts unloaded at the end of the leg. */
  pay: number
  flown: boolean
}

/**
 * Each leg planned with the minimum fuel (taxi, trip and reserve). The
 * first leg still to fly starts with what's in the tanks now; later legs
 * start with the previous leg's reserve and taxi left over.
 */
export function legPlans(trip: Trip): LegPlan[] {
  const variant = planningVariant(trip)
  const ac = trip.aircraft
  const byId = new Map(trip.contracts.map((c) => [c.id, c]))
  const stopById = new Map(trip.stops.map((s) => [s.id, s.airport]))
  const pick = (ids: number[]) =>
    ids.map((id) => byId.get(id)).filter((c): c is TripContract => !!c)

  let leftOver = 0
  return trip.legs.map((leg) => {
    if (leg.index === trip.reached) leftOver = Number(ac?.fuel_onboard ?? 0)
    const from = stopById.get(leg.from)!
    const to = stopById.get(leg.to)!
    const load = loadOf(pick(leg.on_board))
    const flown = leg.index < trip.reached
    const fuel = ac ? fuelPlan(ac.fleet, leg.distance) : null
    const fuelType: FuelType | null = ac?.fleet.fuel_type ?? null
    const gallons = fuel?.minimum ?? 0
    const fuelToBuy = Math.max(0, gallons - leftOver)
    const forSale = fuelType ? fuelForSale(from, fuelType) : null
    const takeoff =
      variant && fuelType
        ? takeoffWeight(variant, load, fuelType, gallons)
        : null
    const freeWeight =
      variant && takeoff
        ? Math.max(
            0,
            Math.floor(
              Math.min(
                variant.cargo_capacity - load.weight,
                takeoff.max - takeoff.total
              )
            )
          )
        : 0
    if (fuel) leftOver = fuel.reserve + fuel.taxi

    return {
      leg,
      from,
      to,
      load,
      fuel,
      fuelToBuy,
      fuelCost: fuelType ? fuelCost(from, fuelType, 0, fuelToBuy) : 0,
      fuelShort: forSale !== null && forSale < fuelToBuy,
      outOfRange: !!(fuel && variant && fuel.minimum > variant.fuel_capacity),
      takeoff,
      freeWeight,
      freeSeats: variant ? Math.max(0, variant.pax_capacity - load.pax) : 0,
      problems:
        variant && takeoff ? weightProblems(variant, takeoff, load.pax) : [],
      pay: pick(leg.leave).reduce(
        (sum, c) => sum + Number(c.contract_value),
        0
      ),
      flown,
    }
  })
}

export type CandidateFit = 'fits' | 'noRoom' | 'tooHeavy'

/**
 * Whether a found contract can go on board: on its own (`tooHeavy` if not),
 * and on every leg it would ride, with what's planned already (`noRoom`).
 */
export function candidateFit(
  c: Candidate,
  plans: LegPlan[],
  variant: Variant
): CandidateFit {
  const own = loadOf([c.contract])
  const alone =
    variant.zfw + PERSON_WEIGHT_LB + own.weight <= variant.mtow &&
    own.weight <= variant.cargo_capacity &&
    own.pax <= variant.pax_capacity
  if (!alone) return 'tooHeavy'
  const roomy = c.legs.every((i) => {
    const p = plans[i]
    return !p || (own.weight <= p.freeWeight && own.pax <= p.freeSeats)
  })
  return roomy ? 'fits' : 'noRoom'
}

/** Share of the payload capacity used, 0–1, for load bars. */
export function loadShare(plan: LegPlan, variant: Variant | null): number {
  if (!variant || variant.cargo_capacity <= 0) return 0
  return Math.min(1, plan.load.weight / variant.cargo_capacity)
}

export interface TripTotals {
  distance: number
  minutes: number
  fuel: number
  fuelCost: number
  pay: number
  /** Average share of payload used over the legs, 0–1. */
  averageLoad: number
}

export function tripTotals(
  plans: LegPlan[],
  variant: Variant | null
): TripTotals {
  const sum = (f: (p: LegPlan) => number) =>
    plans.reduce((total, p) => total + f(p), 0)
  return {
    distance: sum((p) => p.leg.distance),
    minutes: sum((p) => p.fuel?.eteMinutes ?? 0),
    fuel: sum((p) => p.fuel?.minimum ?? 0),
    fuelCost: sum((p) => p.fuelCost),
    pay: sum((p) => p.pay),
    averageLoad: plans.length
      ? sum((p) => loadShare(p, variant)) / plans.length
      : 0,
  }
}

/** The fuel a leg takes, in lb, for the weight legend. */
export const legFuelWeight = (plan: LegPlan, type: FuelType) =>
  fuelWeight(type, plan.fuel?.minimum ?? 0)

/** A stop placed on the Home card's chart (800 × 360 viewBox, right side). */
export interface ChartPoint {
  code: string
  x: number
  y: number
  label?: 'above' | 'below' | 'left' | 'right'
}

/**
 * Lays the stops out on the chart, keeping their shape: north up, east
 * right, longitude narrowed by latitude, fitted into the right-hand part of
 * the chart (the left is under the card's text).
 */
export function chartStops(stops: TripStop[]): ChartPoint[] {
  const box = { left: 360, right: 760, top: 60, bottom: 310 }
  if (!stops.length) return []
  const lat0 =
    stops.reduce((sum, s) => sum + Number(s.airport.lat), 0) / stops.length
  const k = Math.cos((lat0 * Math.PI) / 180)
  const pts = stops.map((s) => ({
    code: s.airport.identifier,
    e: Number(s.airport.lon) * k,
    n: Number(s.airport.lat),
  }))
  const minE = Math.min(...pts.map((p) => p.e))
  const maxE = Math.max(...pts.map((p) => p.e))
  const minN = Math.min(...pts.map((p) => p.n))
  const maxN = Math.max(...pts.map((p) => p.n))
  const width = box.right - box.left
  const height = box.bottom - box.top
  const scale = Math.min(
    width / Math.max(maxE - minE, 1e-6),
    height / Math.max(maxN - minN, 1e-6)
  )
  // Centre the route in the box
  const offX = box.left + (width - (maxE - minE) * scale) / 2
  const offY = box.top + (height - (maxN - minN) * scale) / 2
  return pts.map((p) => ({
    code: p.code,
    x: Math.round(offX + (p.e - minE) * scale),
    y: Math.round(offY + (maxN - p.n) * scale),
    label: p.e === minE && pts.length > 1 ? 'left' : 'right',
  }))
}

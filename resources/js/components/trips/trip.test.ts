import type { AirportInfo } from '@/components/airport/airport'
import {
  type DispatchAircraft,
  JET,
  type Variant,
} from '@/components/dispatch/dispatch'
import { describe, expect, it } from 'vitest'

import {
  type Candidate,
  type Trip,
  type TripContract,
  type TripStop,
  candidateFit,
  chartStops,
  legPlans,
  planningVariant,
  tripTotals,
} from './trip'

const variant: Variant = {
  id: 7,
  name: 'Base',
  is_default: true,
  pax_capacity: 9,
  cargo_capacity: 2400,
  fuel_capacity: 330,
  mtow: 8000,
  zfw: 4620,
  sim_type: null,
}

// 60 gph at 180 kt: a 180 nm leg is an hour, 60 gal, and 110 gal with taxi and reserve
const aircraft: DispatchAircraft = {
  id: 1,
  registration: 'N208BK',
  fuel_onboard: 64,
  fleet_variant_id: 7,
  owner_id: 0,
  fleet: {
    id: 3,
    type: 'C208',
    manufacturer: 'Cessna',
    name: '208B Caravan',
    fuel_type: JET,
    fuel_consumption: '60',
    cruise_speed: 180,
    variants: [variant],
  },
}

const airport = (id: number, extra: Partial<AirportInfo> = {}) =>
  ({
    id,
    identifier: `T${'ABCD'[id - 1]}`,
    is_hub: false,
    jetfuel_qty: null,
    jetfuel_price: '2.00',
    avgas_qty: null,
    avgas_price: '3.00',
    ...extra,
  }) as AirportInfo

function contract(
  id: number,
  weight: number,
  extra: Partial<TripContract> = {}
): TripContract {
  return {
    id,
    payload: weight,
    cargo_qty: weight,
    cargo_type: 1,
    pax: null,
    contract_value: '1000.00',
    ...extra,
  } as TripContract
}

/**
 * A→B, A→C; at B on to C and D; at C on to D. Contracts 1–5 are AB, AC,
 * BC, BD, CD.
 */
function trip(extra: Partial<Trip> = {}): Trip {
  return {
    id: 1,
    name: 'Loop',
    status: 'draft',
    aircraft,
    is_rental: false,
    fleet_variant_id: 7,
    stops: [1, 2, 3, 4].map((i) => ({
      id: i,
      position: i - 1,
      airport: airport(i),
    })),
    contracts: [
      contract(1, 500),
      contract(2, 300),
      contract(3, 400),
      contract(4, 200),
      contract(5, 100),
    ],
    legs: [
      {
        index: 0,
        from: 1,
        to: 2,
        distance: 180,
        board: [1, 2],
        leave: [1],
        on_board: [1, 2],
      },
      {
        index: 1,
        from: 2,
        to: 3,
        distance: 180,
        board: [3, 4],
        leave: [2, 3],
        on_board: [2, 3, 4],
      },
      {
        index: 2,
        from: 3,
        to: 4,
        distance: 180,
        board: [5],
        leave: [4, 5],
        on_board: [4, 5],
      },
    ],
    reached: 0,
    off_route: [],
    ...extra,
  }
}

describe('legPlans', () => {
  it('loads each leg with everything on board for that hop', () => {
    const plans = legPlans(trip())
    expect(plans.map((p) => p.load.weight)).toEqual([800, 900, 300])
    expect(plans.map((p) => p.pay)).toEqual([1000, 2000, 2000])
  })

  it('plans the minimum fuel, starting from what is in the tanks', () => {
    const plans = legPlans(trip())
    expect(plans[0].fuel?.minimum).toBe(110)
    expect(plans[0].fuelToBuy).toBe(46)
    // Later legs land with the reserve and taxi fuel left over
    expect(plans[1].fuelToBuy).toBe(60)
    expect(plans[0].fuelCost).toBe(92)
  })

  it('starts the first leg still to fly from what is in the tanks', () => {
    const plans = legPlans(trip({ reached: 1 }))
    expect(plans[1].fuelToBuy).toBe(46)
    expect(plans[2].fuelToBuy).toBe(60)
  })

  it('works out the weight still free on each leg', () => {
    const [first] = legPlans(trip())
    expect(first.takeoff?.total).toBe(4620 + 170 + 800 + first.takeoff!.fuel)
    // 1,600 lb of payload left; MTOW leaves more (8000 - 6336.9)
    expect(first.freeWeight).toBe(1600)
    expect(first.problems).toEqual([])
  })

  it('is limited by takeoff weight when that binds first', () => {
    const t = trip()
    t.aircraft = {
      ...aircraft,
      fleet: { ...aircraft.fleet, variants: [{ ...variant, mtow: 7000 }] },
    }
    const [first] = legPlans(t)
    expect(first.freeWeight).toBe(Math.floor(7000 - first.takeoff!.total))
  })

  it('says why an overloaded leg does not fit', () => {
    const t = trip()
    t.contracts[1] = contract(2, 2000)
    const plans = legPlans(t)
    expect(plans[1].freeWeight).toBe(0)
    expect(plans[1].problems[0]).toMatch(/Payload over/)
  })

  it('flags a stop that sells less fuel than the leg needs', () => {
    const t = trip()
    t.stops[1].airport = airport(2, { jetfuel_qty: 20 })
    const plans = legPlans(t)
    expect(plans[1].fuelShort).toBe(true)
    expect(plans[0].fuelShort).toBe(false)
  })

  it('flags a leg longer than the tanks can fly', () => {
    const t = trip()
    t.legs[2] = { ...t.legs[2], distance: 900 }
    expect(legPlans(t)[2].outOfRange).toBe(true)
  })

  it('marks legs before the stop reached as flown', () => {
    expect(legPlans(trip({ reached: 1 })).map((p) => p.flown)).toEqual([
      true,
      false,
      false,
    ])
  })

  it('plans without fuel or weights when there is no aircraft', () => {
    const [first] = legPlans(trip({ aircraft: null }))
    expect(first.fuel).toBeNull()
    expect(first.takeoff).toBeNull()
    expect(first.load.weight).toBe(800)
  })
})

describe('candidateFit', () => {
  const found = (weight: number, legs: number[]): Candidate => ({
    contract: contract(9, weight),
    legs,
    extends: false,
    detour: 0,
    new_stops: [],
  })

  it('fits when there is room on every leg it rides', () => {
    const plans = legPlans(trip())
    expect(candidateFit(found(1000, [1, 2]), plans, variant)).toBe('fits')
  })

  it('has no room when one of its legs is too full', () => {
    const plans = legPlans(trip())
    const room = plans[1].freeWeight
    expect(candidateFit(found(room + 1, [1, 2]), plans, variant)).toBe('noRoom')
    expect(candidateFit(found(room + 1, [2]), plans, variant)).toBe('fits')
  })

  it('is too heavy when it can never go on board', () => {
    expect(candidateFit(found(2500, [0]), legPlans(trip()), variant)).toBe(
      'tooHeavy'
    )
  })
})

describe('planningVariant and tripTotals', () => {
  it('finds the variant planned with', () => {
    expect(planningVariant(trip())?.id).toBe(7)
    expect(planningVariant(trip({ fleet_variant_id: 99 }))).toBeNull()
  })

  it('adds up the legs', () => {
    const totals = tripTotals(legPlans(trip()), variant)
    expect(totals.distance).toBe(540)
    expect(totals.minutes).toBe(180)
    expect(totals.fuel).toBe(330)
    expect(totals.pay).toBe(5000)
    expect(totals.averageLoad).toBeCloseTo((800 + 900 + 300) / 3 / 2400)
  })
})

describe('chartStops', () => {
  it('keeps north up and east right, inside the chart', () => {
    const stops = [
      { id: 1, position: 0, airport: { identifier: 'TA', lat: 62, lon: -150 } },
      { id: 2, position: 1, airport: { identifier: 'TB', lat: 63, lon: -155 } },
      { id: 3, position: 2, airport: { identifier: 'TC', lat: 61, lon: -152 } },
    ] as TripStop[]
    const [a, b, c] = chartStops(stops)
    expect(b.x).toBeLessThan(c.x)
    expect(c.x).toBeLessThan(a.x)
    expect(b.y).toBeLessThan(a.y)
    expect(a.y).toBeLessThan(c.y)
    for (const p of [a, b, c]) {
      expect(p.x).toBeGreaterThanOrEqual(360)
      expect(p.x).toBeLessThanOrEqual(760)
      expect(p.y).toBeGreaterThanOrEqual(60)
      expect(p.y).toBeLessThanOrEqual(310)
    }
    expect(b.label).toBe('left')
  })
})

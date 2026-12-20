import { describe, expect, it } from 'vitest'

import {
  AVGAS,
  type DispatchAircraft,
  type DispatchContract,
  type DispatchState,
  JET,
  type Variant,
  cargoSuggestions,
  checklist,
  defaultVariant,
  estimatedPay,
  fitOf,
  fuelCost,
  fuelForSale,
  fuelPlan,
  loadOf,
  matchSuggestions,
  maxFuelLoad,
  needsMaintenance,
  splitStart,
  suggestedFuel,
  takeoffWeight,
  weightProblems,
} from './dispatch'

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

function aircraft(overrides: Partial<DispatchAircraft> = {}): DispatchAircraft {
  return {
    id: 1,
    registration: 'P2-DRN',
    fuel_onboard: 64,
    fleet_variant_id: null,
    owner_id: 0,
    total_condition: 92,
    maintenance_status: false,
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
    ...overrides,
  }
}

function contract(overrides: Partial<DispatchContract> = {}): DispatchContract {
  return {
    id: 1,
    arr_airport_id: 2,
    distance: 29,
    heading: 51,
    payload: 300,
    pax: null,
    contract_value: '980.00',
    expires_at: '2026-12-20T00:00:00Z',
    cargo_type: 1,
    cargo: 'Mail and parcels',
    cargo_qty: 300,
    min_cargo_split: null,
    user_id: null,
    is_shared: false,
    arr_airport: { identifier: 'AYHG', name: 'Airstrip' } as never,
    ...overrides,
  }
}

const pax = (qty: number, extra: Partial<DispatchContract> = {}) =>
  contract({
    cargo_type: 2,
    cargo: 'school children',
    cargo_qty: qty,
    payload: null,
    pax: qty,
    ...extra,
  })

describe('defaultVariant', () => {
  it("prefers the aircraft's own variant, then the default", () => {
    const other = { ...variant, id: 8, is_default: false }
    const ac = aircraft()
    ac.fleet.variants = [other, variant]
    expect(defaultVariant(ac)?.id).toBe(7)
    expect(defaultVariant({ ...ac, fleet_variant_id: 8 })?.id).toBe(8)
  })
})

describe('needsMaintenance', () => {
  it('flags maintenance or low condition', () => {
    expect(needsMaintenance(aircraft())).toBe(false)
    expect(needsMaintenance(aircraft({ total_condition: 25 }))).toBe(true)
    expect(needsMaintenance(aircraft({ maintenance_status: true }))).toBe(true)
  })

  it("doesn't flag rentals, which have no condition", () => {
    expect(needsMaintenance(aircraft({ total_condition: undefined }))).toBe(
      false
    )
  })
})

describe('load and weight', () => {
  it('counts passengers at 170 lb', () => {
    expect(loadOf([contract(), pax(3)])).toEqual({ weight: 810, pax: 3 })
  })

  it('adds empty, pilot, cargo and fuel', () => {
    const t = takeoffWeight(variant, { weight: 810, pax: 3 }, AVGAS, 100)
    expect(t).toMatchObject({ empty: 4620, pilot: 170, cargo: 810, max: 8000 })
    expect(t.fuel).toBeCloseTo(599)
    expect(t.total).toBeCloseTo(6199)
  })

  it('says what is over', () => {
    const t = takeoffWeight(variant, { weight: 2600, pax: 10 }, JET, 330)
    expect(weightProblems(variant, t, 10)).toEqual([
      '1 more passengers than seats',
      'Payload over by 200 lb',
      'Takeoff weight over by 1,631 lb',
    ])
  })
})

describe('fitOf', () => {
  it('fits, has no room, or is too heavy on its own', () => {
    const chosen = { weight: 2200, pax: 0 }
    expect(fitOf(contract(), variant, { weight: 0, pax: 0 }, false)).toBe(
      'fits'
    )
    expect(fitOf(contract(), variant, chosen, false)).toBe('noRoom')
    expect(fitOf(contract(), variant, chosen, true)).toBe('fits')
    expect(
      fitOf(
        contract({ payload: 16413, cargo_qty: 16413 }),
        variant,
        chosen,
        false
      )
    ).toBe('tooHeavy')
    expect(fitOf(pax(12), variant, { weight: 0, pax: 0 }, false)).toBe(
      'tooHeavy'
    )
  })
})

describe('splitStart', () => {
  it('starts at what fits the aircraft', () => {
    expect(splitStart(pax(12), variant)).toBe(9)
    expect(
      splitStart(contract({ payload: 16413, cargo_qty: 16413 }), variant)
    ).toBe(2400)
  })

  it('keeps to whole steps of the minimum split', () => {
    const c = contract({ payload: 5000, cargo_qty: 5000, min_cargo_split: 500 })
    expect(splitStart(c, variant)).toBe(2000)
  })

  it('starts at half without an aircraft, or when it all fits', () => {
    expect(splitStart(pax(12), null)).toBe(6)
    expect(splitStart(pax(4), variant)).toBe(2)
  })
})

describe('fuel', () => {
  it('plans taxi, trip and a 45 minute reserve at cruise burn', () => {
    // 60 gph = 1 gal/min; 180 nm at 180 kt = 60 min.
    expect(fuelPlan(aircraft().fleet, 180)).toEqual({
      eteMinutes: 60,
      taxi: 5,
      trip: 60,
      reserve: 45,
      minimum: 110,
      perMinute: 1,
    })
  })

  it("can't plan without burn or speed", () => {
    const fleet = { ...aircraft().fleet, fuel_consumption: null }
    expect(fuelPlan(fleet, 100)).toBeNull()
  })

  it('suggests the minimum plus 15 minutes, within what can be loaded', () => {
    const plan = fuelPlan(aircraft().fleet, 180)!
    expect(suggestedFuel(plan, 330)).toBe(125)
    expect(suggestedFuel(plan, 100)).toBe(100)
  })

  it('limits the load to the fuel for sale, except at hubs', () => {
    const airport = {
      is_hub: false,
      avgas_qty: 50,
      jetfuel_qty: null,
      avgas_price: '6.50',
      jetfuel_price: '4.00',
    }
    expect(maxFuelLoad(airport, AVGAS, 20, 330)).toBe(70)
    expect(maxFuelLoad(airport, JET, 20, 330)).toBe(330)
    expect(maxFuelLoad({ ...airport, is_hub: true }, AVGAS, 20, 330)).toBe(330)
  })

  it('reports the fuel for sale: null (no limit) at hubs or when unknown, never below zero', () => {
    const airport = {
      is_hub: false,
      avgas_qty: 50,
      jetfuel_qty: -10,
      avgas_price: '6.50',
      jetfuel_price: '4.00',
    }
    expect(fuelForSale(airport, AVGAS)).toBe(50)
    expect(fuelForSale(airport, JET)).toBe(0)
    expect(fuelForSale({ ...airport, avgas_qty: null }, AVGAS)).toBeNull()
    expect(fuelForSale({ ...airport, is_hub: true }, AVGAS)).toBeNull()
  })

  it('costs the fuel added at the local price', () => {
    const airport = {
      is_hub: false,
      avgas_qty: 50,
      jetfuel_qty: 50,
      avgas_price: '6.50',
      jetfuel_price: null,
    }
    expect(fuelCost(airport, AVGAS, 20, 30)).toBe(65)
    expect(fuelCost(airport, AVGAS, 30, 20)).toBe(-65)
    expect(fuelCost(airport, JET, 20, 30)).toBe(0)
  })
})

describe('checklist', () => {
  function state(overrides: Partial<DispatchState> = {}): DispatchState {
    const s: DispatchState = {
      aircraft: aircraft(),
      source: 'fleet',
      variant,
      destination: 'AYHG',
      departure: 'AYPY',
      cargo: [contract()],
      flyEmpty: false,
      fuel: 69,
      maxFuel: 330,
      takeoff: null,
      pax: 0,
      tour: null,
      ...overrides,
    }
    if (s.variant)
      s.takeoff ??= takeoffWeight(s.variant, loadOf(s.cargo), JET, s.fuel)
    return s
  }
  const failing = (s: DispatchState) =>
    checklist(s)
      .filter((c) => !c.done)
      .map((c) => c.step)

  it('is done when everything is set', () => {
    expect(failing(state())).toEqual([])
  })

  it('names the aircraft once one is picked', () => {
    expect(checklist(state())[0]?.detail).toBe(aircraft().registration)
    expect(
      checklist(state({ aircraft: null, variant: null }))[0]?.detail
    ).toBeUndefined()
  })

  it('needs cargo or fly empty', () => {
    expect(failing(state({ cargo: [] }))).toEqual(['cargo'])
    expect(failing(state({ cargo: [], flyEmpty: true }))).toEqual([])
  })

  it('starts with only the departure known', () => {
    expect(
      failing(
        state({ aircraft: null, variant: null, destination: '', cargo: [] })
      )
    ).toEqual(['aircraft', 'destination', 'cargo', 'fuel', 'weight'])
  })

  it('explains fuel problems', () => {
    const fuel = (s: DispatchState) =>
      checklist(s).find((c) => c.step === 'fuel')
    expect(fuel(state({ fuel: 0 }))?.problem).toBe('Load some fuel')
    expect(fuel(state({ fuel: 400 }))?.problem).toBe('More than the tanks hold')
    expect(fuel(state({ fuel: 200, maxFuel: 100 }))?.problem).toBe(
      'Not that much fuel for sale here'
    )
  })

  it('needs a fleet aircraft for community contracts', () => {
    const community = contract({
      community_job_contract: {
        community_job: { id: 1, allow_private: false },
      },
    })
    const check = checklist(state({ cargo: [community], source: 'owned' }))[0]
    expect(check?.problem).toBe('Community contracts need a fleet aircraft')
  })

  it('needs a tour aircraft, not a fleet one, on a tour', () => {
    const tour = { id: 1, title: 'Highlands', aircraft: [{ fleet: { id: 3 } }] }
    expect(checklist(state({ tour }))[0]?.problem).toBe(
      'Not an aircraft for Highlands'
    )
    expect(checklist(state({ tour, source: 'owned' }))[0]?.done).toBe(true)
  })

  it('flags overweight', () => {
    const heavy = contract({ payload: 2600, cargo_qty: 2600 })
    const check = checklist(state({ cargo: [heavy] })).find(
      (c) => c.step === 'weight'
    )
    expect(check?.problem).toBe('Payload over by 200 lb')
  })
})

describe('pay and suggestions', () => {
  const toAyhg = contract({ id: 1, contract_value: '980' })
  const toAync = contract({
    id: 2,
    contract_value: '4227',
    distance: 33,
    arr_airport: { identifier: 'AYNC', name: 'Nomane' } as never,
  })

  it('pays only for contracts delivered on this flight', () => {
    expect(estimatedPay([toAyhg, toAync], 'AYHG')).toBe(980)
  })

  it('suggests each destination once, nearest first', () => {
    expect(
      cargoSuggestions([toAync, toAyhg, { ...toAyhg, id: 3 }]).map(
        (s) => s.identifier
      )
    ).toEqual(['AYHG', 'AYNC'])
  })
})

describe('matchSuggestions', () => {
  const suggestions = [
    { type: 'cargo' as const, identifier: 'AYGD', name: 'Gimi Airstrip' },
    { type: 'hub' as const, identifier: 'AYMH', name: 'Mount Hagen' },
    { type: 'fuel' as const, identifier: 'AYGD', name: 'Gimi Airstrip' },
  ]

  it('lists each airport once when nothing is typed', () => {
    expect(matchSuggestions(suggestions, '')).toEqual({
      typed: null,
      matches: suggestions.slice(0, 2),
    })
  })

  it('matches ICAO prefix or name', () => {
    expect(
      matchSuggestions(suggestions, 'ayg').matches.map((s) => s.identifier)
    ).toEqual(['AYGD'])
    expect(
      matchSuggestions(suggestions, 'hagen').matches.map((s) => s.identifier)
    ).toEqual(['AYMH'])
  })

  it('offers what was typed unless it is a suggestion', () => {
    expect(matchSuggestions(suggestions, ' aygn ').typed).toBe('AYGN')
    expect(matchSuggestions(suggestions, 'aygd').typed).toBeNull()
    expect(matchSuggestions(suggestions, 'ay').typed).toBeNull()
  })
})

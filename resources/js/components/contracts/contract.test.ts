import type { AirportInfo } from '@/components/airport/airport'
import { describe, expect, it } from 'vitest'

import {
  type Contract,
  type MapAircraft,
  activeFilterCount,
  aircraftKind,
  aircraftPosition,
  applyFilters,
  contractTitle,
  defaultFilters,
  destinations,
  fanOffsets,
  groupAircraft,
  groupsInView,
  loadLb,
  loadText,
  mapKeyFits,
  panelLayout,
} from './contract'

const airport = (id: number, identifier: string) =>
  ({ id, identifier, name: identifier, lat: 0, lon: 0 }) as AirportInfo

const AYHG = airport(2, 'AYHG')
const AYNC = airport(3, 'AYNC')

let nextId = 1
function contract(overrides: Partial<Contract> = {}): Contract {
  return {
    id: nextId++,
    dep_airport_id: 1,
    arr_airport_id: AYHG.id,
    current_airport_id: 1,
    distance: '29.00',
    heading: 51,
    payload: 400,
    pax: null,
    contract_value: '1000.00',
    expires_at: '2026-12-20T00:00:00Z',
    cargo_type: 1,
    cargo: 'Medical supplies',
    cargo_qty: 400,
    user_id: null,
    is_shared: false,
    dep_airport: airport(1, 'AYPY'),
    current_airport: airport(1, 'AYPY'),
    arr_airport: AYHG,
    ...overrides,
  }
}

const passengers = (qty: number, overrides: Partial<Contract> = {}) =>
  contract({
    cargo_type: 2,
    cargo: 'Villagers',
    cargo_qty: qty,
    pax: qty,
    payload: null,
    ...overrides,
  })

describe('contract helpers', () => {
  it('titles passenger contracts with the head count', () => {
    expect(contractTitle(contract())).toBe('Medical supplies')
    expect(contractTitle(passengers(3))).toBe('3 Villagers')
  })

  it('counts passengers at the standard weight', () => {
    expect(loadLb(contract({ payload: '2400' }))).toBe(2400)
    expect(loadLb(passengers(3))).toBe(510)
  })

  it('describes the load as weight or head count', () => {
    expect(loadText(contract({ payload: '2400.00' }))).toBe('2,400 lb')
    expect(loadText(passengers(3))).toBe('3 pax')
  })

  it('filters by kind, distance and load', () => {
    const near = contract({ distance: '29.00', payload: 400 })
    const far = contract({ distance: '120.00', payload: 400 })
    const heavy = contract({ distance: '29.00', payload: 9000 })
    const pax = passengers(3, { distance: '50.00' })
    const all = [near, far, heavy, pax]

    expect(applyFilters(all, { ...defaultFilters, kind: 'cargo' })).toEqual([
      near,
      heavy,
      far,
    ])
    expect(applyFilters(all, { ...defaultFilters, kind: 'passenger' })).toEqual(
      [pax]
    )
    expect(
      applyFilters(all, { ...defaultFilters, maxDistance: 100 })
    ).not.toContain(far)
    expect(
      applyFilters(all, { ...defaultFilters, maxLoad: 1000 }).map((c) => c.id)
    ).toEqual([near.id, pax.id, far.id])
  })

  it('sorts by distance, pay, pay per mile or expiry', () => {
    const a = contract({
      distance: '10',
      contract_value: '500',
      expires_at: '2026-12-18T00:00:00Z',
    })
    const b = contract({
      distance: '100',
      contract_value: '2000',
      expires_at: '2026-12-16T00:00:00Z',
    })
    const order = (sort: typeof defaultFilters.sort) =>
      applyFilters([b, a], { ...defaultFilters, sort }).map((c) => c.id)

    expect(order('distance')).toEqual([a.id, b.id])
    expect(order('pay')).toEqual([b.id, a.id])
    // $50/nm beats $20/nm.
    expect(order('payPerNm')).toEqual([a.id, b.id])
    expect(order('expiry')).toEqual([b.id, a.id])
  })

  it("doesn't change the list it was given", () => {
    const list = [contract({ distance: '90' }), contract({ distance: '10' })]
    const copy = [...list]
    applyFilters(list, defaultFilters)
    expect(list).toEqual(copy)
  })

  it('counts only the filters that hide contracts', () => {
    expect(activeFilterCount(defaultFilters)).toBe(0)
    expect(activeFilterCount({ ...defaultFilters, sort: 'pay' })).toBe(0)
    expect(
      activeFilterCount({
        kind: 'cargo',
        maxDistance: 100,
        maxLoad: 500,
        sort: 'pay',
      })
    ).toBe(3)
  })

  it('tells fleet, owned and rented aircraft apart, and places them', () => {
    const fleet = { owner_id: 0, last_lat: '-9.4', last_lon: '147.2' }
    const owned = { owner_id: 7, last_lat: null, last_lon: null }
    const rental = { user_id: 7, rental_airport_id: 3, location: AYHG }
    const ac = (x: object) =>
      ({ registration: 'P2-X', fleet: {}, ...x }) as MapAircraft

    expect(aircraftKind(ac(fleet), 7)).toBe('fleet')
    expect(aircraftKind(ac(owned), 7)).toBe('owned')
    expect(aircraftKind(ac(rental), 7)).toBe('rental')
    expect(aircraftPosition(ac(fleet))).toEqual({ lat: '-9.4', lon: '147.2' })
    expect(aircraftPosition(ac(rental))).toBe(AYHG)
    expect(aircraftPosition(ac(owned))).toBeNull()
  })

  it('groups contracts by destination', () => {
    const list = [
      contract(),
      contract(),
      contract({ arr_airport_id: AYNC.id, arr_airport: AYNC }),
    ]
    expect(
      destinations(list).map((d) => [d.airport.identifier, d.count])
    ).toEqual([
      ['AYHG', 2],
      ['AYNC', 1],
    ])
  })

  it('stacks aircraft parked at the same airport', () => {
    const ac = (registration: string, x: Partial<MapAircraft>) =>
      ({ id: 1, registration, fleet: {}, ...x }) as MapAircraft
    const groups = groupAircraft([
      ac('P2-A', { location: AYHG, last_lat: '1.001', last_lon: '2' }),
      ac('P2-B', { location: AYHG }),
      ac('P2-C', { location: AYNC }),
      ac('P2-D', { last_lat: '5', last_lon: '6' }),
      ac('P2-E', {}),
    ])
    expect(
      groups.map((g) => [g.aircraft.map((a) => a.registration), g.position])
    ).toEqual([
      [['P2-A', 'P2-B'], AYHG],
      [['P2-C'], AYNC],
      [['P2-D'], { lat: '5', lon: '6' }],
    ])
  })

  it('fans a stack out in a ring from the top', () => {
    expect(fanOffsets(1)).toEqual([[0, 0]])
    const ring = fanOffsets(4)
    expect(ring[0]).toEqual([0, -34])
    expect(ring[1]).toEqual([34, 0])
    // Big stacks get a wider ring so markers don't overlap.
    const [, y] = fanOffsets(12)[0]
    expect(-y).toBeGreaterThan(34)
  })
})

describe('groupsInView', () => {
  const at = (key: string, lat: number, lon: number) => ({
    key,
    position: { lat, lon },
    aircraft: [],
  })
  const keys = (groups: { key: string }[]) => groups.map((g) => g.key)

  it('keeps groups in the view and its margin, and drops the rest', () => {
    const view = { west: 140, south: -10, east: 150, north: 0 }
    const groups = [
      at('in', -5, 145),
      at('margin', -5, 153),
      at('east', -5, 160),
      at('north', 8, 145),
    ]
    expect(keys(groupsInView(groups, view))).toEqual(['in', 'margin'])
    expect(keys(groupsInView(groups, view, 0))).toEqual(['in'])
  })

  it('handles a view across the antimeridian', () => {
    const view = { west: 170, south: -30, east: 190, north: -10 }
    const groups = [
      at('fiji', -18, 178),
      at('tonga', -21, -175),
      at('png', -6, 145),
    ]
    expect(keys(groupsInView(groups, view, 0))).toEqual(['fiji', 'tonga'])
  })

  it('keeps every longitude when the view spans the world', () => {
    const view = { west: -200, south: -80, east: 200, north: 80 }
    expect(keys(groupsInView([at('a', 0, 0), at('b', 0, 179)], view))).toEqual([
      'a',
      'b',
    ])
  })
})

describe('panelLayout', () => {
  it('uses a sheet on phones, one panel on mid widths, two when they fit', () => {
    expect(panelLayout(390)).toBe('sheet')
    expect(panelLayout(792)).toBe('single')
    expect(panelLayout(939)).toBe('single')
    expect(panelLayout(940)).toBe('split')
  })

  it('shows the key only where it clears the panels and credits', () => {
    expect(mapKeyFits(1000)).toBe(false)
    expect(mapKeyFits(1208)).toBe(true)
  })
})

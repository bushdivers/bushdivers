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
  loadLb,
  loadText,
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
})

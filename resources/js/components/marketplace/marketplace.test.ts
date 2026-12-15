import { describe, expect, it } from 'vitest'

import {
  type MarketType,
  changesRegistration,
  countBy,
  emptyFilters,
  filterMarket,
  lowestPrice,
  usedInvoice,
} from './marketplace'

const make = (over: Partial<MarketType>): MarketType => ({
  id: 1,
  name: 'Cessna 185 Skywagon',
  manufacturer: 'Cessna',
  type: 'C185',
  aircraftType: 1,
  imageUrl: null,
  newPrice: 395000,
  usedFrom: 74500,
  payload: 1000,
  seats: 6,
  cruise: 145,
  hasFloats: true,
  ...over,
})

const list = [
  make({ id: 1 }),
  make({
    id: 2,
    name: 'DHC-2 Beaver',
    manufacturer: 'de Havilland Canada',
    type: 'DHC2',
    newPrice: null,
    usedFrom: 210000,
  }),
  make({
    id: 3,
    name: 'Kodiak 100',
    manufacturer: 'Daher',
    type: 'KODI',
    aircraftType: 5,
    newPrice: 2950000,
    usedFrom: null,
    hasFloats: false,
  }),
]

describe('marketplace', () => {
  it('finds the lowest price for new, used or either', () => {
    expect(lowestPrice(list[0], 'all')).toBe(74500)
    expect(lowestPrice(list[0], 'new')).toBe(395000)
    expect(lowestPrice(list[1], 'new')).toBeNull()
  })

  it('shows only types that can be bought the way asked', () => {
    const ids = (show: 'all' | 'new' | 'used') =>
      filterMarket(list, { ...emptyFilters(), show }, 0).map((t) => t.id)
    expect(ids('all')).toEqual([1, 2, 3])
    expect(ids('new')).toEqual([1, 3])
    expect(ids('used')).toEqual([1, 2])
  })

  it('searches name, type code and maker', () => {
    const f = (search: string) =>
      filterMarket(list, { ...emptyFilters(), search }, 0).map((t) => t.id)
    expect(f('kodi')).toEqual([3])
    expect(f('havilland')).toEqual([2])
  })

  it('filters by kind, maker, floats, budget and max price', () => {
    const f = (over: object, balance = 0) =>
      filterMarket(list, { ...emptyFilters(), ...over }, balance).map(
        (t) => t.id
      )
    expect(f({ kinds: [5] })).toEqual([3])
    expect(f({ makers: ['Cessna', 'Daher'] })).toEqual([1, 3])
    expect(f({ floats: true })).toEqual([1, 2])
    expect(f({ inBudget: true }, 88469)).toEqual([1])
    expect(f({ maxPrice: 300000 })).toEqual([1, 2])
  })

  it('counts by a key', () => {
    expect(countBy(list, (t) => t.manufacturer).get('Cessna')).toBe(1)
    expect(countBy(list, (t) => t.aircraftType).get(1)).toBe(2)
  })

  it('adds the optional used fees', () => {
    const base = {
      lines: [
        { key: 'aircraft', label: 'Aircraft', amount: 74500 },
        { key: 'registration', label: 'Registration', amount: 1250 },
      ],
      total: 75750,
    }
    const fees = { reRegistration: 250, inspection: 900 }
    expect(
      usedInvoice(base, fees, { reRegister: false, inspection: false }).total
    ).toBe(75750)
    const all = usedInvoice(base, fees, { reRegister: true, inspection: true })
    expect(all.total).toBe(76900)
    expect(all.lines.map((l) => l.key)).toEqual([
      'aircraft',
      'registration',
      'reRegistration',
      'inspection',
    ])
  })

  it('only counts a different registration as a change', () => {
    expect(changesRegistration('P2-ABC', 'p2-abc ')).toBe(false)
    expect(changesRegistration('P2-ABC', '')).toBe(false)
    expect(changesRegistration('P2-ABC', 'P2-RUS')).toBe(true)
  })
})

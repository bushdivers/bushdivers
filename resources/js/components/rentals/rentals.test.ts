import { describe, expect, it } from 'vitest'

import {
  type RentalTerms,
  type RentalType,
  filterRentals,
  rentalEstimate,
  sortRentals,
} from './rentals'

const make = (over: Partial<RentalType>): RentalType => ({
  id: 1,
  name: 'Kodiak 100',
  type: 'KODI',
  aircraftType: 5,
  hasFloats: false,
  fuelType: 2,
  imageUrl: null,
  rate: 360,
  payload: 2700,
  seats: 9,
  range: 1000,
  cruise: 174,
  canRent: true,
  fits: 0,
  ...over,
})

const terms: RentalTerms = {
  periodDays: 3,
  minimumHours: 2,
  lateFeePerDay: 150,
  dropOffHours: 2.5,
}

describe('rentals', () => {
  const list = [
    make({ id: 1, rate: 360, fits: 4, payload: 2700 }),
    make({ id: 2, rate: 145, fits: 2, payload: 1000, hasFloats: true }),
    make({ id: 3, rate: 520, fits: 4, payload: 4280, aircraftType: 6 }),
    make({ id: 4, rate: 100, fits: 6, canRent: false }),
  ]

  it('sorts rentable types first, then by fit, price or payload', () => {
    expect(sortRentals(list, 'fit').map((r) => r.id)).toEqual([1, 3, 2, 4])
    expect(sortRentals(list, 'cheapest').map((r) => r.id)).toEqual([2, 1, 3, 4])
    expect(sortRentals(list, 'payload').map((r) => r.id)).toEqual([3, 1, 2, 4])
  })

  it('filters by kind, floats and fit', () => {
    expect(
      filterRentals(list, { kind: 6, fitsOnly: false }).map((r) => r.id)
    ).toEqual([3])
    expect(
      filterRentals(list, { kind: 'floats', fitsOnly: false }).map((r) => r.id)
    ).toEqual([2])
    expect(
      filterRentals([...list, make({ id: 5, fits: 0 })], {
        kind: null,
        fitsOnly: true,
      }).length
    ).toBe(4)
  })

  it('charges at least the minimum hours', () => {
    expect(rentalEstimate(4, 360, terms)).toBe(1440)
    expect(rentalEstimate(1, 360, terms)).toBe(720)
  })
})

/** A type the pilot can rent here (ShowRentalAircraftController). */
export interface RentalType {
  id: number
  name: string
  type: string
  aircraftType: number | null
  hasFloats: boolean
  fuelType: 1 | 2
  imageUrl: string | null
  rate: number
  payload: number
  seats: number
  range: number
  cruise: number
  canRent: boolean
  /** Contracts waiting here it could carry on its own. */
  fits: number
}

export interface RentalTerms {
  periodDays: number
  minimumHours: number
  lateFeePerDay: number
  dropOffHours: number
}

export type RentalSort = 'fit' | 'cheapest' | 'payload'

export interface RentalFilters {
  /** An AircraftType value, 'floats', or null for all. */
  kind: number | 'floats' | null
  fitsOnly: boolean
}

/** Rentable types first, then by the chosen sort. */
export function sortRentals(
  list: RentalType[],
  sort: RentalSort
): RentalType[] {
  const by: Record<RentalSort, (a: RentalType, b: RentalType) => number> = {
    fit: (a, b) => b.fits - a.fits || a.rate - b.rate,
    cheapest: (a, b) => a.rate - b.rate,
    payload: (a, b) => b.payload - a.payload,
  }
  return [...list].sort(
    (a, b) => Number(b.canRent) - Number(a.canRent) || by[sort](a, b)
  )
}

export function filterRentals(
  list: RentalType[],
  f: RentalFilters
): RentalType[] {
  return list.filter(
    (r) =>
      (f.kind === null ||
        (f.kind === 'floats' ? r.hasFloats : r.aircraftType === f.kind)) &&
      (!f.fitsOnly || r.fits > 0)
  )
}

/** The rental charge for a number of flying hours, at least the minimum. */
export function rentalEstimate(
  hours: number,
  rate: number,
  terms: RentalTerms
): number {
  return Math.max(hours, terms.minimumHours) * rate
}

import type { AirportInfo } from '@/components/airport/airport'
import { count, lb } from '@/lib/format'

/** A contract as `ShowAirportController` sends it. Decimals are strings. */
export interface Contract {
  id: number
  dep_airport_id: number
  arr_airport_id: number
  current_airport_id: number
  distance: number | string
  heading: number
  /** Cargo weight in lb; null for passengers. */
  payload: number | string | null
  pax: number | null
  contract_value: number | string
  expires_at: string
  /** 1 cargo, 2 passengers (`App\Models\Enums\CargoType`). */
  cargo_type: 1 | 2
  cargo: string
  cargo_qty: number | string
  user_id: number | null
  is_shared: boolean
  dep_airport: AirportInfo
  current_airport: AirportInfo
  arr_airport: AirportInfo
}

/** Matches `App\Models\Enums\WeightConsts::PERSON_WEIGHT`. */
export const PERSON_WEIGHT_LB = 170

/** The fields that say what a contract carries. */
type Lading = Pick<Contract, 'cargo_type' | 'cargo' | 'cargo_qty' | 'payload'>

export const isPassenger = (c: Pick<Lading, 'cargo_type'>) => c.cargo_type === 2

/** `Building materials`, or `5 Tourists` for passengers. */
export function contractTitle(c: Lading): string {
  return isPassenger(c) ? `${Number(c.cargo_qty)} ${c.cargo}` : c.cargo
}

/** Weight on board in lb, counting each passenger at the standard weight. */
export function loadLb(c: Lading): number {
  return isPassenger(c)
    ? Number(c.cargo_qty) * PERSON_WEIGHT_LB
    : Number(c.payload ?? c.cargo_qty)
}

/** What's on board, as people say it: `2,400 lb` or `3 pax`. */
export function loadText(c: Lading): string {
  return isPassenger(c)
    ? `${count(c.cargo_qty)} pax`
    : lb(c.payload ?? c.cargo_qty)
}

export type ContractKind = 'all' | 'cargo' | 'passenger'
export type ContractSort = 'distance' | 'pay' | 'payPerNm' | 'expiry'

export interface ContractFilters {
  kind: ContractKind
  /** Upper limits; `null` for any. */
  maxDistance: number | null
  maxLoad: number | null
  sort: ContractSort
}

export const defaultFilters: ContractFilters = {
  kind: 'all',
  maxDistance: null,
  maxLoad: null,
  sort: 'distance',
}

/**
 * An aircraft as the airport page sends it: fleet and owned aircraft, plus
 * the pilot's active rentals (which have `rental_airport_id` and no last
 * position).
 */
export interface MapAircraft {
  id: number
  registration: string
  owner_id?: number
  user_id?: number | null
  rental_airport_id?: number
  last_lat?: number | string | null
  last_lon?: number | string | null
  location?: AirportInfo | null
  fuel_onboard?: number | string | null
  /** Airframe time; not sent for rentals. */
  flight_time_mins?: number
  fleet: {
    type: string
    manufacturer: string
    name: string
    image_url?: string | null
  }
}

export type AircraftKind = 'fleet' | 'owned' | 'rental'

export function aircraftKind(ac: MapAircraft, userId: number): AircraftKind {
  if (ac.rental_airport_id !== undefined) return 'rental'
  return ac.owner_id === userId ? 'owned' : 'fleet'
}

/** Where to draw it: its last reported position, else where it's parked. */
export function aircraftPosition(
  ac: MapAircraft
): { lat: number | string; lon: number | string } | null {
  if (ac.last_lat && ac.last_lon) return { lat: ac.last_lat, lon: ac.last_lon }
  return ac.location ?? null
}

/** Aircraft drawn as one marker: those parked at the same airport. */
export interface AircraftGroup {
  key: string
  position: { lat: number | string; lon: number | string }
  aircraft: MapAircraft[]
}

/**
 * Groups aircraft by the airport they're parked at, else by where they
 * were last seen. A lone aircraft is drawn at its own position; a group at
 * its airport.
 */
export function groupAircraft(aircraft: MapAircraft[]): AircraftGroup[] {
  const groups = new Map<string, AircraftGroup>()
  for (const ac of aircraft) {
    const position = aircraftPosition(ac)
    if (!position) continue
    const key = ac.location
      ? `apt:${ac.location.id}`
      : `pos:${Number(position.lat).toFixed(3)},${Number(position.lon).toFixed(3)}`
    const group = groups.get(key)
    if (group) {
      group.aircraft.push(ac)
      if (ac.location) group.position = ac.location
    } else {
      groups.set(key, { key, position, aircraft: [ac] })
    }
  }
  return [...groups.values()]
}

/**
 * Pixel offsets fanning `n` markers out in a ring, starting at the top and
 * going clockwise. The ring grows so `size`-pixel markers don't overlap.
 */
export function fanOffsets(n: number, size = 28): [number, number][] {
  if (n < 2) return [[0, 0]]
  const radius = Math.max(size + 6, ((size + 6) * n) / (2 * Math.PI))
  return Array.from({ length: n }, (_, i) => {
    const angle = (2 * Math.PI * i) / n - Math.PI / 2
    return [
      Math.round(radius * Math.cos(angle)),
      Math.round(radius * Math.sin(angle)),
    ]
  })
}

/** What else the Find contracts map shows. */
export interface MapLayers {
  fleet: boolean
  myAircraft: boolean
  myContracts: boolean
  sharedContracts: boolean
}

export const defaultLayers: MapLayers = {
  fleet: false,
  myAircraft: true,
  myContracts: false,
  sharedContracts: false,
}

/** Slider ranges. The top of each slider means "any". */
export const distanceRange = { min: 25, max: 300, step: 25 }
export const loadRange = { min: 500, max: 10_000, step: 500 }

/** How many filters are hiding contracts (sort doesn't count). */
export function activeFilterCount(f: ContractFilters): number {
  return (
    Number(f.kind !== 'all') +
    Number(f.maxDistance !== null) +
    Number(f.maxLoad !== null)
  )
}

const pay = (c: Contract) => Number(c.contract_value)
const distance = (c: Contract) => Number(c.distance)

const sorters: Record<ContractSort, (a: Contract, b: Contract) => number> = {
  distance: (a, b) => distance(a) - distance(b),
  pay: (a, b) => pay(b) - pay(a),
  payPerNm: (a, b) =>
    pay(b) / Math.max(distance(b), 1) - pay(a) / Math.max(distance(a), 1),
  expiry: (a, b) => Date.parse(a.expires_at) - Date.parse(b.expires_at),
}

/** The contracts that pass the filters, in the chosen order. */
export function applyFilters(
  contracts: Contract[],
  f: ContractFilters
): Contract[] {
  return contracts
    .filter(
      (c) =>
        (f.kind === 'all' || (f.kind === 'passenger') === isPassenger(c)) &&
        (f.maxDistance === null || distance(c) <= f.maxDistance) &&
        (f.maxLoad === null || loadLb(c) <= f.maxLoad)
    )
    .sort(sorters[f.sort])
}

export interface Destination {
  airport: AirportInfo
  count: number
}

/** Each destination once, with how many of the contracts go there. */
export function destinations(contracts: Contract[]): Destination[] {
  const byId = new Map<number, Destination>()
  for (const c of contracts) {
    const entry = byId.get(c.arr_airport_id)
    if (entry) entry.count++
    else byId.set(c.arr_airport_id, { airport: c.arr_airport, count: 1 })
  }
  return [...byId.values()]
}

/** A map view's edges in degrees, as `map.getBounds()` gives them. */
export interface ViewBox {
  west: number
  south: number
  east: number
  north: number
}

/**
 * The groups inside the view, or near it: the view grows by `margin` of
 * its size on each side so markers are there before a short pan reveals
 * them. Handles views that cross or span the antimeridian.
 */
export function groupsInView(
  groups: AircraftGroup[],
  view: ViewBox,
  margin = 0.5
): AircraftGroup[] {
  const dLon = (view.east - view.west) * margin
  const dLat = (view.north - view.south) * margin
  const west = view.west - dLon
  const span = view.east + dLon - west
  const south = view.south - dLat
  const north = view.north + dLat
  return groups.filter(({ position }) => {
    const lat = Number(position.lat)
    if (lat < south || lat > north) return false
    if (span >= 360) return true
    // The longitude's copy that sits east of the view's west edge.
    const lon = west + ((((Number(position.lon) - west) % 360) + 360) % 360)
    return lon <= west + span
  })
}

/**
 * How Find contracts lays its panels over the map, from the map's width:
 * a bottom sheet on phones; the contracts panel alone where the picked
 * contract and airport card don't fit beside it; both cards on wide maps.
 */
export type PanelLayout = 'sheet' | 'single' | 'split'

/** Left panel, toolbar (icons only), right card, zoom, and the gaps. */
export const SPLIT_MIN_WIDTH = 940

export function panelLayout(mapWidth: number): PanelLayout {
  if (mapWidth < 768) return 'sheet'
  return mapWidth < SPLIT_MIN_WIDTH ? 'single' : 'split'
}

/** The key along the bottom clears the left panel and the map credits. */
export const mapKeyFits = (mapWidth: number) => mapWidth >= 1180

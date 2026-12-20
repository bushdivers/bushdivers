/**
 * Airport data as the airport page receives it, and the small helpers that
 * turn it into text. Decimal columns arrive as strings.
 */
import { ft } from '@/lib/format'

export interface AirportInfo {
  id: number
  identifier: string
  name: string
  country: string | null
  /** URL of the country's flag image. */
  flag?: string | null
  lat: number | string
  lon: number | string
  altitude: number | null
  size: number | null
  is_hub: boolean
  is_thirdparty: boolean
  sim_type: string[] | null
  longest_runway_length: number | null
  longest_runway_width: number | null
  longest_runway_surface: string | null
  avgas_price: number | string | null
  avgas_qty: number | null
  jetfuel_price: number | string | null
  jetfuel_qty: number | null
}

/** A nearby airport with fuel; `distance` (nm) is added by the server. */
export interface FuelAirport extends AirportInfo {
  distance: number
}

/** CheckWX's decoded METAR; every field may be missing. */
export interface Metar {
  icao: string
  raw_text?: string
  observed?: string
  flight_category?: string | null
  /** From the airport to the reporting station, when they differ. */
  distance?: number
  bearing?: number
  wind?: {
    degrees?: number
    speed_kts?: number
    gust_kts?: number
    variable?: { from: number; to: number }
  }
  visibility?: { miles?: number | string }
  ceiling?: { feet?: number } | null
  clouds?: { code: string; feet?: number }[]
  conditions?: { code: string; text?: string }[]
  temperature?: { celsius?: number }
  dewpoint?: { celsius?: number }
  humidity?: number | { percent?: number }
  barometer?: { mb?: number; hg?: number }
  pressure?: { mb?: number; hg?: number }
  remarks?: string[]
}

const SURFACES: Record<string, string> = {
  A: 'Asphalt',
  B: 'Bitumen',
  C: 'Concrete',
  CE: 'Cement',
  D: 'Dirt',
  G: 'Grass',
  GR: 'Gravel',
  M: 'Macadam',
  S: 'Sand',
  T: 'Tarmac',
  W: 'Water',
  CR: 'Water',
}

export function runwaySurface(code: string | null | undefined): string {
  return (code && SURFACES[code]) || 'Unknown surface'
}

/** Longest runway and elevation, as `Grass 1,800 ft · elev 5,000 ft`. */
export function runwayLine(airport: AirportInfo): string {
  const parts = []
  if (airport.longest_runway_length) {
    parts.push(
      `${runwaySurface(airport.longest_runway_surface)} ${ft(airport.longest_runway_length)}`
    )
  }
  if (airport.altitude !== null) parts.push(`elev ${ft(airport.altitude)}`)
  return parts.join(' · ')
}

export function isWater(airport: AirportInfo): boolean {
  return airport.longest_runway_surface === 'W'
}

export const simTypeNames: Record<string, string> = {
  fs20: 'MSFS 2020',
  fs24: 'MSFS 2024',
}

export interface FuelOffer {
  label: '100LL' | 'Jet A'
  price: number | string | null
  /** Gallons in stock, or `null` for unlimited (hubs). */
  stock: number | null
}

/** Fuel on sale at an airport. Hubs have unlimited stock. */
export function fuelOffers(airport: AirportInfo): FuelOffer[] {
  const offers: FuelOffer[] = []
  const add = (
    label: FuelOffer['label'],
    qty: number | null,
    price: FuelOffer['price']
  ) => {
    if (airport.is_hub) offers.push({ label, price, stock: null })
    else if ((qty ?? 0) > 0) offers.push({ label, price, stock: qty })
  }
  add('100LL', airport.avgas_qty, airport.avgas_price)
  add('Jet A', airport.jetfuel_qty, airport.jetfuel_price)
  return offers
}

/** Wind as `090° 8 kt`, `240° 18 kt G25`, `Calm`, or `—`. */
export function windText(metar: Metar): string {
  const w = metar.wind
  if (w?.speed_kts === undefined) return '—'
  if (w.speed_kts === 0) return 'Calm'
  const dir =
    w.degrees === undefined ? 'VRB' : `${String(w.degrees).padStart(3, '0')}°`
  const gust = w.gust_kts ? ` G${w.gust_kts}` : ''
  return `${dir} ${w.speed_kts} kt${gust}`
}

export function visibilityText(metar: Metar): string {
  const miles = metar.visibility?.miles
  return miles === undefined || miles === '' ? '—' : `${miles} mi`
}

/** QNH in hectopascals. CheckWX names it `barometer`. */
export function qnh(metar: Metar): number | null {
  return (metar.barometer ?? metar.pressure)?.mb ?? null
}

export function humidity(metar: Metar): number | null {
  const h = metar.humidity
  return typeof h === 'number' ? h : (h?.percent ?? null)
}

/** Cloud layers as `FEW 045 · BKN 120` (hundreds of feet), or `Clear`. */
export function cloudsText(metar: Metar): string {
  const layers = metar.clouds ?? []
  if (layers.length === 0) return 'Clear'
  return layers
    .map((c) =>
      c.feet === undefined
        ? c.code
        : `${c.code} ${String(Math.round(c.feet / 100)).padStart(3, '0')}`
    )
    .join(' · ')
}

/** Badge classes for a flight category; colour is always paired with text. */
export function categoryBadge(category: string | null | undefined): string {
  switch (category) {
    case 'VFR':
      return 'bg-good-soft text-good'
    case 'MVFR':
      return 'bg-info-soft text-info'
    case 'IFR':
    case 'LIFR':
      return 'bg-danger-soft text-danger'
    default:
      return 'bg-sunken text-foreground-2'
  }
}

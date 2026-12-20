/** The top bar's search results (`SearchSite` on the server). */
import { aircraft as aircraftPage, airport } from '@/routes'
import { show as pilotPage } from '@/routes/pilots'

export interface AirportResult {
  identifier: string
  name: string
  country: string | null
  isHub: boolean
}

export interface AircraftResult {
  id: number
  registration: string
  type: string | null
  /** ICAO of where it's parked. */
  location: string | null
  isMine: boolean
}

export interface PilotResult {
  id: number
  pilotId: string
  name: string
}

export interface SearchResults {
  airports: AirportResult[]
  aircraft: AircraftResult[]
  pilots: PilotResult[]
}

export const MIN_QUERY = 2

export const noResults = (): SearchResults => ({
  airports: [],
  aircraft: [],
  pilots: [],
})

/** Where each result goes: Find contracts, the aircraft page, the profile. */
export const hrefFor = {
  airport: (a: AirportResult) => airport.url(a.identifier),
  aircraft: (a: AircraftResult) => aircraftPage.url(a.id),
  pilot: (p: PilotResult) => pilotPage.url(p.id),
}

/** "⌘K" on Apple devices, "Ctrl K" elsewhere. */
export function shortcutLabel(platform = navigator.platform): string {
  return /Mac|iPhone|iPad/.test(platform) ? '⌘K' : 'Ctrl K'
}

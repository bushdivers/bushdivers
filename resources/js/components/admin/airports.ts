/** Types and labels for the admin Airports pages. */

export interface AdminAirportRow {
  id: number
  identifier: string
  name: string
  location: string | null
  country: string | null
  size: number | null
  runwayLength: number | null
  surface: string | null
  avgas: boolean
  jet: boolean
}

/** The results a bulk upload flashes back (`CsvBulkUploadService`). */
export interface BulkUploadResults {
  total_rows: number
  successful: number
  errors: { row: number; message: string }[]
  /** True when the file was only checked and nothing saved. */
  checked?: boolean
}

/** A standard airport as `ShowBaseAirportController` describes it. */
export interface BaseAirport {
  id: number
  identifier: string
  name: string
  size: number | null
  closed: boolean
  current_aircraft_count: number
  home_aircraft_count: number
  nearest: {
    id: number
    identifier: string
    name: string
    size: number | null
    distance: number
  }[]
}

export const airportSizes: Record<number, string> = {
  1: 'Very small',
  2: 'Small',
  3: 'Medium',
  4: 'Large',
  5: 'Very large',
}

/** Runway surface codes a third-party airport can have. */
export const surfaceOptions: { value: string; label: string }[] = [
  { value: 'A', label: 'Asphalt' },
  { value: 'B', label: 'Bitumen' },
  { value: 'C', label: 'Concrete' },
  { value: 'CE', label: 'Cement' },
  { value: 'D', label: 'Dirt' },
  { value: 'G', label: 'Grass' },
  { value: 'GR', label: 'Gravel' },
  { value: 'M', label: 'Macadam' },
  { value: 'S', label: 'Sand' },
  { value: 'T', label: 'Tarmac' },
  { value: 'W', label: 'Water' },
]

/** The columns a bulk airport file needs, in order. */
export const airportCsvColumns = [
  'identifier',
  'name',
  'location',
  'country',
  'country_code',
  'lat',
  'lon',
  'magnetic_variance',
  'altitude',
  'size',
  'longest_runway_length',
  'longest_runway_width',
  'longest_runway_surface',
  'has_avgas',
  'has_jetfuel',
]

/** The server's own message from a failed lookup, if it sent one. */
export function lookupError(
  body: string | undefined,
  fallback: string
): string {
  try {
    const parsed = JSON.parse(body ?? '') as { error?: unknown }
    return typeof parsed.error === 'string' ? parsed.error : fallback
  } catch {
    return fallback
  }
}

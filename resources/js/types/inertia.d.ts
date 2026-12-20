import type { AirportInfo } from '@/components/airport/airport'
import '@inertiajs/core'

export interface Airport {
  id: number
  identifier: string
  name: string
  /** Decimal columns arrive as strings. */
  lat: number | string
  lon: number | string
  [key: string]: unknown
}

export interface Rank {
  id: number
  name: string
  [key: string]: unknown
}

export interface AuthUser {
  id: number
  name: string
  email: string
  private_name: string | null
  pilot_id: string
  current_airport_id: string | null
  points: number
  is_admin: boolean
  user_roles: string[]
  rank: Rank
  balance: number
  /** The full airport record. */
  location: AirportInfo | null
}

export interface ActiveFlight {
  state: 'filed' | 'flying'
  /** ICAO codes. */
  from: string | null
  to: string | null
}

export interface SharedProps {
  auth: { user: AuthUser | null }
  /** Trips the pilot is flying, for the sidebar badge (one at most). */
  activeTrips: number
  /** A flight filed or in the air, for the top bar's status chip. */
  activeFlight: ActiveFlight | null
  /** Admin pages only, for admins (HandleInertiaRequests). */
  admin?: { pirepsToReview: number } | null
}

// Inertia 3: shared props are typed through InertiaConfig, so usePage(),
// router events and createInertiaApp all know about them.
declare module '@inertiajs/core' {
  export interface InertiaConfig {
    sharedPageProps: SharedProps
    /** Session `success` / `error` messages (HandleInertiaRequests). */
    flashDataType: { success?: string; error?: string }
    /** Set by pages with setLayoutProps(); reset on every new page. */
    layoutProps: {
      /** Edge-to-edge content under the top bar (the live map). */
      fullBleed?: boolean
      /** Sized to the window, with a small bottom margin (Dispatch). */
      fitViewport?: boolean
    }
  }
}

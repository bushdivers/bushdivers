import '@inertiajs/core'

export interface Airport {
  id: number
  identifier: string
  name: string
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
  loan: number
  location: Airport | null
}

export interface SharedProps {
  auth: { user: AuthUser | null }
  flash: { success: string | null; error: string | null }
}

// Inertia 3: shared props are typed through InertiaConfig, so usePage(),
// router events and createInertiaApp all know about them.
declare module '@inertiajs/core' {
  export interface InertiaConfig {
    sharedPageProps: SharedProps
  }
}

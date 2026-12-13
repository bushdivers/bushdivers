import type { PageProps as InertiaPageProps } from '@inertiajs/core'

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

declare module '@inertiajs/core' {
  interface PageProps extends InertiaPageProps, SharedProps {}
}

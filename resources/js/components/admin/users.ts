/** Types for the admin Users page (`ShowUsersController`). */

export type UsersView = 'all' | 'staff' | 'inactive'

export interface AdminUser {
  id: number
  pilotId: string
  name: string
  email: string
  rank: string | null
  joinedAt: string | null
  lastFlightAt: string | null
  flights: number
  isAdmin: boolean
  roleIds: number[]
  isActive: boolean
}

export interface RoleOption {
  id: number
  role: string
}

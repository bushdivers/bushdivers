import admin from '@/routes/admin'
import type { AuthUser } from '@/types/inertia'

/**
 * The Admin sub-nav. Each item needs a role (admins have them all), and
 * matches the route middleware in routes/web.php. `null` is admins only.
 */
export type StaffRole =
  'dispatcher' | 'tour_admin' | 'fleet_admin' | 'airport_manager'

export interface AdminNavItem {
  key: AdminSection
  label: string
  href: string
  role: StaffRole | 'staff' | null
}

export type AdminSection =
  | 'dashboard'
  | 'contracts'
  | 'cargo-types'
  | 'missions'
  | 'tours'
  | 'aircraft'
  | 'airports'
  | 'hubs'
  | 'users'
  | 'pireps'

export interface AdminNavGroup {
  label: string
  items: AdminNavItem[]
}

const groups = (): AdminNavGroup[] => [
  {
    label: 'Overview',
    items: [
      {
        key: 'dashboard',
        label: 'Dashboard',
        href: admin.dashboard.url(),
        role: 'staff',
      },
    ],
  },
  {
    label: 'Operations',
    items: [
      {
        key: 'contracts',
        label: 'Contract creator',
        href: admin.dispatch.url(),
        role: 'dispatcher',
      },
      {
        key: 'cargo-types',
        label: 'Cargo types',
        href: admin.cargoTypes.url(),
        role: 'dispatcher',
      },
      {
        key: 'missions',
        label: 'Missions',
        href: admin.missions.url(),
        role: 'tour_admin',
      },
      {
        key: 'tours',
        label: 'Tours',
        href: admin.tours.url(),
        role: 'tour_admin',
      },
    ],
  },
  {
    label: 'Fleet & places',
    items: [
      {
        key: 'aircraft',
        label: 'Aircraft',
        href: admin.fleet.url(),
        role: 'fleet_admin',
      },
      {
        key: 'airports',
        label: 'Airports',
        href: admin.airports.url(),
        role: 'airport_manager',
      },
      { key: 'hubs', label: 'Hubs', href: admin.hubs.url(), role: null },
    ],
  },
  {
    label: 'People',
    items: [
      { key: 'users', label: 'Users', href: admin.users.url(), role: null },
      { key: 'pireps', label: 'PIREPs', href: admin.pireps.url(), role: null },
    ],
  },
]

const staffRoles: StaffRole[] = [
  'dispatcher',
  'tour_admin',
  'fleet_admin',
  'airport_manager',
]

/** Admins, and anyone with a role that has an Admin page (User::isStaff). */
export function isStaff(user: Pick<AuthUser, 'is_admin' | 'user_roles'>) {
  return user.is_admin || staffRoles.some((r) => user.user_roles.includes(r))
}

function canSee(
  user: Pick<AuthUser, 'is_admin' | 'user_roles'>,
  role: AdminNavItem['role']
): boolean {
  if (user.is_admin) return true
  if (role === null) return false
  if (role === 'staff') return isStaff(user)
  return user.user_roles.includes(role)
}

/** The groups and items this user can open; empty groups are left out. */
export function adminNav(
  user: Pick<AuthUser, 'is_admin' | 'user_roles'>
): AdminNavGroup[] {
  return groups()
    .map((g) => ({ ...g, items: g.items.filter((i) => canSee(user, i.role)) }))
    .filter((g) => g.items.length > 0)
}

/** Labels for the existing roles, shown on the Users page. */
export const roleLabels: Record<string, string> = {
  dispatcher: 'Dispatcher',
  tour_admin: 'Tour admin',
  fleet_admin: 'Fleet admin',
  fleet_manager: 'Fleet manager',
  airport_manager: 'Airport manager',
  resource_manager: 'Resource manager',
}

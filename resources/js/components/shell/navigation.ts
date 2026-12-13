import type { AuthUser } from '@/types/inertia'
import {
  CircleDollarSign,
  Download,
  Flag,
  Globe,
  House,
  Landmark,
  Map,
  NotebookText,
  Plane,
  Route,
  Send,
  Settings,
  Users,
} from '@lucide/vue'
import type { Component } from 'vue'

export interface NavItem {
  label: string
  /** `null` for items that aren't built yet (shown as "Soon"). */
  href: string | null
  icon: Component
  /** URL prefixes that mark this item as active. Defaults to `href`. */
  activeFor?: string[]
}

/** Sidebar groups, in order, as listed in DESIGN.md. */
export function navigationGroups(user: AuthUser): NavItem[][] {
  const groups: NavItem[][] = [
    [
      { label: 'Home', href: '/dashboard', icon: House },
      { label: 'Dispatch', href: '/dispatch', icon: Send },
      {
        label: 'Find contracts',
        href: user.location
          ? `/airports/${user.location.identifier}`
          : '/airports',
        icon: Map,
        activeFor: ['/airports'],
      },
      // Trips aren't built yet; see DESIGN.md.
      { label: 'Plan a trip', href: null, icon: Route },
      { label: 'Tours', href: '/tours', icon: Flag },
      { label: 'Live map', href: '/live-flights', icon: Globe },
    ],
    [
      { label: 'Logbook', href: '/logbook', icon: NotebookText },
      { label: 'My aircraft', href: '/my-aircraft', icon: Plane },
      { label: 'Finances', href: '/my-finances', icon: CircleDollarSign },
      { label: 'Bush Tracker', href: '/download', icon: Download },
    ],
    [
      { label: 'Bush Divers HQ', href: '/bushdivers-hq', icon: Landmark },
      { label: 'Community jobs', href: '/community', icon: Users },
    ],
  ]

  if (user.is_admin) {
    groups.push([
      {
        label: 'Admin',
        href: '/admin/dashboard',
        icon: Settings,
        activeFor: ['/admin'],
      },
    ])
  }

  return groups
}

export function isActive(item: NavItem, url: string): boolean {
  if (item.href === null) return false
  const path = url.split('?')[0]
  return (item.activeFor ?? [item.href]).some(
    (prefix) => path === prefix || path.startsWith(`${prefix}/`)
  )
}

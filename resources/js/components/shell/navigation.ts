import {
  airport,
  community,
  dashboard,
  dispatch,
  download,
  hq,
  logbook,
  tours,
} from '@/routes'
import admin from '@/routes/admin'
import aircraft from '@/routes/aircraft'
import crew from '@/routes/crew'
import flights from '@/routes/flights'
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
      { label: 'Home', href: dashboard.url(), icon: House },
      { label: 'Dispatch', href: dispatch.url(), icon: Send },
      {
        label: 'Find contracts',
        href: airport.url(user.location?.identifier),
        icon: Map,
        activeFor: [airport.url()],
      },
      // Trips aren't built yet; see DESIGN.md.
      { label: 'Plan a trip', href: null, icon: Route },
      { label: 'Tours', href: tours.url(), icon: Flag },
      { label: 'Live map', href: flights.map.url(), icon: Globe },
    ],
    [
      { label: 'Logbook', href: logbook.url(), icon: NotebookText },
      { label: 'My aircraft', href: aircraft.mine.url(), icon: Plane },
      { label: 'Finances', href: crew.finances.url(), icon: CircleDollarSign },
      { label: 'Bush Tracker', href: download.url(), icon: Download },
    ],
    [
      { label: 'Bush Divers HQ', href: hq.url(), icon: Landmark },
      { label: 'Community jobs', href: community.url(), icon: Users },
    ],
  ]

  if (user.is_admin) {
    groups.push([
      {
        label: 'Admin',
        href: admin.dashboard.url(),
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

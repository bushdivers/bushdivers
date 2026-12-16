import { isStaff } from '@/components/admin/adminNav'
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
import trips from '@/routes/trips'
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
  /**
   * Inertia prefetching. Only for pages whose loading doesn't change data,
   * because prefetching runs the controller. `hover` for light pages,
   * `click` (mouse-down) for heavy ones; leave unset for none.
   */
  prefetch?: 'hover' | 'click'
  /** A count shown after the label, e.g. trips being flown. */
  badge?: number
}

/** Sidebar groups, in order: Fly, You, Community, then Admin for staff. */
export function navigationGroups(user: AuthUser, activeTrips = 0): NavItem[][] {
  const groups: NavItem[][] = [
    [
      { label: 'Home', href: dashboard.url(), icon: House, prefetch: 'hover' },
      {
        label: 'Dispatch',
        href: dispatch.url(),
        icon: Send,
        prefetch: 'click',
      },
      {
        label: 'Find contracts',
        href: airport.url(user.location?.identifier),
        icon: Map,
        activeFor: [airport.url()],
        prefetch: 'click',
      },
      {
        label: 'Plan a trip',
        href: trips.index.url(),
        icon: Route,
        prefetch: 'hover',
        badge: activeTrips || undefined,
      },
      { label: 'Tours', href: tours.url(), icon: Flag, prefetch: 'hover' },
      {
        label: 'Live map',
        href: flights.map.url(),
        icon: Globe,
        prefetch: 'click',
      },
    ],
    [
      {
        label: 'Logbook',
        href: logbook.url(),
        icon: NotebookText,
        prefetch: 'hover',
      },
      {
        label: 'My aircraft',
        href: aircraft.mine.url(),
        icon: Plane,
        prefetch: 'hover',
      },
      {
        label: 'Finances',
        href: crew.finances.url(),
        icon: CircleDollarSign,
        prefetch: 'hover',
      },
      {
        label: 'Bush Tracker',
        href: download.url(),
        icon: Download /* a file download: no prefetch */,
      },
    ],
    [
      {
        label: 'Bush Divers HQ',
        href: hq.url(),
        icon: Landmark,
        prefetch: 'hover',
      },
      {
        label: 'Community jobs',
        href: community.url(),
        icon: Users,
        prefetch: 'hover',
      },
    ],
  ]

  if (isStaff(user)) {
    groups.push([
      {
        label: 'Admin',
        href: admin.dashboard.url(),
        icon: Settings,
        activeFor: ['/admin'],
        prefetch: 'hover',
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

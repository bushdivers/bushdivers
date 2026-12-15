/** Props and helpers shared by the pilot profile and the edit page. */

export interface PilotRank {
  id: number
  name: string
  image: string
}

/** What anyone signed in sees, even when the profile is private. */
export interface PilotSummary {
  id: number
  pilotId: string
  name: string
  rank: PilotRank | null
}

export interface Pilot extends PilotSummary {
  location: { icao: string; name: string } | null
  memberSince: string | null
  bio: string | null
  country: string | null
  simulator: string | null
  discord: string | null
  msfs: string | null
  volanta: string | null
  profilePublic: boolean
  /** Only on the pilot's own profile. */
  email: string | null
}

export interface PilotStats {
  flights: number
  minutes: number
  points: number
  distance: number
  averageLanding: number | null
}

export interface RankStep {
  id: number
  name: string
  image: string
  hours: number
  points: number
}

export interface Award {
  id: number
  name: string
  image: string
  description: string | null
  earned: boolean
  earnedAt: string | null
  progress: { current: number; target: number } | null
}

export interface RecentFlight {
  id: string
  from: string | null
  to: string | null
  type: string | null
  submittedAt: string | null
}

/** Up to two initials from a name: `Russ W` → `RW`. */
export function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('')
}

export interface Requirement {
  current: number
  target: number
  left: number
}

export interface RankProgress {
  next: RankStep
  hours: Requirement
  points: Requirement
  /** Both are needed, so the further-off one sets the percentage. */
  percent: number
}

function requirement(current: number, target: number): Requirement {
  return { current, target, left: Math.max(0, target - current) }
}

/**
 * How far the pilot is towards the rank after `rankId`, or null at the top.
 * Hours are whole hours from the pilot's flight minutes, as the server
 * counts them.
 */
export function rankProgress(
  ranks: RankStep[],
  rankId: number | null,
  minutes: number,
  points: number
): RankProgress | null {
  const index = ranks.findIndex((r) => r.id === rankId)
  const next = ranks[index + 1]
  if (index < 0 || !next) return null

  const hours = requirement(Math.floor(minutes / 60), next.hours)
  const pts = requirement(points, next.points)
  const share = (r: Requirement) =>
    r.target <= 0 ? 1 : Math.min(1, r.current / r.target)

  return {
    next,
    hours,
    points: pts,
    percent: Math.floor(Math.min(share(hours), share(pts)) * 100),
  }
}

export type AwardFilter = 'earned' | 'progress' | 'all'

/** In progress: not earned yet, but counted from the pilot's career. */
export function filterAwards(awards: Award[], filter: AwardFilter): Award[] {
  if (filter === 'earned') return awards.filter((a) => a.earned)
  if (filter === 'progress')
    return awards.filter((a) => !a.earned && a.progress !== null)
  return awards
}

/**
 * The name other members see: first name and the first letter of the
 * second (`Russell West` → `Russell W`), as the server's `private_name`.
 */
export function displayName(name: string): string {
  const parts = name.trim().split(' ')
  return parts.length >= 2 ? `${parts[0]} ${parts[1].charAt(0)}` : name.trim()
}

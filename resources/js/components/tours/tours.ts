/**
 * Types and helpers for the Tours pages. A tour is a start airport and its
 * checkpoints; leg N is the hop to checkpoint N. Figures come from the
 * server (`DescribeTour`); these helpers only filter and label.
 */

export type Difficulty = 'Easy' | 'Medium' | 'Hard' | 'Expert'

export interface TourSummary {
  id: number
  title: string
  description: string
  region: string | null
  difficulty: Difficulty | null
  tags: string[]
  /** ICAO of every stop, start first. */
  airports: string[]
  legs: number
  /** Nautical miles, start to last checkpoint. */
  distance: number
  pilots: number
  completedBy: number
  /** The pilot's own progress; null until they join. */
  mine: { done: number; completed: boolean } | null
}

export interface TourStop {
  icao: string
  name: string
  lat: number
  lon: number
  /** Longest runway, feet. */
  runway: number | null
  surface: string | null
  altitude: number | null
  /** From the stop before, nm; null for the start. */
  distance: number | null
}

export interface TourPilot {
  rank: number
  pilotId: string
  name: string
  done: number
  lastLeg: string | null
  completed: boolean
  isMe: boolean
}

export interface MyTour {
  done: number
  /** Leg number (from 1) to fly next; null once every leg is flown. */
  nextLeg: number | null
  rank: number
  joinedAt: string
}

export type Joined = 'all' | 'joined' | 'not-joined'

export interface TourFilters {
  joined: Joined
  region: string | null
  difficulty: Difficulty | null
  search: string
}

export const emptyFilters = (): TourFilters => ({
  joined: 'all',
  region: null,
  difficulty: null,
  search: '',
})

export const DIFFICULTIES: Difficulty[] = ['Easy', 'Medium', 'Hard', 'Expert']

/** Tours matching every filter; search looks at title, region and airports. */
export function filterTours(
  tours: TourSummary[],
  f: TourFilters
): TourSummary[] {
  const q = f.search.trim().toLowerCase()
  return tours.filter(
    (t) =>
      (f.joined === 'all' || (f.joined === 'joined') === (t.mine !== null)) &&
      (f.region === null || t.region === f.region) &&
      (f.difficulty === null || t.difficulty === f.difficulty) &&
      (q === '' ||
        t.title.toLowerCase().includes(q) ||
        (t.region ?? '').toLowerCase().includes(q) ||
        t.airports.some((a) => a.toLowerCase().includes(q)))
  )
}

/** Header colour for a tour's card: one of six fixed tokens, by id. */
export const bannerColour = (id: number) => `var(--tour-${(id % 6) + 1})`

/** Badge classes for a difficulty, always shown with its name. */
export const difficultyClass: Record<Difficulty, string> = {
  Easy: 'bg-good-soft text-good',
  Medium: 'bg-info-soft text-info',
  Hard: 'bg-warn-soft text-warn',
  Expert: 'bg-danger-soft text-danger',
}

export type LegState = 'flown' | 'next' | 'to-fly'

/**
 * Where leg `n` (from 1) stands for a pilot who has flown `done` legs. A
 * pilot who hasn't joined has no next leg: everything is still to fly.
 */
export function legState(n: number, done: number | null): LegState {
  if (done === null) return 'to-fly'
  if (n <= done) return 'flown'
  return n === done + 1 ? 'next' : 'to-fly'
}

import { describe, expect, it } from 'vitest'

import {
  type Award,
  type RankStep,
  displayName,
  filterAwards,
  initials,
  rankProgress,
} from './profile'

const ranks: RankStep[] = [
  { id: 1, name: 'Cadet', image: '', hours: 0, points: 0 },
  { id: 2, name: 'Second Officer', image: '', hours: 25, points: 500 },
  { id: 3, name: 'First Officer', image: '', hours: 150, points: 2500 },
]

describe('initials', () => {
  it('takes the first letter of up to two words', () => {
    expect(initials('Russ W')).toBe('RW')
    expect(initials('  maverick ')).toBe('M')
    expect(initials('Anne Marie Smith')).toBe('AM')
  })
})

describe('displayName', () => {
  it('shortens the second name to its first letter', () => {
    expect(displayName('Russell West')).toBe('Russell W')
    expect(displayName('Maverick')).toBe('Maverick')
  })
})

describe('rankProgress', () => {
  it('measures both requirements and takes the further-off one', () => {
    // 20 h 59 min counts as 20 h; 450 of 500 points.
    const p = rankProgress(ranks, 1, 20 * 60 + 59, 450)
    expect(p?.next.name).toBe('Second Officer')
    expect(p?.hours).toEqual({ current: 20, target: 25, left: 5 })
    expect(p?.points).toEqual({ current: 450, target: 500, left: 50 })
    expect(p?.percent).toBe(80)
  })

  it('caps a requirement that is already met', () => {
    const p = rankProgress(ranks, 1, 30 * 60, 250)
    expect(p?.hours.left).toBe(0)
    expect(p?.percent).toBe(50)
  })

  it('is null at the top rank or an unknown rank', () => {
    expect(rankProgress(ranks, 3, 0, 0)).toBeNull()
    expect(rankProgress(ranks, null, 0, 0)).toBeNull()
  })
})

describe('filterAwards', () => {
  const award = (id: number, earned: boolean, measured: boolean): Award => ({
    id,
    name: `Award ${id}`,
    image: '',
    description: null,
    earned,
    earnedAt: null,
    progress: measured ? { current: 1, target: 2 } : null,
  })
  const awards = [
    award(1, true, true),
    award(2, false, true),
    award(3, false, false),
  ]

  it('splits earned from in progress, leaving unmeasured awards to All', () => {
    expect(filterAwards(awards, 'earned').map((a) => a.id)).toEqual([1])
    expect(filterAwards(awards, 'progress').map((a) => a.id)).toEqual([2])
    expect(filterAwards(awards, 'all')).toHaveLength(3)
  })
})

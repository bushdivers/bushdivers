import { describe, expect, it } from 'vitest'

import {
  type TourSummary,
  bannerColour,
  emptyFilters,
  filterTours,
  legState,
} from './tours'

const tour = (over: Partial<TourSummary>): TourSummary => ({
  id: 1,
  title: 'Papua New Guinea',
  description: '',
  region: 'Oceania',
  difficulty: 'Hard',
  tags: [],
  airports: ['AYPY', 'AYMH'],
  legs: 1,
  distance: 100,
  pilots: 0,
  completedBy: 0,
  mine: null,
  ...over,
})

const png = tour({ id: 1, mine: { done: 2, completed: false } })
const alaska = tour({
  id: 2,
  title: 'Alaska Bush Run',
  region: 'North America',
  difficulty: 'Medium',
  airports: ['PANC', 'PAOM'],
})

describe('filterTours', () => {
  it('splits joined from not joined', () => {
    const f = emptyFilters()
    expect(filterTours([png, alaska], { ...f, joined: 'joined' })).toEqual([
      png,
    ])
    expect(filterTours([png, alaska], { ...f, joined: 'not-joined' })).toEqual([
      alaska,
    ])
  })

  it('filters by region and difficulty', () => {
    const f = emptyFilters()
    expect(
      filterTours([png, alaska], { ...f, region: 'North America' })
    ).toEqual([alaska])
    expect(filterTours([png, alaska], { ...f, difficulty: 'Hard' })).toEqual([
      png,
    ])
  })

  it('searches title, region and airports', () => {
    const f = emptyFilters()
    expect(filterTours([png, alaska], { ...f, search: 'alaska' })).toEqual([
      alaska,
    ])
    expect(filterTours([png, alaska], { ...f, search: ' oceania ' })).toEqual([
      png,
    ])
    expect(filterTours([png, alaska], { ...f, search: 'paom' })).toEqual([
      alaska,
    ])
  })
})

describe('legState', () => {
  it('marks legs flown, next and still to fly', () => {
    expect([1, 2, 3, 4].map((n) => legState(n, 2))).toEqual([
      'flown',
      'flown',
      'next',
      'to-fly',
    ])
  })

  it('has no next leg before joining', () => {
    expect(legState(1, null)).toBe('to-fly')
  })

  it('has no next leg once every leg is flown', () => {
    expect([1, 2].map((n) => legState(n, 2))).toEqual(['flown', 'flown'])
  })
})

describe('bannerColour', () => {
  it('cycles through the six tour tokens', () => {
    expect(bannerColour(1)).toBe('var(--tour-2)')
    expect(bannerColour(6)).toBe('var(--tour-1)')
  })
})

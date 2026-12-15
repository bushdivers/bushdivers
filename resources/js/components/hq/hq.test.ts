import { describe, expect, it } from 'vitest'

import {
  type FleetStatus,
  filterCounts,
  healthSentence,
  matchesFilter,
  monthName,
  wind,
} from './hq'

const ac = (status: FleetStatus) => ({ status })

describe('fleet filters', () => {
  it('groups dispatched and flying as in use', () => {
    expect(matchesFilter(ac('flying'), 'inUse')).toBe(true)
    expect(matchesFilter(ac('dispatched'), 'inUse')).toBe(true)
    expect(matchesFilter(ac('available'), 'inUse')).toBe(false)
    expect(matchesFilter(ac('maintenance'), 'all')).toBe(true)
  })

  it('counts each filter', () => {
    const fleet = [
      'available',
      'available',
      'flying',
      'dispatched',
      'maintenance',
    ].map((s) => ac(s as FleetStatus))
    expect(filterCounts(fleet)).toEqual({
      all: 5,
      available: 2,
      inUse: 2,
      maintenance: 1,
    })
  })
})

describe('monthName', () => {
  it('names a month', () => {
    expect(monthName('2026-12')).toBe('Dec')
    expect(monthName('2026-01', true)).toBe('January')
    expect(monthName('nope')).toBe('—')
  })
})

describe('healthSentence', () => {
  it('says how long cash lasts and how last month went', () => {
    expect(
      healthSentence({
        status: 'healthy',
        monthsCovered: 10.6,
        lastMonthNet: 500,
      })
    ).toBe(
      'Cash covers about 11 months of costs, and income beat costs last month.'
    )
    expect(
      healthSentence({ status: 'watch', monthsCovered: 1, lastMonthNet: -5 })
    ).toBe(
      'Cash covers about 1 month of costs, and costs beat income last month.'
    )
    expect(
      healthSentence({ status: 'watch', monthsCovered: 7, lastMonthNet: 0 })
    ).toBe('Cash covers about 7 months of costs, and last month broke even.')
    expect(
      healthSentence({
        status: 'healthy',
        monthsCovered: null,
        lastMonthNet: null,
      })
    ).toBe('No costs recorded yet.')
  })
})

describe('wind', () => {
  it('formats direction, speed and gusts', () => {
    const w = {
      tempC: 20,
      windDegrees: 80,
      windKts: 9,
      gustKts: null,
      flightCategory: 'VFR',
    }
    expect(wind(w)).toBe('080/09')
    expect(wind({ ...w, gustKts: 18 })).toBe('080/09G18')
    expect(wind({ ...w, windDegrees: null })).toBe('VRB/09')
    expect(wind({ ...w, windKts: 0 })).toBe('Calm')
    expect(wind({ ...w, windKts: null })).toBeNull()
  })
})

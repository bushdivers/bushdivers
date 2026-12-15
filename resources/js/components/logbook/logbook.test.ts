import { describe, expect, it } from 'vitest'

import {
  type LogbookMonth,
  type LogbookRow,
  bandBadge,
  bankText,
  groupByMonth,
  monthKey,
  monthLabel,
  pitchText,
  routeWidth,
  scalePosition,
  shortDay,
} from './logbook'

describe('logbook helpers', () => {
  it('places a touchdown rate on the 0–1,000 fpm scale', () => {
    expect(scalePosition(0)).toBe(0)
    expect(scalePosition(250)).toBe(25)
    expect(scalePosition(1845)).toBe(100)
    expect(scalePosition(-50)).toBe(0)
  })

  it('reads the sim pitch sign as nose up when negative', () => {
    expect(pitchText(-6.87)).toBe('6.9° nose up')
    expect(pitchText(16.5)).toBe('16.5° nose down')
    expect(pitchText(0.01)).toBe('level')
    expect(pitchText(null)).toBe('—')
  })

  it('shows bank as a size only', () => {
    expect(bankText(-62.8)).toBe('62.8°')
    expect(bankText(null)).toBe('—')
  })

  it('colours each band by status', () => {
    expect(bandBadge('Butter')).toContain('text-good')
    expect(bandBadge('Hard')).toContain('text-danger')
  })
})

describe('logbook list helpers', () => {
  const row = (id: string, submittedAt: string): LogbookRow => ({
    id,
    submittedAt,
    inReview: false,
    departure: { icao: 'AYMR', name: 'Moro' },
    arrival: { icao: 'AYPY', name: 'Jacksons' },
    aircraft: null,
    tour: null,
    flightTime: 30,
    distance: 40,
    landingRate: null,
    landingBand: null,
    score: 5,
    pay: 300,
  })
  const month = (key: string): LogbookMonth => ({
    month: key,
    flights: 9,
    minutes: 0,
    pay: 0,
  })

  it('labels months and days in UTC', () => {
    expect(monthLabel('2025-07')).toBe('July 2025')
    expect(shortDay('2025-07-02T23:30:00Z')).toBe('Jul 02')
    expect(monthKey('2025-06-30T23:59:00Z')).toBe('2025-06')
  })

  it('groups loaded rows under their months, leaving out months not loaded yet', () => {
    const groups = groupByMonth(
      [row('a', '2025-07-02T10:00:00Z'), row('b', '2025-06-26T10:00:00Z')],
      [month('2025-07'), month('2025-06'), month('2024-07')]
    )
    expect(groups.map((g) => [g.month.month, g.rows.map((r) => r.id)])).toEqual(
      [
        ['2025-07', ['a']],
        ['2025-06', ['b']],
      ]
    )
  })
})

describe('routeWidth', () => {
  it('scales from 2px once to 7px for the busiest route', () => {
    expect(routeWidth(1, 1)).toBe(2)
    expect(routeWidth(1, 9)).toBe(2)
    expect(routeWidth(5, 9)).toBe(4.5)
    expect(routeWidth(9, 9)).toBe(7)
  })
})

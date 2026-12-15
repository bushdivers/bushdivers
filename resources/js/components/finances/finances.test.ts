import { describe, expect, it } from 'vitest'

import { chartGeometry, lastDays, niceScale, repaidShare } from './finances'

const day = (date: string, balance: number) => ({ date, balance })

describe('niceScale', () => {
  it('rounds the range out to about four round steps', () => {
    expect(niceScale(62_000, 88_469)).toEqual({
      min: 60_000,
      max: 90_000,
      step: 10_000,
    })
    expect(niceScale(0, 950)).toEqual({ min: 0, max: 1000, step: 250 })
  })

  it('handles a flat or negative balance', () => {
    expect(niceScale(500, 500)).toEqual({ min: 400, max: 600, step: 200 })
    expect(niceScale(-300, 200)).toEqual({ min: -400, max: 200, step: 200 })
    expect(niceScale(0, 0)).toEqual({ min: 0, max: 250, step: 250 })
  })
})

describe('chartGeometry', () => {
  it('spreads the days across the width, oldest left, with gridlines', () => {
    const { points, gridlines } = chartGeometry(
      [day('2026-12-13', 0), day('2026-12-14', 500), day('2026-12-15', 1000)],
      600,
      100
    )
    expect(points).toEqual([
      [0, 100],
      [300, 50],
      [600, 0],
    ])
    expect(gridlines.map((g) => g.value)).toEqual([0, 250, 500, 750, 1000])
    expect(gridlines[0].y).toBe(100)
  })

  it('draws nothing without data', () => {
    expect(chartGeometry([], 600, 100)).toEqual({ points: [], gridlines: [] })
  })
})

describe('lastDays', () => {
  it('takes the newest days', () => {
    const series = [day('a', 1), day('b', 2), day('c', 3)]
    expect(lastDays(series, 2).map((d) => d.date)).toEqual(['b', 'c'])
    expect(lastDays(series, 30)).toHaveLength(3)
  })
})

describe('repaidShare', () => {
  it('is the share of what was borrowed that is paid back', () => {
    expect(repaidShare({ borrowed: 60_000, owed: 45_000 })).toBe(0.25)
  })

  it('stays between 0 and 1, even with late fees on top', () => {
    expect(repaidShare({ borrowed: 1000, owed: 1100 })).toBe(0)
    expect(repaidShare({ borrowed: 0, owed: 0 })).toBe(0)
  })
})

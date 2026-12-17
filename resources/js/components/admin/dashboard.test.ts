import { describe, expect, it } from 'vitest'

import { axisMax, change, periodLabel } from './dashboard'

describe('change', () => {
  it('compares with the period before', () => {
    expect(change(1284, 1178)).toBe('+9%')
    expect(change(90, 100)).toBe('−10%')
    expect(change(100, 100)).toBe('±0%')
  })

  it('has nothing to say without an earlier period', () => {
    expect(change(5, 0)).toBeNull()
  })
})

describe('axisMax', () => {
  it('rounds up to a tidy number', () => {
    expect(axisMax([0, 0])).toBe(10)
    expect(axisMax([3, 7])).toBe(10)
    expect(axisMax([44, 58])).toBe(60)
    expect(axisMax([61])).toBe(65)
    expect(axisMax([140])).toBe(150)
  })

  it('names the period', () => {
    expect(periodLabel(7)).toBe('7 days')
    expect(periodLabel(90)).toBe('3 months')
  })
})

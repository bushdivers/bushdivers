import { describe, expect, it } from 'vitest'

import { hhmm, lb, money, nm } from './format'

describe('format', () => {
  it('formats weights with thousands separators', () => {
    expect(lb(2050)).toBe('2,050 lb')
    expect(lb('120.4')).toBe('120 lb')
  })

  it('formats distances in nautical miles', () => {
    expect(nm(168)).toBe('168 nm')
  })

  it('formats money in whole dollars, with the sign before the symbol', () => {
    expect(money(4920)).toBe('$4,920')
    expect(money(88469.4)).toBe('$88,469')
    expect(money(-310)).toBe('-$310')
  })

  it('formats minutes as h:mm', () => {
    expect(hhmm(61)).toBe('1:01')
    expect(hhmm(5)).toBe('0:05')
  })

  it('shows a dash for missing values', () => {
    expect(lb(null)).toBe('—')
    expect(money(undefined)).toBe('—')
    expect(nm('abc')).toBe('—')
  })
})

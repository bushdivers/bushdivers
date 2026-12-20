import { describe, expect, it } from 'vitest'

import {
  cents,
  count,
  dayDate,
  dayMonth,
  daysAgo,
  deg,
  elapsed,
  fpm,
  ft,
  gal,
  hhmm,
  hours,
  kt,
  lb,
  money,
  monthKey,
  monthLabel,
  monthName,
  monthYear,
  nm,
  perGallon,
  percent,
  shortDate,
  timeLeft,
  zulu,
} from './format'

describe('format', () => {
  it('formats weights with thousands separators', () => {
    expect(lb(2050)).toBe('2,050 lb')
    expect(lb('120.4')).toBe('120 lb')
  })

  it('formats distances in nautical miles', () => {
    expect(nm(168)).toBe('168 nm')
  })

  it('formats counts with thousands separators', () => {
    expect(count(12480)).toBe('12,480')
    expect(count('7')).toBe('7')
  })

  it('formats a day and month in UTC', () => {
    expect(dayMonth('2026-12-14T23:30:00+00:00')).toBe('14 Dec')
    expect(dayMonth(null)).toBe('—')
  })

  it('formats a month and year in UTC', () => {
    expect(monthYear('2021-03-31T23:30:00+00:00')).toBe('Mar 2021')
    expect(monthYear(null)).toBe('—')
  })

  it('keys and names months in UTC', () => {
    expect(monthKey('2025-06-30T23:59:00Z')).toBe('2025-06')
    expect(monthKey(new Date('2026-12-01T00:30:00Z'))).toBe('2026-12')
    expect(monthKey(null)).toBe('')
    expect(monthName('2026-12')).toBe('Dec')
    expect(monthName('2026-01', true)).toBe('January')
    expect(monthName('nope')).toBe('—')
    expect(monthLabel('2025-07')).toBe('July 2025')
    expect(monthLabel('nope')).toBe('—')
  })

  it('formats a fraction as a percentage', () => {
    expect(percent(0.42)).toBe('42%')
    expect(percent(0.065, 1)).toBe('6.5%')
    expect(percent('0.1')).toBe('10%')
    expect(percent(null)).toBe('—')
  })

  it('formats ledger money to the cent, signed when asked', () => {
    expect(cents(1506)).toBe('$1,506.00')
    expect(cents(-123.3)).toBe('-$123.30')
    expect(cents(1506, true)).toBe('+$1,506.00')
    expect(cents(0, true)).toBe('$0.00')
    expect(cents(null)).toBe('—')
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

  it('formats flight data', () => {
    expect(ft(9500)).toBe('9,500 ft')
    expect(kt('142.4')).toBe('142 kt')
    expect(fpm(800)).toBe('+800 fpm')
    expect(fpm(-612.6)).toBe('-613 fpm')
    expect(fpm(0)).toBe('0 fpm')
    expect(deg(5)).toBe('005°')
    expect(deg(360)).toBe('000°')
  })

  it('formats times in Zulu and time elapsed', () => {
    expect(zulu('2026-12-14T14:52:30+00:00')).toBe('14:52Z')
    expect(zulu(null)).toBe('—')
    const now = new Date('2026-12-14T14:10:00Z')
    expect(elapsed('2026-12-14T14:09:40Z', now)).toBe('just now')
    expect(elapsed('2026-12-14T13:12:00Z', now)).toBe('58 min ago')
    expect(elapsed('2026-12-14T12:05:00Z', now)).toBe('2 h 5 min ago')
    expect(elapsed('2026-12-14T12:10:00Z', now)).toBe('2 h ago')
  })

  it('shows a dash for missing values', () => {
    expect(lb(null)).toBe('—')
    expect(money(undefined)).toBe('—')
    expect(nm('abc')).toBe('—')
  })

  it('describes how many calendar days ago a date was', () => {
    const now = new Date(2026, 11, 13, 9, 0)
    expect(daysAgo(new Date(2026, 11, 13, 1, 0), now)).toBe('today')
    expect(daysAgo(new Date(2026, 11, 12, 23, 0), now)).toBe('yesterday')
    expect(daysAgo(new Date(2026, 11, 10, 12, 0), now)).toBe('3 days ago')
    expect(daysAgo('not a date', now)).toBe('—')
  })

  it('describes the time left before a deadline', () => {
    const now = new Date(Date.UTC(2026, 11, 14, 12, 0))
    const later = (minutes: number) =>
      new Date(now.getTime() + minutes * 60_000)
    expect(timeLeft(later(40), now)).toBe('40 min left')
    expect(timeLeft(later(5 * 60 + 10), now)).toBe('5 h left')
    expect(timeLeft(later(30 * 60), now)).toBe('1 day left')
    expect(timeLeft(later(8 * 24 * 60 + 1), now)).toBe('8 days left')
    expect(timeLeft(later(-1), now)).toBe('Expired')
    expect(timeLeft(null, now)).toBe('—')
  })

  it('formats fuel prices and volumes', () => {
    expect(perGallon('6.85')).toBe('$6.85/gal')
    expect(perGallon(4)).toBe('$4.00/gal')
    expect(gal(1371)).toBe('1,371 gal')
    expect(perGallon(null)).toBe('—')
  })

  it('formats a calendar date in UTC', () => {
    expect(dayDate('2025-07-02T23:52:00Z')).toBe('Wed 2 Jul 2025')
    expect(dayDate(null)).toBe('—')
  })

  it('formats minutes as hours to a tenth', () => {
    expect(hours(61422)).toBe('1,023.7 h')
    expect(hours(0)).toBe('0.0 h')
    expect(hours(null)).toBe('—')
  })

  it('formats a date without the weekday', () => {
    expect(shortDate('2026-08-13T10:00:00Z')).toBe('13 Aug 2026')
    expect(shortDate(null)).toBe('—')
  })
})

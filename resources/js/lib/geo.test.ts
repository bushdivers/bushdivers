import { describe, expect, it } from 'vitest'

import { bearing, destination, distance, rangeRing } from './geo'

describe('geo', () => {
  const jacksons = { lat: '-9.44028', lon: '147.21861' }

  it('gives the initial bearing between two points', () => {
    expect(bearing({ lat: 0, lon: 0 }, { lat: 1, lon: 0 })).toBe(0)
    expect(bearing({ lat: 0, lon: 0 }, { lat: 0, lon: 1 })).toBe(90)
    expect(bearing({ lat: 0, lon: 0 }, { lat: 0, lon: -1 })).toBe(270)
    // Jacksons (AYPY) to Girua (AYGR): north-east.
    expect(bearing(jacksons, { lat: -8.80886, lon: 148.3065 })).toBe(60)
  })

  it('gives the great-circle distance in nautical miles', () => {
    // One degree of latitude is 60 nm.
    expect(distance({ lat: 0, lon: 0 }, { lat: 1, lon: 0 })).toBe(60)
    expect(distance(jacksons, jacksons)).toBe(0)
    // Jacksons (AYPY) to Girua (AYGR).
    expect(distance(jacksons, { lat: -8.80886, lon: 148.3065 })).toBe(75)
  })

  it('finds the point a distance away on a bearing', () => {
    // 60 nm due north is about one degree of latitude.
    const [lon, lat] = destination({ lat: 0, lon: 0 }, 60, 0)
    expect(lon).toBeCloseTo(0, 6)
    expect(lat).toBeCloseTo(1, 2)
  })

  it('draws a closed ring at the given radius', () => {
    const ring = rangeRing(jacksons, 100, 8)
    expect(ring).toHaveLength(9)
    expect(ring[8]).toEqual(ring[0])
    // North point is ~100/60 degrees above the centre; east is due east.
    expect(ring[0]![1]).toBeCloseTo(-9.44028 + 100 / 60, 1)
    expect(bearing(jacksons, { lon: ring[2]![0], lat: ring[2]![1] })).toBe(90)
  })
})

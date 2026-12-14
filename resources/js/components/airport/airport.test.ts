import { describe, expect, it } from 'vitest'

import {
  type AirportInfo,
  type Metar,
  cloudsText,
  fuelOffers,
  humidity,
  qnh,
  runwaySurface,
  visibilityText,
  windText,
} from './airport'

const airport = (overrides: Partial<AirportInfo>) =>
  ({
    is_hub: false,
    avgas_qty: 0,
    avgas_price: '6.85',
    jetfuel_qty: 0,
    jetfuel_price: '3.97',
    ...overrides,
  }) as AirportInfo

describe('airport helpers', () => {
  it('names runway surfaces', () => {
    expect(runwaySurface('A')).toBe('Asphalt')
    expect(runwaySurface('GR')).toBe('Gravel')
    expect(runwaySurface(null)).toBe('Unknown surface')
  })

  it('lists the fuel on sale, unlimited at hubs', () => {
    expect(fuelOffers(airport({ avgas_qty: 633 }))).toEqual([
      { label: '100LL', price: '6.85', stock: 633 },
    ])
    expect(fuelOffers(airport({ is_hub: true, avgas_qty: null }))).toEqual([
      { label: '100LL', price: '6.85', stock: null },
      { label: 'Jet A', price: '3.97', stock: null },
    ])
    expect(fuelOffers(airport({}))).toEqual([])
  })

  it('reads a decoded METAR', () => {
    const metar: Metar = {
      icao: 'AYPY',
      wind: { degrees: 90, speed: { kts: 8 }, gust: { kts: 15 } },
      visibility: { miles: '10' },
      barometer: { mb: 1011, hg: 29.85 },
      humidity: { percent: 74 },
      clouds: [
        { code: 'FEW', feet: 4500 },
        { code: 'BKN', feet: 12000 },
      ],
    }
    expect(windText(metar)).toBe('090° 8 kt G15')
    expect(visibilityText(metar)).toBe('10 mi')
    expect(qnh(metar)).toBe(1011)
    expect(humidity(metar)).toBe(74)
    expect(cloudsText(metar)).toBe('FEW 045 · BKN 120')
  })

  it('copes with calm, missing and older field names', () => {
    expect(
      windText({ icao: 'X', wind: { degrees: 0, speed: { kts: 0 } } })
    ).toBe('Calm')
    expect(windText({ icao: 'X' })).toBe('—')
    expect(qnh({ icao: 'X', pressure: { mb: 1009 } })).toBe(1009)
    expect(humidity({ icao: 'X', humidity: 60 })).toBe(60)
    expect(cloudsText({ icao: 'X', clouds: [] })).toBe('Clear')
  })
})

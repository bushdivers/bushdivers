import { describe, expect, it } from 'vitest'

import { delivered, pilotId, userIdFromPilotId } from './missions'

describe('delivered', () => {
  it('is the share of the load already moved', () => {
    expect(delivered({ qty: 1000, remaining: 250 })).toBe(75)
    expect(delivered({ qty: 1000, remaining: 1000 })).toBe(0)
  })
  it('stays between 0 and 100', () => {
    expect(delivered({ qty: 100, remaining: -20 })).toBe(100)
    expect(delivered({ qty: 100, remaining: 150 })).toBe(0)
    expect(delivered({ qty: 0, remaining: 0 })).toBe(0)
  })
})

describe('pilot ids', () => {
  it('pads user ids', () => {
    expect(pilotId(42)).toBe('BDV0042')
    expect(pilotId(12345)).toBe('BDV12345')
    expect(pilotId(null)).toBe('')
  })
  it('reads a pilot id or a bare number', () => {
    expect(userIdFromPilotId('BDV0042')).toBe(42)
    expect(userIdFromPilotId(' bdv42 ')).toBe(42)
    expect(userIdFromPilotId('42')).toBe(42)
    expect(userIdFromPilotId('BDVX')).toBeNull()
    expect(userIdFromPilotId('')).toBeNull()
  })
})

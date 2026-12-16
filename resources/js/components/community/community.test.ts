import { describe, expect, it } from 'vitest'

import {
  type MissionJob,
  deliveredQty,
  initials,
  missionProgress,
} from './community'

const job = (over: Partial<MissionJob>): MissionJob => ({
  id: 1,
  from: null,
  to: null,
  kind: 'cargo',
  cargo: 'Coffee',
  qty: 1000,
  remaining: 1000,
  completed: false,
  distance: 60,
  ...over,
})

describe('deliveredQty', () => {
  it('is the total less what remains', () => {
    expect(deliveredQty({ qty: 1000, remaining: 250 })).toBe(750)
  })
  it('stays within 0 and the total', () => {
    expect(deliveredQty({ qty: 100, remaining: -20 })).toBe(100)
    expect(deliveredQty({ qty: 100, remaining: 150 })).toBe(0)
  })
})

describe('missionProgress', () => {
  it('counts jobs done and sums cargo and passengers apart', () => {
    const p = missionProgress([
      job({ qty: 1000, remaining: 400 }),
      job({ qty: 500, remaining: 0, completed: true }),
      job({ kind: 'passenger', qty: 6, remaining: 2 }),
    ])
    expect(p).toEqual({
      done: 1,
      total: 3,
      pct: 33,
      cargo: { delivered: 1100, total: 1500 },
      pax: { delivered: 4, total: 6 },
    })
  })

  it('counts a completed job as fully delivered', () => {
    const p = missionProgress([job({ remaining: 300, completed: true })])
    expect(p.cargo.delivered).toBe(1000)
    expect(p.pct).toBe(100)
  })

  it('is empty with no jobs', () => {
    expect(missionProgress([]).pct).toBe(0)
  })
})

describe('initials', () => {
  it('takes the first letter of up to two words', () => {
    expect(initials('Jo Bloggs')).toBe('JB')
    expect(initials('Jo  van Bloggs')).toBe('JV')
    expect(initials('BDV0042')).toBe('B')
  })
})

import { describe, expect, it } from 'vitest'

import {
  type AircraftHealth,
  aircraftStatus,
  annualStatus,
  conditionTone,
  healthNotes,
  next100hr,
  nextOverhaul,
  periodProgress,
  rentalPeriod,
} from './aircraft'

const now = new Date('2026-12-15T12:00:00Z')

const health = (overrides: Partial<AircraftHealth> = {}): AircraftHealth => ({
  condition: 96,
  needsMaintenance: false,
  annual: {
    lastAt: '2026-08-13T00:00:00Z',
    dueAt: '2027-08-13T00:00:00Z',
    overdue: false,
  },
  engines: [
    {
      id: 1,
      number: 1,
      condition: 100,
      minsSince100hr: 612,
      minsSinceTbo: 61422,
      tboMins: 108000,
    },
  ],
  ...overrides,
})

describe('aircraft helpers', () => {
  it('colours condition like Dispatch does', () => {
    expect(conditionTone(96)).toBe('good')
    expect(conditionTone(71)).toBe('warn')
    expect(conditionTone(25)).toBe('danger')
  })

  it('puts a flight ahead of maintenance in the status', () => {
    expect(aircraftStatus('flying', true).label).toBe('In flight')
    expect(aircraftStatus('filed', false).label).toBe('Dispatched')
    expect(aircraftStatus(null, true).label).toBe('Needs maintenance')
    expect(aircraftStatus(null, false).label).toBe('Parked')
  })

  it('finds the engine closest to each check', () => {
    const engines = [
      { ...health().engines[0], minsSince100hr: 600, minsSinceTbo: 1000 },
      {
        ...health().engines[0],
        id: 2,
        minsSince100hr: 5900,
        minsSinceTbo: 107000,
      },
    ]
    expect(next100hr(engines)).toBe(100)
    expect(nextOverhaul(engines)).toBe(1000)
    expect(next100hr([])).toBeNull()
  })

  it('describes a healthy aircraft', () => {
    expect(healthNotes(health(), now)).toEqual([
      { tone: 'good', text: 'Annual inspection done 13 Aug 2026' },
      { tone: 'muted', text: '100-hour check in 89.8 h' },
    ])
  })

  it('warns ahead of the annual and the 100-hour check', () => {
    const notes = healthNotes(
      health({
        annual: {
          lastAt: '2025-12-24T00:00:00Z',
          dueAt: '2026-12-24T00:00:00Z',
          overdue: false,
        },
        engines: [{ ...health().engines[0], minsSince100hr: 5700 }],
      }),
      now
    )
    expect(notes).toEqual([
      { tone: 'warn', text: 'Annual inspection due in 9 days' },
      { tone: 'warn', text: '100-hour check in 5.0 h' },
    ])
  })

  it('puts overdue checks and low condition first', () => {
    const notes = healthNotes(
      health({
        condition: 20,
        annual: {
          lastAt: '2025-01-01T00:00:00Z',
          dueAt: '2026-01-01T00:00:00Z',
          overdue: true,
        },
        engines: [
          {
            ...health().engines[0],
            minsSince100hr: 6100,
            minsSinceTbo: 108000,
          },
        ],
      }),
      now
    )
    expect(notes.map((n) => n.tone)).toEqual([
      'danger',
      'danger',
      'danger',
      'danger',
    ])
    expect(notes[0].text).toMatch(/can only fly empty/)
  })

  it('notes when maintenance starts costing more', () => {
    expect(healthNotes(health({ condition: 65 }), now)[0]).toEqual({
      tone: 'warn',
      text: 'Condition 65%: maintenance costs more below 70%',
    })
  })
})

describe('periodProgress and annualStatus', () => {
  it('measures how far through a period now is, kept within 0–100', () => {
    const start = '2026-12-10T12:00:00Z'
    expect(periodProgress(start, '2026-12-20T12:00:00Z', now)).toBe(50)
    expect(periodProgress(start, '2026-12-12T12:00:00Z', now)).toBe(100)
    expect(
      periodProgress('2026-12-16T12:00:00Z', '2026-12-20T12:00:00Z', now)
    ).toBe(0)
    expect(periodProgress(start, start, now)).toBe(100)
  })

  it('places the annual inspection in its year', () => {
    const annual = {
      lastAt: '2026-06-15T12:00:00Z',
      dueAt: '2026-12-25T12:00:00Z',
      overdue: false,
    }
    const status = annualStatus(annual, now)
    expect(status.days).toBe(10)
    expect(Math.round(status.progress)).toBe(95)
    expect(
      annualStatus({ lastAt: null, dueAt: null, overdue: false }, now)
    ).toEqual({
      progress: 0,
      days: null,
    })
  })
})

describe('rentalPeriod', () => {
  const start = '2026-12-14T12:00:00Z'
  const end = '2026-12-17T12:00:00Z'

  it('is null for rentals without dates', () => {
    expect(rentalPeriod(null, null, now)).toBeNull()
  })

  it('counts whole days left and how much has gone', () => {
    expect(rentalPeriod(start, end, now)).toEqual({
      used: (1 / 3) * 100,
      late: false,
      label: '2 days left',
    })
  })

  it('counts hours on the last day', () => {
    expect(
      rentalPeriod(start, end, new Date('2026-12-17T07:00:00Z'))?.label
    ).toBe('5 h left')
  })

  it('counts started days late', () => {
    expect(rentalPeriod(start, end, new Date('2026-12-18T13:00:00Z'))).toEqual({
      used: 100,
      late: true,
      label: '2 days late',
    })
  })
})

import { describe, expect, it } from 'vitest'

import {
  type Destination,
  hubDestination,
  passengerInitials,
  place,
  ticketFor,
} from './jumpseat'

const moro: Destination = {
  identifier: 'AYMR',
  name: 'Moro',
  location: 'Southern Highlands',
  country: 'PNG',
  isHub: false,
  distance: 301,
  cost: 75.25,
}

describe('ticketFor', () => {
  it('takes the fare from the balance', () => {
    expect(ticketFor(moro, 1000)).toEqual({
      free: false,
      cost: 75.25,
      balanceAfter: 924.75,
      affordable: true,
    })
  })

  it("isn't affordable when the fare is more than the balance", () => {
    expect(ticketFor(moro, 75).affordable).toBe(false)
    expect(ticketFor(moro, 75.25).affordable).toBe(true)
  })

  it('is free hub to hub, even with nothing in the balance', () => {
    const ticket = ticketFor({ ...moro, isHub: true, cost: 0 }, -20)
    expect(ticket.free).toBe(true)
    expect(ticket.affordable).toBe(true)
    expect(ticket.balanceAfter).toBe(-20)
  })
})

describe('hubDestination', () => {
  it('reads the decimal strings the server sends', () => {
    expect(
      hubDestination({
        identifier: 'AYMH',
        name: 'Mount Hagen Kagamuga',
        location: 'Western Highlands',
        country: 'PNG',
        distance: '278.41',
        fare: '0.00',
      })
    ).toMatchObject({ isHub: true, distance: 278.41, cost: 0 })
  })
})

describe('place', () => {
  it('joins the parts that are known', () => {
    expect(place(moro)).toBe('Southern Highlands, PNG')
    expect(place({ location: null, country: 'PNG' })).toBe('PNG')
  })
})

describe('passengerInitials', () => {
  it('prints initials with stops', () => {
    expect(passengerInitials('Russell West')).toBe('R. W.')
    expect(passengerInitials('  ann  ')).toBe('A.')
  })
})

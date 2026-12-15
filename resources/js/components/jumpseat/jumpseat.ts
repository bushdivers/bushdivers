/** An airport the pilot could jumpseat to, with the server's fare. */
export interface Destination {
  identifier: string
  name: string
  location: string | null
  country: string | null
  isHub: boolean
  /** Nautical miles from where the pilot is. */
  distance: number
  /** Dollars, as the server will charge it. Hub to hub is 0. */
  cost: number
}

/** A hub as `ShowJumpseatController` sends it. */
export interface HubProp {
  identifier: string
  name: string
  location: string | null
  country: string | null
  /** Decimal columns arrive as strings. */
  distance: number | string
  fare: number | string | null
}

export function hubDestination(hub: HubProp): Destination {
  return {
    identifier: hub.identifier,
    name: hub.name,
    location: hub.location,
    country: hub.country,
    isHub: true,
    distance: Number(hub.distance),
    cost: Number(hub.fare ?? 0),
  }
}

/** `Western Highlands, PNG`, or whichever half is known. */
export function place(airport: {
  location: string | null
  country: string | null
}): string {
  return [airport.location, airport.country].filter(Boolean).join(', ')
}

export interface Ticket {
  free: boolean
  cost: number
  balanceAfter: number
  affordable: boolean
}

export function ticketFor(destination: Destination, balance: number): Ticket {
  const cost = destination.cost
  return {
    free: cost === 0,
    cost,
    balanceAfter: balance - cost,
    affordable: cost === 0 || cost <= balance,
  }
}

/** The passenger as printed on a ticket: `R. W.`. */
export function passengerInitials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 3)
    .map((part) => `${part[0]!.toUpperCase()}.`)
    .join(' ')
}

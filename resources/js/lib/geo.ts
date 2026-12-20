/** Small geodesy helpers for maps. Distances are in nautical miles. */

export interface LatLon {
  /** Decimal columns arrive as strings. */
  lat: number | string
  lon: number | string
}

const EARTH_RADIUS_NM = 3440.065
const rad = (d: number) => (d * Math.PI) / 180
const degrees = (r: number) => (r * 180) / Math.PI

/** Initial true bearing from one point to another, 0–359. */
export function bearing(from: LatLon, to: LatLon): number {
  const φ1 = rad(Number(from.lat))
  const φ2 = rad(Number(to.lat))
  const Δλ = rad(Number(to.lon) - Number(from.lon))
  const y = Math.sin(Δλ) * Math.cos(φ2)
  const x =
    Math.cos(φ1) * Math.sin(φ2) - Math.sin(φ1) * Math.cos(φ2) * Math.cos(Δλ)
  return (Math.round(degrees(Math.atan2(y, x))) + 360) % 360
}

/** Great-circle distance between two points, in whole nautical miles. */
export function distance(from: LatLon, to: LatLon): number {
  const φ1 = rad(Number(from.lat))
  const φ2 = rad(Number(to.lat))
  const Δφ = φ2 - φ1
  const Δλ = rad(Number(to.lon) - Number(from.lon))
  const h =
    Math.sin(Δφ / 2) ** 2 + Math.cos(φ1) * Math.cos(φ2) * Math.sin(Δλ / 2) ** 2
  return Math.round(2 * EARTH_RADIUS_NM * Math.asin(Math.sqrt(h)))
}

/** The point a distance away on a bearing, as [lon, lat]. */
export function destination(
  from: LatLon,
  distanceNm: number,
  bearingDeg: number
): [number, number] {
  const δ = distanceNm / EARTH_RADIUS_NM
  const θ = rad(bearingDeg)
  const φ1 = rad(Number(from.lat))
  const λ1 = rad(Number(from.lon))
  const φ2 = Math.asin(
    Math.sin(φ1) * Math.cos(δ) + Math.cos(φ1) * Math.sin(δ) * Math.cos(θ)
  )
  const λ2 =
    λ1 +
    Math.atan2(
      Math.sin(θ) * Math.sin(δ) * Math.cos(φ1),
      Math.cos(δ) - Math.sin(φ1) * Math.sin(φ2)
    )
  return [degrees(λ2), degrees(φ2)]
}

/** A closed ring of points a fixed distance around a centre, as [lon, lat]. */
export function rangeRing(
  centre: LatLon,
  radiusNm: number,
  steps = 96
): [number, number][] {
  const ring: [number, number][] = []
  for (let i = 0; i < steps; i++) {
    ring.push(destination(centre, radiusNm, (i * 360) / steps))
  }
  ring.push(ring[0]!)
  return ring
}

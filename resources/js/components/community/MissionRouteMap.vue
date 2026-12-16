<script setup lang="ts">
import type { FeatureCollection } from 'geojson'
import { LngLatBounds, type Map } from 'maplibre-gl'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import type { MissionAirport, MissionJob } from './community'

/**
 * A mission's jobs as lines from departure to destination: done solid good,
 * open dashed. Every airport is a ring with its ICAO; a hub mission's hub is
 * an accent disc. Static: the page reloads after a flight.
 */
const props = defineProps<{
  jobs: MissionJob[]
  hub: MissionAirport | null
}>()

// Unwrap longitudes around the first airport, so a job across the
// antimeridian takes the short way (maplibre draws past ±180 happily).
const ref0 = props.hub ?? props.jobs.find((j) => j.from)?.from ?? null
function lonOf(a: MissionAirport): number {
  let lon = a.lon
  if (ref0) {
    while (lon - ref0.lon > 180) lon -= 360
    while (lon - ref0.lon < -180) lon += 360
  }
  return lon
}
const at = (a: MissionAirport): [number, number] => [lonOf(a), a.lat]

function airports(): MissionAirport[] {
  const seen: Record<string, MissionAirport> = {}
  for (const j of props.jobs) {
    if (j.from) seen[j.from.icao] = j.from
    if (j.to) seen[j.to.icao] = j.to
  }
  if (props.hub) seen[props.hub.icao] = props.hub
  return Object.values(seen)
}

function lines(): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: props.jobs
      .filter((j) => j.from && j.to)
      .map((j) => ({
        type: 'Feature',
        properties: { done: j.completed },
        geometry: { type: 'LineString', coordinates: [at(j.from!), at(j.to!)] },
      })),
  }
}

function points(): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: airports().map((a) => ({
      type: 'Feature',
      properties: { icao: a.icao, hub: a.icao === props.hub?.icao },
      geometry: { type: 'Point', coordinates: at(a) },
    })),
  }
}

function addLayers(m: Map) {
  const ink = token('--chart-ink')
  const surface = token('--surface')
  const accent = token('--accent')

  m.addSource('mission-jobs', { type: 'geojson', data: lines() })
  m.addSource('mission-airports', { type: 'geojson', data: points() })

  m.addLayer({
    id: 'mission-jobs-open',
    type: 'line',
    source: 'mission-jobs',
    filter: ['==', ['get', 'done'], false],
    paint: { 'line-color': ink, 'line-width': 1.75, 'line-dasharray': [2, 2] },
  })
  m.addLayer({
    id: 'mission-jobs-done',
    type: 'line',
    source: 'mission-jobs',
    filter: ['==', ['get', 'done'], true],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': token('--good'), 'line-width': 3 },
  })
  m.addLayer({
    id: 'mission-airports',
    type: 'circle',
    source: 'mission-airports',
    paint: {
      'circle-radius': ['case', ['get', 'hub'], 8, 5],
      'circle-color': ['case', ['get', 'hub'], accent, surface],
      'circle-stroke-color': ['case', ['get', 'hub'], surface, ink],
      'circle-stroke-width': ['case', ['get', 'hub'], 2.5, 1.5],
    },
  })
  m.addLayer({
    id: 'mission-airport-labels',
    type: 'symbol',
    source: 'mission-airports',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 11,
      'text-anchor': 'left',
      'text-offset': [0.9, -0.5],
    },
    paint: {
      'text-color': ink,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })
}

function onReady(m: Map) {
  // The map sits in a scrolling page: the wheel scrolls the page.
  m.scrollZoom.disable()
  const all = airports().map(at)
  if (!all.length) return
  const bounds = all.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(all[0], all[0])
  )
  m.fitBounds(bounds, { padding: 40, maxZoom: 9, duration: 0 })
}
</script>

<template>
  <BaseMap
    :center="ref0 ? [ref0.lon, ref0.lat] : [0, 0]"
    :zoom="5"
    @ready="onReady"
    @styleload="addLayers"
  />
</template>

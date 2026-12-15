<script setup lang="ts">
import type { FeatureCollection } from 'geojson'
import {
  type ExpressionSpecification,
  LngLatBounds,
  type Map,
} from 'maplibre-gl'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import { type TourStop, legState } from './tours'

/**
 * A tour's route: legs flown solid accent, the next leg solid info, the
 * rest dashed. Checkpoints are numbered discs (the leg that ends there);
 * the start is a plain ring. Static: the page reloads after a flight.
 */
const props = defineProps<{
  stops: TourStop[]
  /** Legs the pilot has flown; null when they haven't joined. */
  done: number | null
}>()

// Unwrap longitudes so a leg across the antimeridian takes the short way
// (maplibre draws past ±180 happily).
function positions(): [number, number][] {
  const out: [number, number][] = []
  for (const s of props.stops) {
    let lon = s.lon
    const prev = out.at(-1)
    if (prev) {
      while (lon - prev[0] > 180) lon -= 360
      while (lon - prev[0] < -180) lon += 360
    }
    out.push([lon, s.lat])
  }
  return out
}

function legs(at: [number, number][]): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: at.slice(1).map((to, i) => ({
      type: 'Feature',
      properties: { state: legState(i + 1, props.done) },
      geometry: { type: 'LineString', coordinates: [at[i]!, to] },
    })),
  }
}

function points(at: [number, number][]): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: props.stops.map((s, i) => ({
      type: 'Feature',
      properties: {
        icao: s.icao,
        n: i === 0 ? '' : String(i),
        state: i === 0 ? 'start' : legState(i, props.done),
      },
      geometry: { type: 'Point', coordinates: at[i]! },
    })),
  }
}

function addLayers(m: Map) {
  const at = positions()
  const ink = token('--chart-ink')
  const accent = token('--accent')
  const info = token('--info')
  const surface = token('--surface')
  const byState = (
    flown: string,
    next: string,
    rest: string
  ): ExpressionSpecification => [
    'match',
    ['get', 'state'],
    'flown',
    flown,
    'next',
    next,
    rest,
  ]

  m.addSource('tour-legs', { type: 'geojson', data: legs(at) })
  m.addSource('tour-stops', { type: 'geojson', data: points(at) })

  m.addLayer({
    id: 'tour-legs-to-fly',
    type: 'line',
    source: 'tour-legs',
    filter: ['==', ['get', 'state'], 'to-fly'],
    paint: { 'line-color': ink, 'line-width': 1.75, 'line-dasharray': [2, 2] },
  })
  m.addLayer({
    id: 'tour-legs-flown',
    type: 'line',
    source: 'tour-legs',
    filter: ['!=', ['get', 'state'], 'to-fly'],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': byState(accent, info, ink), 'line-width': 3 },
  })
  m.addLayer({
    id: 'tour-stops',
    type: 'circle',
    source: 'tour-stops',
    paint: {
      'circle-radius': ['case', ['==', ['get', 'n'], ''], 6, 9],
      'circle-color': byState(accent, info, surface),
      'circle-stroke-color': byState(surface, surface, ink),
      'circle-stroke-width': 1.5,
    },
  })
  m.addLayer({
    id: 'tour-stop-numbers',
    type: 'symbol',
    source: 'tour-stops',
    layout: {
      'text-field': ['get', 'n'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 10,
      'text-allow-overlap': true,
      'text-ignore-placement': true,
    },
    paint: { 'text-color': byState(surface, surface, ink) },
  })
  m.addLayer({
    id: 'tour-stop-labels',
    type: 'symbol',
    source: 'tour-stops',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 11,
      'text-anchor': 'left',
      'text-offset': [1.1, -0.6],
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
  const at = positions()
  if (!at.length) return
  const bounds = at.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(at[0], at[0])
  )
  m.fitBounds(bounds, { padding: 40, maxZoom: 10, duration: 0 })
}
</script>

<template>
  <BaseMap
    :center="stops[0] ? [stops[0].lon, stops[0].lat] : [0, 0]"
    :zoom="5"
    @ready="onReady"
    @styleload="addLayers"
  />
</template>

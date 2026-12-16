<script setup lang="ts">
import type { FeatureCollection } from 'geojson'
import {
  type ExpressionSpecification,
  type GeoJSONSource,
  LngLatBounds,
  type Map,
} from 'maplibre-gl'
import { shallowRef, watch } from 'vue'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import type { AirportInfo } from '@/components/airport/airport'

import type { TripStop } from './trip'

/**
 * A trip's route: flown legs solid ink, the picked leg solid accent, the
 * rest dashed. Stops are rings with their ICAO. Follows the stops as the
 * plan changes. A contract can be previewed as a ghost: a faint dashed line
 * from where its cargo is to where it goes, with rings for airports not on
 * the route yet.
 */
const props = defineProps<{
  stops: TripStop[]
  /** Index of the stop the trip has reached; legs before it are flown. */
  reached: number
  /** The picked leg, highlighted; null for none. */
  selected: number | null
  /** A contract to show as a ghost, or null. */
  preview?: { from: AirportInfo; to: AirportInfo } | null
}>()

const map = shallowRef<Map | null>(null)

// Unwrap longitudes so a leg across the antimeridian takes the short way.
function positions(): [number, number][] {
  const out: [number, number][] = []
  for (const s of props.stops) {
    let lon = Number(s.airport.lon)
    const prev = out.at(-1)
    if (prev) {
      while (lon - prev[0] > 180) lon -= 360
      while (lon - prev[0] < -180) lon += 360
    }
    out.push([lon, Number(s.airport.lat)])
  }
  return out
}

const legState = (i: number) =>
  i === props.selected ? 'picked' : i < props.reached ? 'flown' : 'to-fly'

function legs(at: [number, number][]): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: at.slice(1).map((to, i) => ({
      type: 'Feature',
      properties: { state: legState(i) },
      geometry: { type: 'LineString', coordinates: [at[i]!, to] },
    })),
  }
}

function points(at: [number, number][]): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: props.stops.map((s, i) => ({
      type: 'Feature',
      properties: { icao: s.airport.identifier, start: i === 0 },
      geometry: { type: 'Point', coordinates: at[i]! },
    })),
  }
}

function previewData(): FeatureCollection {
  const p = props.preview
  if (!p) return { type: 'FeatureCollection', features: [] }
  const from: [number, number] = [Number(p.from.lon), Number(p.from.lat)]
  let toLon = Number(p.to.lon)
  while (toLon - from[0] > 180) toLon -= 360
  while (toLon - from[0] < -180) toLon += 360
  const to: [number, number] = [toLon, Number(p.to.lat)]
  const onRoute = new Set(props.stops.map((s) => s.airport.id))
  return {
    type: 'FeatureCollection',
    features: [
      {
        type: 'Feature',
        properties: {},
        geometry: { type: 'LineString', coordinates: [from, to] },
      },
      ...[
        { a: p.from, at: from },
        { a: p.to, at: to },
      ]
        .filter(({ a }) => !onRoute.has(a.id))
        .map(({ a, at }) => ({
          type: 'Feature' as const,
          properties: { icao: a.identifier },
          geometry: { type: 'Point' as const, coordinates: at },
        })),
    ],
  }
}

function addLayers(m: Map) {
  const at = positions()
  const ink = token('--chart-ink')
  const accent = token('--accent')
  const surface = token('--surface')
  const byState: ExpressionSpecification = [
    'match',
    ['get', 'state'],
    'picked',
    accent,
    ink,
  ]

  m.addSource('trip-preview', { type: 'geojson', data: previewData() })
  m.addLayer({
    id: 'trip-preview-line',
    type: 'line',
    source: 'trip-preview',
    filter: ['==', ['geometry-type'], 'LineString'],
    paint: {
      'line-color': accent,
      'line-opacity': 0.55,
      'line-width': 2.5,
      'line-dasharray': [1, 1.5],
    },
  })
  m.addLayer({
    id: 'trip-preview-stops',
    type: 'circle',
    source: 'trip-preview',
    filter: ['==', ['geometry-type'], 'Point'],
    paint: {
      'circle-radius': 5,
      'circle-color': surface,
      'circle-opacity': 0.8,
      'circle-stroke-color': accent,
      'circle-stroke-opacity': 0.7,
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    id: 'trip-preview-labels',
    type: 'symbol',
    source: 'trip-preview',
    filter: ['==', ['geometry-type'], 'Point'],
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 11,
      'text-anchor': 'left',
      'text-offset': [0.9, -0.6],
    },
    paint: {
      'text-color': accent,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })

  m.addSource('trip-legs', { type: 'geojson', data: legs(at) })
  m.addSource('trip-stops', { type: 'geojson', data: points(at) })
  m.addLayer({
    id: 'trip-legs-to-fly',
    type: 'line',
    source: 'trip-legs',
    filter: ['==', ['get', 'state'], 'to-fly'],
    paint: { 'line-color': ink, 'line-width': 1.75, 'line-dasharray': [2, 2] },
  })
  m.addLayer({
    id: 'trip-legs-solid',
    type: 'line',
    source: 'trip-legs',
    filter: ['!=', ['get', 'state'], 'to-fly'],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': byState, 'line-width': 3 },
  })
  m.addLayer({
    id: 'trip-stops',
    type: 'circle',
    source: 'trip-stops',
    paint: {
      'circle-radius': ['case', ['get', 'start'], 7, 5.5],
      'circle-color': surface,
      'circle-stroke-color': ink,
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    id: 'trip-stop-labels',
    type: 'symbol',
    source: 'trip-stops',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 12,
      'text-anchor': 'left',
      'text-offset': [0.9, -0.6],
    },
    paint: {
      'text-color': ink,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })
}

function fit(m: Map, animate = false) {
  const at = positions()
  if (props.preview) {
    for (const a of [props.preview.from, props.preview.to])
      at.push([Number(a.lon), Number(a.lat)])
  }
  if (!at.length) return
  const bounds = at.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(at[0], at[0])
  )
  m.fitBounds(bounds, { padding: 48, maxZoom: 9, duration: animate ? 400 : 0 })
}

function onReady(m: Map) {
  // The map sits in a scrolling page: the wheel scrolls the page.
  m.scrollZoom.disable()
  map.value = m
  fit(m)
}

// Redraw when the plan or the picked leg changes; refit when the stops do.
watch(
  () => props.stops.map((s) => s.airport.id).join(),
  () => map.value && fit(map.value)
)
watch(
  () => [props.stops, props.selected, props.reached],
  () => {
    const m = map.value
    if (!m?.getSource('trip-legs')) return
    const at = positions()
    ;(m.getSource('trip-legs') as GeoJSONSource).setData(legs(at))
    ;(m.getSource('trip-stops') as GeoJSONSource).setData(points(at))
  }
)
// Show the previewed contract, and keep it and the route in view.
watch(
  () => props.preview,
  () => {
    const m = map.value
    if (!m?.getSource('trip-preview')) return
    ;(m.getSource('trip-preview') as GeoJSONSource).setData(previewData())
    fit(m, true)
  }
)
</script>

<template>
  <BaseMap
    :center="
      stops[0]
        ? [Number(stops[0].airport.lon), Number(stops[0].airport.lat)]
        : [0, 0]
    "
    :zoom="6"
    @ready="onReady"
    @styleload="addLayers"
  />
</template>

<script setup lang="ts">
import type { Feature, FeatureCollection } from 'geojson'
import { type GeoJSONSource, LngLatBounds, type Map } from 'maplibre-gl'
import { shallowRef, watch } from 'vue'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import {
  type FlightTrack,
  type FlownRoute,
  type MapPoint,
  routeWidth,
} from './logbook'

/**
 * Everywhere the pilot has flown: one line per airport pair, thicker the
 * more often it was flown, and the airports. A picked flight draws on top:
 * its recorded track, the direct line and the touchdown, with the routes
 * faded behind it.
 */
const props = defineProps<{
  routes: FlownRoute[] | undefined
  selected: FlightTrack | null
  center: [number, number]
  /** Space the panels cover, so fitted views land in what's left. */
  padding: { top: number; right: number; bottom: number; left: number }
}>()

const map = shallowRef<Map | null>(null)

const at = (p: MapPoint): [number, number] => [p.lon, p.lat]

function routeData(): FeatureCollection {
  const routes = props.routes ?? []
  const busiest = Math.max(1, ...routes.map((r) => r.flights))
  return {
    type: 'FeatureCollection',
    features: routes.map((r) => ({
      type: 'Feature',
      properties: { width: routeWidth(r.flights, busiest) },
      geometry: { type: 'LineString', coordinates: [at(r.from), at(r.to)] },
    })),
  }
}

function airportData(): FeatureCollection {
  const seen = new globalThis.Map<string, Feature>()
  const points = (props.routes ?? []).flatMap((r) => [r.from, r.to])
  if (props.selected) points.push(props.selected.from, props.selected.to)
  for (const p of points) {
    seen.set(p.icao, {
      type: 'Feature',
      properties: { icao: p.icao },
      geometry: { type: 'Point', coordinates: at(p) },
    })
  }
  return { type: 'FeatureCollection', features: [...seen.values()] }
}

function selectedData(): FeatureCollection {
  const s = props.selected
  if (!s) return { type: 'FeatureCollection', features: [] }
  const features: Feature[] = [
    {
      type: 'Feature',
      properties: { kind: 'direct' },
      geometry: { type: 'LineString', coordinates: [at(s.from), at(s.to)] },
    },
  ]
  if (s.track.length > 1) {
    features.push({
      type: 'Feature',
      properties: { kind: 'flown' },
      geometry: { type: 'LineString', coordinates: s.track },
    })
  }
  if (s.touchdown) {
    features.push({
      type: 'Feature',
      properties: { kind: 'touchdown' },
      geometry: { type: 'Point', coordinates: s.touchdown },
    })
  }
  return { type: 'FeatureCollection', features }
}

function addLayers(m: Map) {
  const ink = token('--chart-ink')
  const accent = token('--accent')
  m.addSource('lb-routes', { type: 'geojson', data: routeData() })
  m.addSource('lb-airports', { type: 'geojson', data: airportData() })
  m.addSource('lb-selected', { type: 'geojson', data: selectedData() })

  m.addLayer({
    id: 'lb-routes',
    type: 'line',
    source: 'lb-routes',
    layout: { 'line-cap': 'round' },
    paint: {
      'line-color': accent,
      'line-width': ['get', 'width'],
      'line-opacity': props.selected ? 0.15 : 0.35,
    },
  })
  m.addLayer({
    id: 'lb-direct',
    type: 'line',
    source: 'lb-selected',
    filter: ['==', ['get', 'kind'], 'direct'],
    paint: { 'line-color': ink, 'line-width': 1.75, 'line-dasharray': [2, 2] },
  })
  m.addLayer({
    id: 'lb-flown',
    type: 'line',
    source: 'lb-selected',
    filter: ['==', ['get', 'kind'], 'flown'],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': accent, 'line-width': 3 },
  })
  m.addLayer({
    id: 'lb-airports',
    type: 'circle',
    source: 'lb-airports',
    paint: {
      'circle-radius': 5,
      'circle-color': token('--chart-bg'),
      'circle-stroke-color': ink,
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    id: 'lb-airport-labels',
    type: 'symbol',
    source: 'lb-airports',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 12,
      'text-anchor': 'left',
      'text-offset': [0.8, 0],
    },
    paint: {
      'text-color': ink,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })
  m.addLayer({
    id: 'lb-touchdown',
    type: 'circle',
    source: 'lb-selected',
    filter: ['==', ['get', 'kind'], 'touchdown'],
    paint: {
      'circle-radius': 5,
      'circle-color': token('--danger'),
      'circle-stroke-color': token('--surface'),
      'circle-stroke-width': 2,
    },
  })
}

function updateLayers() {
  const m = map.value
  // Not isStyleLoaded(): that's false while tiles load (e.g. mid-zoom). The
  // sources exist once the style has loaded; addLayers covers the rest.
  if (!m?.getSource('lb-routes')) return
  ;(m.getSource('lb-routes') as GeoJSONSource | undefined)?.setData(routeData())
  ;(m.getSource('lb-airports') as GeoJSONSource | undefined)?.setData(
    airportData()
  )
  ;(m.getSource('lb-selected') as GeoJSONSource | undefined)?.setData(
    selectedData()
  )
  if (m.getLayer('lb-routes')) {
    m.setPaintProperty(
      'lb-routes',
      'line-opacity',
      props.selected ? 0.15 : 0.35
    )
  }
}

function fit(points: [number, number][]) {
  const m = map.value
  if (!m || points.length === 0) return
  const bounds = points.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(points[0], points[0])
  )
  m.fitBounds(bounds, {
    padding: {
      top: props.padding.top + 40,
      right: props.padding.right + 40,
      bottom: props.padding.bottom + 40,
      left: props.padding.left + 40,
    },
    maxZoom: 10,
    duration: 600,
  })
}

const fitRoutes = () =>
  fit((props.routes ?? []).flatMap((r) => [at(r.from), at(r.to)]))
const fitSelected = (s: FlightTrack) => fit([at(s.from), at(s.to), ...s.track])

function onReady(m: Map) {
  map.value = m
  if (props.selected) fitSelected(props.selected)
  else fitRoutes()
}

watch(
  () => [props.routes, props.selected],
  () => updateLayers()
)
// New routes (first load, or the filters changed): show them all.
watch(
  () => props.routes,
  () => !props.selected && fitRoutes()
)
watch(
  () => props.selected,
  (s) => (s ? fitSelected(s) : fitRoutes())
)
</script>

<template>
  <BaseMap :center="center" :zoom="4" @ready="onReady" @styleload="addLayers" />
</template>

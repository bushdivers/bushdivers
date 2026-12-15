<script setup lang="ts">
import type { FeatureCollection } from 'geojson'
import { LngLatBounds, type Map } from 'maplibre-gl'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import type { LogbookAirport } from './logbook'

/**
 * One flown flight: the recorded track (solid accent), the direct line
 * (dashed), both airports and the touchdown point. Static: the flight is
 * over, so the data never changes after load.
 */
const props = defineProps<{
  departure: LogbookAirport
  arrival: LogbookAirport
  /** [lon, lat] in time order; empty for a manual pirep. */
  track: [number, number][]
  touchdown: [number, number] | null
}>()

const at = (a: LogbookAirport): [number, number] => [a.lon, a.lat]

function lines(): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: [
      {
        type: 'Feature',
        properties: { kind: 'direct' },
        geometry: {
          type: 'LineString',
          coordinates: [at(props.departure), at(props.arrival)],
        },
      },
      ...(props.track.length > 1
        ? [
            {
              type: 'Feature' as const,
              properties: { kind: 'flown' },
              geometry: {
                type: 'LineString' as const,
                coordinates: props.track,
              },
            },
          ]
        : []),
    ],
  }
}

function airports(): FeatureCollection {
  return {
    type: 'FeatureCollection',
    features: [props.departure, props.arrival].map((a) => ({
      type: 'Feature',
      properties: { icao: a.icao },
      geometry: { type: 'Point', coordinates: at(a) },
    })),
  }
}

function addLayers(m: Map) {
  const ink = token('--chart-ink')
  m.addSource('flight-lines', { type: 'geojson', data: lines() })
  m.addSource('flight-airports', { type: 'geojson', data: airports() })

  m.addLayer({
    id: 'flight-direct',
    type: 'line',
    source: 'flight-lines',
    filter: ['==', ['get', 'kind'], 'direct'],
    paint: { 'line-color': ink, 'line-width': 1.75, 'line-dasharray': [2, 2] },
  })
  m.addLayer({
    id: 'flight-flown',
    type: 'line',
    source: 'flight-lines',
    filter: ['==', ['get', 'kind'], 'flown'],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': token('--accent'), 'line-width': 3 },
  })
  m.addLayer({
    id: 'flight-airports',
    type: 'circle',
    source: 'flight-airports',
    paint: {
      'circle-radius': 6,
      'circle-color': token('--chart-bg'),
      'circle-stroke-color': ink,
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    id: 'flight-airport-labels',
    type: 'symbol',
    source: 'flight-airports',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 13,
      'text-anchor': 'left',
      'text-offset': [0.9, 0],
      'text-allow-overlap': true,
      'text-ignore-placement': true,
    },
    paint: {
      'text-color': ink,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })

  if (props.touchdown) {
    m.addSource('flight-touchdown', {
      type: 'geojson',
      data: {
        type: 'Feature',
        properties: {},
        geometry: { type: 'Point', coordinates: props.touchdown },
      },
    })
    m.addLayer({
      id: 'flight-touchdown',
      type: 'circle',
      source: 'flight-touchdown',
      paint: {
        'circle-radius': 5,
        'circle-color': token('--danger'),
        'circle-stroke-color': token('--surface'),
        'circle-stroke-width': 2,
      },
    })
  }
}

function onReady(m: Map) {
  // The map sits in a scrolling page: let the wheel scroll the page and
  // keep zooming to the buttons.
  m.scrollZoom.disable()
  fit(m)
}

function fit(m: Map) {
  const points = [at(props.departure), at(props.arrival), ...props.track]
  const bounds = points.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(points[0], points[0])
  )
  m.fitBounds(bounds, { padding: 40, maxZoom: 11, duration: 0 })
}
</script>

<template>
  <BaseMap
    :center="at(departure)"
    :zoom="7"
    @ready="onReady"
    @styleload="addLayers"
  />
</template>

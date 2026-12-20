<script setup lang="ts">
import { Plane } from '@lucide/vue'
import type { Feature, FeatureCollection } from 'geojson'
import type {
  ExpressionSpecification,
  GeoJSONSource,
  Map,
  PaddingOptions,
} from 'maplibre-gl'
import { Marker } from 'maplibre-gl'
import { h, onBeforeUnmount, render, shallowRef, watch } from 'vue'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import { type LiveFlight, groupToken, phases } from './liveFlight'

/**
 * Live flights on the map: an aircraft marker per flight (rotated to its
 * heading, coloured by phase), the flown trail (solid) and the leg still to
 * fly (dashed), and the airports at each end. With a flight selected, the
 * others fade.
 */
const props = defineProps<{
  flights: LiveFlight[]
  selectedId: string | null
  following: boolean
  center: [number, number]
  /** Space the panels cover, so a selected flight is centred in what's left. */
  padding: PaddingOptions
}>()

const emit = defineEmits<{ select: [id: string | null] }>()

const map = shallowRef<Map | null>(null)
const markers = new globalThis.Map<
  string,
  { marker: Marker; el: HTMLButtonElement }
>()

const colourOf = (flight: LiveFlight) =>
  token(groupToken[phases[flight.phase].group])

function lineData(): FeatureCollection {
  const features: Feature[] = []
  for (const f of props.flights) {
    const here: [number, number] = [f.position.lon, f.position.lat]
    const dim = props.selectedId !== null && props.selectedId !== f.id
    const properties = { colour: colourOf(f), dim }
    if (f.trail.length > 0) {
      features.push({
        type: 'Feature',
        properties: { ...properties, kind: 'flown' },
        geometry: { type: 'LineString', coordinates: [...f.trail, here] },
      })
    }
    if (f.phase !== 'landed') {
      features.push({
        type: 'Feature',
        properties: { ...properties, kind: 'planned' },
        geometry: {
          type: 'LineString',
          coordinates: [here, [f.arrival.lon, f.arrival.lat]],
        },
      })
    }
  }
  return { type: 'FeatureCollection', features }
}

function airportData(): FeatureCollection {
  const seen = new globalThis.Map<string, Feature>()
  for (const f of props.flights) {
    for (const a of [f.departure, f.arrival]) {
      seen.set(a.icao, {
        type: 'Feature',
        properties: { icao: a.icao },
        geometry: { type: 'Point', coordinates: [a.lon, a.lat] },
      })
    }
  }
  return { type: 'FeatureCollection', features: [...seen.values()] }
}

function addLayers(m: Map) {
  m.addSource('live-routes', { type: 'geojson', data: lineData() })
  m.addSource('live-airports', { type: 'geojson', data: airportData() })

  const opacity: ExpressionSpecification = ['case', ['get', 'dim'], 0.2, 0.9]
  m.addLayer({
    id: 'live-planned',
    type: 'line',
    source: 'live-routes',
    filter: ['==', ['get', 'kind'], 'planned'],
    paint: {
      'line-color': ['get', 'colour'],
      'line-width': 1.75,
      'line-dasharray': [2, 2],
      'line-opacity': opacity,
    },
  })
  m.addLayer({
    id: 'live-flown',
    type: 'line',
    source: 'live-routes',
    filter: ['==', ['get', 'kind'], 'flown'],
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: {
      'line-color': ['get', 'colour'],
      'line-width': 3,
      'line-opacity': opacity,
    },
  })
  m.addLayer({
    id: 'live-airports',
    type: 'circle',
    source: 'live-airports',
    paint: {
      'circle-radius': 5,
      'circle-color': token('--chart-bg'),
      'circle-stroke-color': token('--chart-ink'),
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    id: 'live-airport-labels',
    type: 'symbol',
    source: 'live-airports',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 13,
      'text-anchor': 'left',
      'text-offset': [0.8, 0],
      // Always show both ends of every leg, even when close together.
      'text-allow-overlap': true,
      'text-ignore-placement': true,
    },
    paint: {
      'text-color': token('--chart-ink'),
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })
}

function updateLayers() {
  const m = map.value
  if (!m?.isStyleLoaded()) return
  ;(m.getSource('live-routes') as GeoJSONSource | undefined)?.setData(
    lineData()
  )
  ;(m.getSource('live-airports') as GeoJSONSource | undefined)?.setData(
    airportData()
  )
}

// Maplibre owns the wrapper's classes and transform; we style the button.
function markerElements(id: string) {
  const wrapper = document.createElement('div')
  const el = document.createElement('button')
  el.type = 'button'
  render(h(Plane, { class: 'size-4 fill-current', 'aria-hidden': 'true' }), el)
  el.addEventListener('click', (event) => {
    event.stopPropagation()
    emit('select', id)
  })
  wrapper.append(el)
  return { wrapper, el }
}

function syncMarkers() {
  const m = map.value
  if (!m) return
  const live = new Set(props.flights.map((f) => f.id))

  for (const [id, { marker }] of markers) {
    if (!live.has(id)) {
      marker.remove()
      markers.delete(id)
    }
  }

  for (const f of props.flights) {
    let entry = markers.get(f.id)
    if (!entry) {
      const { wrapper, el } = markerElements(f.id)
      const marker = new Marker({ element: wrapper, rotationAlignment: 'map' })
        .setLngLat([f.position.lon, f.position.lat])
        .addTo(m)
      entry = { marker, el }
      markers.set(f.id, entry)
    }

    const selected = f.id === props.selectedId
    const dim = props.selectedId !== null && !selected
    entry.marker.setLngLat([f.position.lon, f.position.lat])
    // The icon's nose points north-east, so turn it back 45°.
    entry.marker.setRotation((f.position.heading ?? 0) - 45)
    entry.el.setAttribute(
      'aria-label',
      `${f.callsign}, ${f.departure.icao} to ${f.arrival.icao}, ${phases[f.phase].label}`
    )
    entry.el.setAttribute('aria-pressed', String(selected))
    entry.marker.getElement().style.zIndex = selected ? '1' : ''
    entry.el.style.color = `var(${groupToken[phases[f.phase].group]})`
    entry.el.className = [
      'grid cursor-pointer place-items-center rounded-full bg-surface shadow-card ring-1 ring-border outline-none transition-opacity focus-visible:ring-3 focus-visible:ring-ring/50',
      selected ? 'size-10 ring-2 ring-current [&_svg]:size-5' : 'size-8',
      dim ? 'opacity-40' : '',
    ].join(' ')
  }
}

function centreOnSelected(animate: 'fly' | 'ease') {
  const f = props.flights.find((flight) => flight.id === props.selectedId)
  if (!f || !map.value) return
  const options = {
    center: [f.position.lon, f.position.lat] as [number, number],
    padding: props.padding,
  }
  if (animate === 'fly') {
    map.value.flyTo({ ...options, zoom: Math.max(map.value.getZoom(), 6) })
  } else {
    map.value.easeTo({ ...options, duration: 800 })
  }
}

function onReady(m: Map) {
  map.value = m
  m.on('click', () => emit('select', null))
  syncMarkers()
}

watch(
  () => [props.flights, props.selectedId],
  () => {
    updateLayers()
    syncMarkers()
  }
)
watch(
  () => props.selectedId,
  (id) => id && centreOnSelected('fly')
)
watch(
  () => props.flights,
  () => props.following && centreOnSelected('ease')
)
watch(
  () => props.following,
  (on) => on && centreOnSelected('ease')
)

onBeforeUnmount(() => {
  for (const { marker } of markers.values()) marker.remove()
  markers.clear()
})
</script>

<template>
  <BaseMap :center="center" @ready="onReady" @styleload="addLayers" />
</template>

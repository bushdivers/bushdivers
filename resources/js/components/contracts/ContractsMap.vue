<script setup lang="ts">
import type { Feature, FeatureCollection } from 'geojson'
import type {
  ExpressionSpecification,
  GeoJSONSource,
  Map,
  MapLayerMouseEvent,
  PaddingOptions,
} from 'maplibre-gl'
import { LngLatBounds, Marker } from 'maplibre-gl'
import { onBeforeUnmount, ref, shallowRef, watch } from 'vue'

import type { AirportInfo, FuelAirport } from '@/components/airport/airport'
import BaseMap from '@/components/map/BaseMap.vue'
import { deg, nm } from '@/lib/format'
import { type LatLon, rangeRing } from '@/lib/geo'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

import {
  type Contract,
  type MapLayers,
  type AircraftGroup,
  type MapAircraft,
  aircraftKind,
  destinations,
  groupAircraft,
  groupsInView,
} from './contract'
import MapAircraftStack from './MapAircraftStack.vue'

/**
 * Find contracts on the map: the departure airport, a ring at each
 * destination with its contract count, and dashed lines to them. A picked
 * contract gets a solid accent route with its distance and heading, and the
 * rest fade. Also the range ring, nearby fuel and the optional layers.
 */
const props = defineProps<{
  airport: AirportInfo
  contracts: Contract[]
  selected: Contract | null
  maxDistance: number | null
  layers: MapLayers
  aircraft: MapAircraft[]
  userContracts: Contract[]
  userId: number
  /** Nearby fuel; drawn only while the fuel panel is open. */
  fuel: FuelAirport[] | null
  /** Space the panels cover, so fitted views land in what's left. */
  padding: Required<PaddingOptions>
  /** Where the map credits sit (see `BaseMap`). */
  attribution?: 'bottom-right' | 'top-left'
}>()

const emit = defineEmits<{
  select: [id: number | null]
  selectDestination: [airportId: number]
}>()

const map = shallowRef<Map | null>(null)
const lngLat = (a: LatLon): [number, number] => [Number(a.lon), Number(a.lat)]
const point = (a: LatLon, properties: Record<string, unknown>): Feature => ({
  type: 'Feature',
  properties,
  geometry: { type: 'Point', coordinates: lngLat(a) },
})
const line = (
  from: LatLon,
  to: LatLon,
  properties: Record<string, unknown>
): Feature => ({
  type: 'Feature',
  properties,
  geometry: { type: 'LineString', coordinates: [lngLat(from), lngLat(to)] },
})
const collection = (features: Feature[]): FeatureCollection => ({
  type: 'FeatureCollection',
  features,
})

// --- Data -----------------------------------------------------------------

function destinationData() {
  const picked = props.selected?.arr_airport_id ?? null
  return collection(
    destinations(props.contracts).map((d) =>
      point(d.airport, {
        id: d.airport.id,
        icao: d.airport.identifier,
        count: String(d.count),
        dim: picked !== null && picked !== d.airport.id,
      })
    )
  )
}

function spokeData() {
  if (props.selected) return collection([])
  return collection(
    destinations(props.contracts).map((d) => line(props.airport, d.airport, {}))
  )
}

function routeData() {
  const c = props.selected
  return collection(c ? [line(c.dep_airport, c.arr_airport, {})] : [])
}

function departureData() {
  return collection([point(props.airport, { icao: props.airport.identifier })])
}

function ringData() {
  if (props.maxDistance === null) return collection([])
  const ring = rangeRing(props.airport, props.maxDistance)
  return collection([
    {
      type: 'Feature',
      properties: {},
      geometry: { type: 'LineString', coordinates: ring },
    },
    {
      type: 'Feature',
      properties: { label: nm(props.maxDistance).toUpperCase() },
      geometry: { type: 'Point', coordinates: ring[0]! },
    },
  ])
}

/**
 * Your contracts (and shared ones) as routes: the line, plus each end once,
 * labelled, so "from" and "to" are clear where several share an airport.
 */
function userContractData() {
  const lines: Feature[] = []
  const ends = new globalThis.Map<string, Feature>()
  for (const c of props.userContracts) {
    const mine = c.user_id === props.userId
    if (mine ? !props.layers.myContracts : !props.layers.sharedContracts) {
      continue
    }
    const kind = mine ? 'mine' : 'shared'
    lines.push(line(c.current_airport, c.arr_airport, { kind }))
    for (const [end, airport] of [
      ['from', c.current_airport],
      ['to', c.arr_airport],
    ] as const) {
      // This airport already has the departure marker.
      if (airport.id === props.airport.id) continue
      ends.set(
        `${kind}-${end}-${airport.id}`,
        point(airport, { kind, end, icao: airport.identifier })
      )
    }
  }
  return collection([...lines, ...ends.values()])
}

function fuelData() {
  return collection(
    (props.fuel ?? []).map((f) => point(f, { icao: f.identifier }))
  )
}

const sources = {
  'fc-ring': ringData,
  'fc-user': userContractData,
  'fc-spokes': spokeData,
  'fc-route': routeData,
  'fc-fuel': fuelData,
  'fc-dests': destinationData,
  'fc-dep': departureData,
} as const

// --- Layers ---------------------------------------------------------------

function label(
  id: string,
  source: string,
  field: ExpressionSpecification | string,
  colour: ExpressionSpecification | string,
  extra: Record<string, unknown> = {}
) {
  return {
    id,
    type: 'symbol' as const,
    source,
    layout: {
      'text-field': field,
      'text-font': MAP_FONT_BOLD,
      'text-size': 13,
      'text-anchor': 'left' as const,
      'text-offset': [0.9, 0] as [number, number],
      ...extra,
    },
    paint: {
      'text-color': colour,
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  }
}

// The first view shows every destination; theme changes keep the view.
let fitted = false

/** A small arrowhead pointing along the line (east before rotation). */
function arrowImage(colour: string): ImageData {
  const size = 24
  const ctx = document.createElement('canvas').getContext('2d')!
  ctx.canvas.width = ctx.canvas.height = size
  ctx.fillStyle = colour
  ctx.beginPath()
  ctx.moveTo(7, 5)
  ctx.lineTo(19, 12)
  ctx.lineTo(7, 19)
  ctx.closePath()
  ctx.fill()
  return ctx.getImageData(0, 0, size, size)
}

function addLayers(m: Map) {
  for (const [id, data] of Object.entries(sources)) {
    m.addSource(id, { type: 'geojson', data: data() })
  }

  const ink = token('--chart-ink')
  const accent = token('--accent')
  const userColours = { mine: token('--info'), shared: ink }
  const userColour: ExpressionSpecification = [
    'match',
    ['get', 'kind'],
    'mine',
    userColours.mine,
    userColours.shared,
  ]
  const dimmed = (on: number, off: number): ExpressionSpecification => [
    'case',
    ['get', 'dim'],
    off,
    on,
  ]

  m.addLayer({
    id: 'fc-ring',
    type: 'line',
    source: 'fc-ring',
    filter: ['==', ['geometry-type'], 'LineString'],
    paint: {
      'line-color': ink,
      'line-width': 1.25,
      'line-dasharray': [4, 3],
      'line-opacity': 0.7,
    },
  })
  m.addLayer(
    label('fc-ring-label', 'fc-ring', ['get', 'label'], ink, {
      'text-anchor': 'bottom',
      'text-offset': [0, -0.4],
      'text-size': 12,
    })
  )
  for (const [kind, colour] of Object.entries(userColours)) {
    const id = `fc-arrow-${kind}`
    if (!m.hasImage(id)) m.addImage(id, arrowImage(colour), { pixelRatio: 2 })
  }
  m.addLayer({
    id: 'fc-user-lines',
    type: 'line',
    source: 'fc-user',
    filter: ['==', ['geometry-type'], 'LineString'],
    layout: { 'line-cap': 'round' },
    paint: { 'line-color': userColour, 'line-width': 2 },
  })
  m.addLayer({
    id: 'fc-user-arrows',
    type: 'symbol',
    source: 'fc-user',
    filter: ['==', ['geometry-type'], 'LineString'],
    layout: {
      'symbol-placement': 'line',
      'symbol-spacing': 90,
      'icon-image': ['concat', 'fc-arrow-', ['get', 'kind']],
      'icon-rotation-alignment': 'map',
      'icon-allow-overlap': true,
      'icon-ignore-placement': true,
    },
  })
  m.addLayer({
    id: 'fc-user-ends',
    type: 'circle',
    source: 'fc-user',
    filter: ['==', ['geometry-type'], 'Point'],
    paint: {
      // A filled dot where it is now, a ring where it's going.
      'circle-radius': ['match', ['get', 'end'], 'from', 4, 5],
      'circle-color': [
        'match',
        ['get', 'end'],
        'from',
        userColour,
        token('--chart-bg'),
      ],
      'circle-stroke-color': userColour,
      'circle-stroke-width': 2,
    },
  })
  m.addLayer({
    ...label('fc-user-labels', 'fc-user', ['get', 'icao'], userColour, {
      'text-size': 12,
    }),
    filter: ['==', ['geometry-type'], 'Point'],
  })
  m.addLayer({
    id: 'fc-spokes',
    type: 'line',
    source: 'fc-spokes',
    paint: {
      'line-color': ink,
      'line-width': 1.25,
      'line-dasharray': [3, 3],
      'line-opacity': 0.55,
    },
  })
  m.addLayer({
    id: 'fc-route',
    type: 'line',
    source: 'fc-route',
    layout: { 'line-cap': 'round' },
    paint: { 'line-color': accent, 'line-width': 3 },
  })
  m.addLayer({
    id: 'fc-fuel',
    type: 'circle',
    source: 'fc-fuel',
    paint: {
      'circle-radius': 5,
      'circle-color': token('--chart-bg'),
      'circle-stroke-color': token('--good'),
      'circle-stroke-width': 2,
    },
  })
  m.addLayer(
    label('fc-fuel-labels', 'fc-fuel', ['get', 'icao'], token('--good'))
  )
  m.addLayer({
    id: 'fc-dests',
    type: 'circle',
    source: 'fc-dests',
    paint: {
      'circle-radius': 6,
      'circle-color': token('--surface'),
      'circle-stroke-color': token('--text'),
      'circle-stroke-width': 2,
      'circle-opacity': dimmed(1, 0.35),
      'circle-stroke-opacity': dimmed(1, 0.35),
    },
  })
  m.addLayer({
    ...label(
      'fc-dest-labels',
      'fc-dests',
      [
        'format',
        ['get', 'icao'],
        { 'text-color': token('--text') },
        ' ',
        {},
        ['get', 'count'],
        { 'text-color': token('--accent') },
      ],
      token('--text')
    ),
    paint: {
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
      'text-opacity': dimmed(1, 0.35),
    },
  })
  m.addLayer({
    id: 'fc-dep',
    type: 'circle',
    source: 'fc-dep',
    paint: {
      'circle-radius': 8,
      'circle-color': accent,
      'circle-stroke-color': token('--surface'),
      'circle-stroke-width': 3,
    },
  })
  m.addLayer(
    label('fc-dep-label', 'fc-dep', ['get', 'icao'], token('--text'), {
      'text-size': 15,
      'text-anchor': 'top',
      'text-offset': [0, 1],
      'text-allow-overlap': true,
    })
  )

  if (!fitted) {
    fitted = true
    fitContracts()
  }
}

// Not `isStyleLoaded()`: it stays false while tiles load, which would drop
// updates. Sources that aren't there yet are added with current data.
function updateSources() {
  const m = map.value
  if (!m) return
  for (const [id, data] of Object.entries(sources)) {
    ;(m.getSource(id) as GeoJSONSource | undefined)?.setData(data())
  }
}

// --- Markers: aircraft and the picked route's label -----------------------

// Each aircraft (or stack) near the view is a maplibre marker; Vue renders
// into it. Markers are kept by group, so panning only adds and removes the
// ones that come into or leave the view.
interface AircraftMarker {
  group: AircraftGroup
  el: HTMLElement
  marker: Marker
}
const aircraftMarkers = shallowRef<AircraftMarker[]>([])
const openAircraft = ref<string | null>(null)
let aircraftGroups: AircraftGroup[] = []

/** Groups the aircraft the layers show; on aircraft or layer changes. */
function regroupAircraft() {
  const shown = props.aircraft.filter((ac) =>
    aircraftKind(ac, props.userId) === 'fleet'
      ? props.layers.fleet
      : props.layers.myAircraft
  )
  aircraftGroups = groupAircraft(shown)
  placeAircraft()
}

/** Markers for the groups in or near the view; after each move. */
function placeAircraft() {
  const m = map.value
  if (!m) return
  const b = m.getBounds()
  const view = {
    west: b.getWest(),
    south: b.getSouth(),
    east: b.getEast(),
    north: b.getNorth(),
  }
  const current = new globalThis.Map(
    aircraftMarkers.value.map((a) => [a.group.key, a])
  )
  const next = groupsInView(aircraftGroups, view).map((group) => {
    const kept = current.get(group.key)
    if (kept) {
      current.delete(group.key)
      kept.marker.setLngLat(lngLat(group.position))
      return { ...kept, group }
    }
    const el = document.createElement('div')
    const marker = new Marker({ element: el })
      .setLngLat(lngLat(group.position))
      .addTo(m)
    return { group, el, marker }
  })
  for (const { marker } of current.values()) marker.remove()
  aircraftMarkers.value = next
}

let routeLabel: Marker | null = null
function syncRouteLabel() {
  routeLabel?.remove()
  routeLabel = null
  const c = props.selected
  if (!c || !map.value) return
  const el = document.createElement('div')
  el.className =
    'rounded-lg border bg-surface px-2.5 py-1 font-mono text-xs font-semibold shadow-card'
  el.textContent = `${nm(c.distance).toUpperCase()} · ${deg(c.heading)}`
  const [lon1, lat1] = lngLat(c.dep_airport)
  const [lon2, lat2] = lngLat(c.arr_airport)
  routeLabel = new Marker({ element: el })
    .setLngLat([(lon1 + lon2) / 2, (lat1 + lat2) / 2])
    .addTo(map.value)
}

// --- Views ----------------------------------------------------------------

function fit(points: [number, number][]) {
  const m = map.value
  if (!m || points.length === 0) return
  const bounds = points.reduce(
    (b, p) => b.extend(p),
    new LngLatBounds(points[0], points[0])
  )
  m.fitBounds(bounds, { padding: fitPadding(), maxZoom: 9, duration: 600 })
}

function fitPadding(): PaddingOptions {
  const pad = 48
  return {
    top: props.padding.top + pad,
    right: props.padding.right + pad,
    bottom: props.padding.bottom + pad,
    left: props.padding.left + pad,
  }
}

function fitContracts() {
  fit([
    lngLat(props.airport),
    ...destinations(props.contracts).map((d) => lngLat(d.airport)),
  ])
}

// --- Wiring ---------------------------------------------------------------

function onReady(m: Map) {
  map.value = m
  m.on('click', (event) => {
    const hit = m.queryRenderedFeatures(event.point, { layers: ['fc-dests'] })
    if (hit.length === 0) emit('select', null)
  })
  m.on('click', 'fc-dests', (event: MapLayerMouseEvent) => {
    const id = event.features?.[0]?.properties?.id
    if (typeof id === 'number') emit('selectDestination', id)
  })
  m.on('mouseenter', 'fc-dests', () => (m.getCanvas().style.cursor = 'pointer'))
  m.on('mouseleave', 'fc-dests', () => (m.getCanvas().style.cursor = ''))
  // A popover doesn't follow the map, so moving it closes the popover.
  m.on('movestart', () => (openAircraft.value = null))
  m.on('moveend', placeAircraft)
  regroupAircraft()
}

watch(
  () => [
    props.contracts,
    props.selected,
    props.maxDistance,
    props.layers,
    props.userContracts,
    props.fuel,
  ],
  updateSources
)
// Only the aircraft layers regroup; the contract layers don't move them.
watch(
  [
    () => props.aircraft,
    () => props.layers.fleet,
    () => props.layers.myAircraft,
  ],
  regroupAircraft
)
watch(
  () => props.selected,
  (c) => {
    syncRouteLabel()
    if (c) fit([lngLat(c.dep_airport), lngLat(c.arr_airport)])
  }
)
watch(
  () => props.maxDistance,
  (distance) => {
    if (distance !== null) fit(rangeRing(props.airport, distance, 16))
  }
)
watch(() => props.airport.id, fitContracts)
// Contracts generated after the page opened: show them.
watch(
  () => props.contracts.length > 0,
  (has, had) => has && !had && !props.selected && fitContracts()
)

onBeforeUnmount(() => {
  for (const { marker } of aircraftMarkers.value) marker.remove()
  routeLabel?.remove()
})
</script>

<template>
  <BaseMap
    :center="lngLat(airport)"
    :zoom="7"
    :attribution="attribution"
    @ready="onReady"
    @styleload="addLayers"
  />
  <Teleport v-for="a in aircraftMarkers" :key="a.group.key" :to="a.el">
    <MapAircraftStack
      v-model:open-key="openAircraft"
      :group="a.group"
      :user-id="userId"
      @raise="a.el.style.zIndex = $event ? '1' : ''"
    />
  </Teleport>
</template>

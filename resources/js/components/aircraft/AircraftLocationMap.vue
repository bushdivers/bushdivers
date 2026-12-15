<script setup lang="ts">
import type { Map } from 'maplibre-gl'

import BaseMap from '@/components/map/BaseMap.vue'
import { MAP_FONT_BOLD, token } from '@/lib/mapStyle'

/**
 * Where an aircraft is parked: an accent disc with a surface ring at the
 * airport, labelled with its ICAO. The airport is also named in text
 * beside the map.
 */
const props = defineProps<{ lat: number; lon: number; icao: string }>()

function addLayers(m: Map) {
  m.addSource('aircraft-here', {
    type: 'geojson',
    data: {
      type: 'Feature',
      properties: { icao: props.icao },
      geometry: { type: 'Point', coordinates: [props.lon, props.lat] },
    },
  })
  m.addLayer({
    id: 'aircraft-here',
    type: 'circle',
    source: 'aircraft-here',
    paint: {
      'circle-radius': 7,
      'circle-color': token('--accent'),
      'circle-stroke-color': token('--surface'),
      'circle-stroke-width': 3,
    },
  })
  m.addLayer({
    id: 'aircraft-here-label',
    type: 'symbol',
    source: 'aircraft-here',
    layout: {
      'text-field': ['get', 'icao'],
      'text-font': MAP_FONT_BOLD,
      'text-size': 13,
      'text-anchor': 'left',
      'text-offset': [1, 0],
      'text-allow-overlap': true,
    },
    paint: {
      'text-color': token('--chart-ink'),
      'text-halo-color': token('--chart-bg'),
      'text-halo-width': 1.5,
    },
  })
}

// The map sits in a scrolling page: the wheel scrolls the page.
const onReady = (m: Map) => m.scrollZoom.disable()
</script>

<template>
  <BaseMap
    :center="[lon, lat]"
    :zoom="8"
    @ready="onReady"
    @styleload="addLayers"
  />
</template>

<script lang="ts">
import { setWorkerUrl } from 'maplibre-gl'
import maplibreWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'

// Runs once, when the first page with a map loads: maplibre stays out of the
// main bundle and comes with the pages that show a map.
setWorkerUrl(maplibreWorkerUrl)
</script>

<script setup lang="ts">
import {
  AttributionControl,
  FullscreenControl,
  Map,
  NavigationControl,
} from 'maplibre-gl'
import {
  nextTick,
  onBeforeUnmount,
  onMounted,
  shallowRef,
  useTemplateRef,
  watch,
} from 'vue'

import { useTheme } from '@/composables/useTheme'
import { BASE_STYLE_URL, themedStyle } from '@/lib/mapStyle'

/**
 * The one map component (CLAUDE.md): maplibre with our chart-coloured base
 * style, zoom and fullscreen controls, and a restyle when the theme changes.
 *
 * `styleload` fires after every style load (first load and each theme
 * change), which wipes custom sources and layers: add them in that handler.
 */
const props = withDefaults(
  defineProps<{
    center: [number, number]
    zoom?: number
    /**
     * A map in a card: a plain scroll scrolls the page, and pinch or
     * ⌘/Ctrl + scroll zooms the map (two fingers on touch screens).
     */
    inCard?: boolean
    /**
     * Where the map credits sit. `top-left` starts them folded to the ⓘ
     * button, for maps whose bottom is covered by a sheet on phones.
     */
    attribution?: 'bottom-right' | 'top-left'
  }>(),
  { zoom: 5, inCard: false, attribution: 'bottom-right' }
)

const emit = defineEmits<{ ready: [map: Map]; styleload: [map: Map] }>()

const container = useTemplateRef<HTMLDivElement>('container')
const map = shallowRef<Map | null>(null)
const { isDark } = useTheme()

onMounted(() => {
  const instance = new Map({
    container: container.value!,
    center: props.center,
    zoom: props.zoom,
    attributionControl: false,
    dragRotate: false,
    pitchWithRotate: false,
    cooperativeGestures: props.inCard,
  })
  instance.touchZoomRotate.disableRotation()
  instance.addControl(
    new NavigationControl({ showCompass: false }),
    'top-right'
  )
  instance.addControl(new FullscreenControl(), 'top-right')
  instance.addControl(
    new AttributionControl({ compact: true }),
    props.attribution
  )
  if (props.attribution === 'top-left') {
    // maplibre opens compact credits until the first drag; fold them now.
    instance.once('idle', () =>
      container.value
        ?.querySelector('.maplibregl-ctrl-attrib')
        ?.classList.remove('maplibregl-compact-show')
    )
  }
  instance.on('style.load', () => emit('styleload', instance))
  instance.setStyle(BASE_STYLE_URL, { transformStyle: themedStyle })
  map.value = instance
  emit('ready', instance)
})

// The theme class is applied before this runs; wait a tick so the tokens
// read by `themedStyle` are the new theme's.
watch(isDark, async () => {
  await nextTick()
  // diff: false forces a full reload, so `styleload` fires again.
  map.value?.setStyle(BASE_STYLE_URL, {
    transformStyle: themedStyle,
    diff: false,
  })
})

onBeforeUnmount(() => map.value?.remove())

defineExpose({ map })
</script>

<template>
  <div ref="container" class="size-full" />
</template>

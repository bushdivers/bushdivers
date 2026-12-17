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
  }>(),
  { zoom: 5, inCard: false }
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
  instance.addControl(new AttributionControl({ compact: true }), 'bottom-right')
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

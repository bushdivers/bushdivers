<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3'
import { useLocalStorage, watchDebounced } from '@vueuse/core'
import { ref, watch, watchEffect } from 'vue'

import type {
  FlightTrack,
  FlownRoute,
  LogbookMonth,
  LogbookRow,
  LogbookStats,
  LogbookView,
} from '@/components/logbook/logbook'
import LogbookList from '@/components/logbook/LogbookList.vue'
import LogbookMapView from '@/components/logbook/LogbookMapView.vue'
import { logbook } from '@/routes'

/**
 * The pilot's logbook, as a map of everywhere they've flown (the default)
 * or as a list. The choice is remembered on this device. Search and Tours
 * only apply to both views.
 */
const props = defineProps<{
  filters: { search: string; tours: boolean }
  stats: LogbookStats
  months: LogbookMonth[]
  flights: { data: LogbookRow[] }
  /** Deferred. */
  routes?: FlownRoute[]
  /** Only when the map asks for a flight's track. */
  selectedFlight?: FlightTrack | null
}>()

// Saved synchronously: switching view swaps the layout (full bleed or not),
// which remounts this page before a deferred write would run.
const view = useLocalStorage<LogbookView>('bd-logbook-view', 'map', {
  flush: 'sync',
})
// The map fills the page under the top bar.
watchEffect(() => setLayoutProps({ fullBleed: view.value === 'map' }))

const search = ref(props.filters.search)
const tours = ref(props.filters.tours)

function applyFilters() {
  router.get(
    logbook.url(),
    {
      ...(search.value.trim() ? { search: search.value.trim() } : {}),
      ...(tours.value ? { tours: 1 } : {}),
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['filters', 'months', 'flights', 'routes'],
      reset: ['flights'],
    }
  )
}
watchDebounced(search, applyFilters, { debounce: 300 })
watch(tours, applyFilters)
</script>

<template>
  <Head title="Logbook" />

  <LogbookMapView
    v-if="view === 'map'"
    v-model:view="view"
    v-model:search="search"
    v-model:tours="tours"
    :filters="filters"
    :stats="stats"
    :months="months"
    :flights="flights"
    :routes="routes"
    :selected-flight="selectedFlight"
  />
  <LogbookList
    v-else
    v-model:view="view"
    v-model:search="search"
    v-model:tours="tours"
    :filters="filters"
    :stats="stats"
    :months="months"
    :flights="flights"
  />
</template>

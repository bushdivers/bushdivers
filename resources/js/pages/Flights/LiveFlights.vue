<script setup lang="ts">
import { Head, setLayoutProps, usePage, usePoll } from '@inertiajs/vue3'
import { onKeyStroke, useIntervalFn, useMediaQuery, useNow } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import LiveFlightDetail from '@/components/flights/LiveFlightDetail.vue'
import LiveFlightList from '@/components/flights/LiveFlightList.vue'
import LiveFlightsMap from '@/components/flights/LiveFlightsMap.vue'
import {
  type LiveFlight,
  type PhaseGroup,
  groupLabel,
  groupToken,
} from '@/components/flights/liveFlight'

const props = defineProps<{ flights: LiveFlight[]; updatedAt: string }>()

// The map fills the page under the top bar.
setLayoutProps({ fullBleed: true })

// Refresh the flights every 10s while the page is open; Inertia pauses this
// when the tab is hidden and stops it when you leave.
usePoll(10_000, { only: ['flights', 'updatedAt'] })

// Ticks every second for "Updated 5s ago" and "58 min ago".
const now = useNow({ scheduler: (cb) => useIntervalFn(cb, 1000) })
const updatedLabel = computed(() => {
  const seconds = Math.max(
    0,
    Math.round(
      (now.value.getTime() - new Date(props.updatedAt).getTime()) / 1000
    )
  )
  if (seconds < 5) return 'Updated just now'
  if (seconds < 60) return `Updated ${seconds}s ago`
  return `Updated ${Math.floor(seconds / 60)} min ago`
})

const selectedId = ref<string | null>(null)
const following = ref(false)
const selected = computed(
  () => props.flights.find((f) => f.id === selectedId.value) ?? null
)

// A flight that finishes (or is selected away) drops back to the list.
watch(selected, (flight) => {
  if (!flight) {
    selectedId.value = null
    following.value = false
  }
})

function select(id: string | null) {
  if (id !== selectedId.value) following.value = false
  selectedId.value = id
}

onKeyStroke('Escape', () => select(null))

// Centre a selected flight in the part of the map the panel doesn't cover.
const wide = useMediaQuery('(min-width: 768px)')
const padding = computed(() =>
  wide.value
    ? { top: 0, right: 0, bottom: 0, left: 392 }
    : { top: 0, right: 0, bottom: window.innerHeight * 0.45, left: 0 }
)

const page = usePage()
const center = computed<[number, number]>(() => {
  const location = page.props.auth.user?.location
  return location ? [Number(location.lon), Number(location.lat)] : [147, -6]
})

const legend: PhaseGroup[] = ['ground', 'climb', 'cruise', 'descent']
</script>

<template>
  <Head title="Live map" />

  <div class="absolute inset-0 bg-chart-bg">
    <LiveFlightsMap
      :flights="flights"
      :selected-id="selectedId"
      :following="following"
      :center="center"
      :padding="padding"
      @select="select"
    />
  </div>

  <!-- Panel: top left on wider screens, a bottom sheet on phones. -->
  <div
    class="absolute inset-x-3 bottom-3 max-h-[45%] overflow-y-auto rounded-2xl border bg-card shadow-card md:inset-x-auto md:top-4 md:bottom-auto md:left-4 md:max-h-[calc(100%-6rem)] md:w-[360px]"
  >
    <LiveFlightDetail
      v-if="selected"
      :flight="selected"
      :following="following"
      :now="now"
      @back="select(null)"
      @toggle-follow="following = !following"
    />
    <LiveFlightList
      v-else
      :flights="flights"
      :updated-label="updatedLabel"
      @select="select"
    />
  </div>

  <!-- Legend -->
  <ul
    class="absolute bottom-4 left-1/2 hidden -translate-x-1/2 items-center gap-4 rounded-full border bg-card px-4 py-1.5 text-xs text-foreground-2 shadow-card md:flex"
    aria-label="Map key"
  >
    <li v-for="group in legend" :key="group" class="flex items-center gap-1.5">
      <span
        class="size-2.5 rounded-full"
        :style="{ backgroundColor: `var(${groupToken[group]})` }"
        aria-hidden="true"
      />
      {{ groupLabel[group] }}
    </li>
    <li class="flex items-center gap-1.5">
      <span
        class="w-4 border-t-2 border-dashed border-muted-foreground"
        aria-hidden="true"
      />
      Planned
    </li>
    <li class="flex items-center gap-1.5">
      <span class="h-0.5 w-4 rounded bg-primary" aria-hidden="true" />
      Flown
    </li>
  </ul>
</template>

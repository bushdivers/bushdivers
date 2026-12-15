<script setup lang="ts">
import { InfiniteScroll, router, usePage } from '@inertiajs/vue3'
import { onKeyStroke, useMediaQuery } from '@vueuse/core'
import { computed, ref } from 'vue'

import { Badge } from '@/components/ui/badge'
import { count, hhmm, nm } from '@/lib/format'

import FlightSummaryCard from './FlightSummaryCard.vue'
import {
  type FlightTrack,
  type FlownRoute,
  type LogbookMonth,
  type LogbookRow,
  type LogbookStats,
  type LogbookView,
  bandBadge,
  groupByMonth,
  monthLabel,
  shortDay,
} from './logbook'
import LogbookFilters from './LogbookFilters.vue'
import LogbookMap from './LogbookMap.vue'
import LogbookViewToggle from './LogbookViewToggle.vue'

/**
 * The map view: everywhere the pilot has flown, with the flights in a panel
 * on the left. Picking one draws its track and opens a summary on the right
 * (in the bottom sheet on phones).
 */
const props = defineProps<{
  filters: { search: string; tours: boolean }
  stats: LogbookStats
  months: LogbookMonth[]
  flights: { data: LogbookRow[] }
  routes?: FlownRoute[]
  selectedFlight?: FlightTrack | null
}>()

const view = defineModel<LogbookView>('view', { required: true })
const search = defineModel<string>('search', { required: true })
const tours = defineModel<boolean>('tours', { required: true })

const groups = computed(() => groupByMonth(props.flights.data, props.months))
const filtered = computed(
  () => Boolean(props.filters.search) || props.filters.tours
)

const selectedId = ref<string | null>(null)
const selected = computed(
  () => props.flights.data.find((f) => f.id === selectedId.value) ?? null
)
// Only draw the track that belongs to the picked flight.
const selectedTrack = computed(() =>
  selected.value && props.selectedFlight?.id === selected.value.id
    ? props.selectedFlight
    : null
)

function select(id: string | null) {
  selectedId.value = id
  if (id && props.selectedFlight?.id !== id) {
    router.reload({
      only: ['selectedFlight'],
      data: { flight: id },
      preserveUrl: true,
    })
  }
}
onKeyStroke('Escape', () => select(null))

const statLine = computed(() => [
  { label: 'Flights', value: count(props.stats.flights) },
  { label: 'Block hours', value: hhmm(props.stats.minutes) },
  { label: 'Points', value: count(props.stats.points) },
  { label: 'Distance', value: nm(props.stats.distance) },
])

// Keep fitted views clear of the panels.
const wide = useMediaQuery('(min-width: 768px)')
const padding = computed(() =>
  wide.value
    ? { top: 0, right: selected.value ? 332 : 0, bottom: 0, left: 392 }
    : { top: 0, right: 0, bottom: window.innerHeight * 0.45, left: 0 }
)

const page = usePage()
const center = computed<[number, number]>(() => {
  const location = page.props.auth.user?.location
  return location ? [Number(location.lon), Number(location.lat)] : [147, -6]
})
</script>

<template>
  <div class="absolute inset-0 bg-chart-bg">
    <LogbookMap
      :routes="routes"
      :selected="selectedTrack"
      :center="center"
      :padding="padding"
    />
  </div>

  <!-- Panel: top left on wider screens, a bottom sheet on phones. -->
  <div
    class="absolute inset-x-3 bottom-3 flex max-h-[45%] flex-col overflow-hidden rounded-2xl border bg-card shadow-card md:inset-x-auto md:top-4 md:bottom-4 md:left-4 md:max-h-none md:w-[360px]"
  >
    <FlightSummaryCard
      v-if="selected && !wide"
      :flight="selected"
      class="overflow-y-auto"
      @close="select(null)"
    />
    <template v-else>
      <div class="space-y-3 border-b p-4">
        <div class="flex items-center justify-between gap-3">
          <h1 class="text-lg font-bold">Logbook</h1>
          <LogbookViewToggle v-model="view" />
        </div>
        <dl class="flex justify-between gap-3">
          <div v-for="s in statLine" :key="s.label">
            <dt class="text-[11px] whitespace-nowrap text-muted-foreground">
              {{ s.label }}
            </dt>
            <dd class="font-mono text-sm font-semibold whitespace-nowrap">
              {{ s.value }}
            </dd>
          </div>
        </dl>
        <LogbookFilters v-model:search="search" v-model:tours="tours" />
      </div>

      <div class="min-h-0 flex-1 overflow-y-auto">
        <div v-if="months.length === 0" class="p-6 text-center">
          <p class="font-semibold">
            {{ filtered ? 'No flights match' : 'No flights yet' }}
          </p>
          <p class="mt-1 text-sm text-muted-foreground">
            {{
              filtered
                ? 'Try another search, or clear the filters.'
                : 'Flights appear here once they are flown and accepted.'
            }}
          </p>
        </div>

        <InfiniteScroll v-else data="flights" :buffer="400" preserve-url>
          <section
            v-for="g in groups"
            :key="g.month.month"
            :aria-labelledby="`map-month-${g.month.month}`"
          >
            <div
              class="sticky top-0 z-10 flex items-baseline justify-between gap-2 border-b bg-surface-2 px-4 py-2"
            >
              <h2
                :id="`map-month-${g.month.month}`"
                class="text-sm font-semibold"
              >
                {{ monthLabel(g.month.month) }}
              </h2>
              <p class="font-mono text-xs text-muted-foreground">
                {{ g.month.flights }}
                {{ g.month.flights === 1 ? 'flight' : 'flights' }}
              </p>
            </div>
            <ul class="divide-y border-b">
              <li v-for="f in g.rows" :key="f.id">
                <button
                  type="button"
                  :aria-pressed="f.id === selectedId"
                  :class="[
                    'relative grid w-full grid-cols-[1fr_auto] gap-x-3 gap-y-0.5 px-4 py-2.5 text-left transition-colors outline-none focus-visible:bg-sunken',
                    f.id === selectedId
                      ? 'bg-primary-soft before:absolute before:inset-y-0 before:left-0 before:w-[3px] before:bg-primary'
                      : 'hover:bg-sunken',
                  ]"
                  @click="select(f.id === selectedId ? null : f.id)"
                >
                  <span class="font-mono text-sm font-semibold">
                    {{ f.departure.icao }} → {{ f.arrival.icao }}
                  </span>
                  <span class="text-right font-mono text-xs text-foreground-2">
                    {{ shortDay(f.submittedAt) }}
                  </span>
                  <span
                    class="truncate font-mono text-xs text-muted-foreground"
                  >
                    {{ f.aircraft?.registration ?? '—' }} ·
                    {{ hhmm(f.flightTime) }} · {{ nm(f.distance) }}
                  </span>
                  <span class="text-right">
                    <Badge
                      v-if="f.inReview"
                      class="border-transparent bg-warn-soft text-warn"
                      >In review</Badge
                    >
                    <Badge
                      v-else-if="f.landingBand"
                      :class="['border-transparent', bandBadge(f.landingBand)]"
                      >{{ f.landingBand }}</Badge
                    >
                  </span>
                </button>
              </li>
            </ul>
          </section>

          <template #loading>
            <p
              role="status"
              class="p-3 text-center text-sm text-muted-foreground"
            >
              Loading older flights…
            </p>
          </template>
        </InfiniteScroll>
      </div>
    </template>
  </div>

  <!-- Picked flight: top right, left of the zoom buttons (wider screens). -->
  <div
    v-if="selected && wide"
    class="absolute top-4 right-16 w-[300px] rounded-2xl border bg-card shadow-card"
  >
    <FlightSummaryCard :flight="selected" @close="select(null)" />
  </div>

  <!-- Key -->
  <ul
    class="absolute bottom-4 left-[392px] hidden items-center gap-4 rounded-full border bg-card px-4 py-1.5 text-xs whitespace-nowrap text-foreground-2 shadow-card lg:flex"
    aria-label="Map key"
  >
    <li class="flex items-center gap-1.5">
      <span class="h-1.5 w-4 rounded bg-primary/40" aria-hidden="true" />
      Routes flown (thicker = more often)
    </li>
    <li class="flex items-center gap-1.5">
      <span class="h-0.5 w-4 rounded bg-primary" aria-hidden="true" />
      Flown track
    </li>
    <li class="flex items-center gap-1.5">
      <span
        class="w-4 border-t-2 border-dashed border-chart-ink"
        aria-hidden="true"
      />
      Direct
    </li>
  </ul>
</template>

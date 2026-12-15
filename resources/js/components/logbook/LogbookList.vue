<script setup lang="ts">
import { InfiniteScroll, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

import { Badge } from '@/components/ui/badge'
import { count, hhmm, money, nm } from '@/lib/format'
import { detail } from '@/routes/logbook'

import {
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
import LogbookViewToggle from './LogbookViewToggle.vue'

/**
 * The list view: career totals, then flights grouped by month in a table,
 * newest first, loading 20 more as you near the end.
 */
const props = defineProps<{
  filters: { search: string; tours: boolean }
  stats: LogbookStats
  months: LogbookMonth[]
  flights: { data: LogbookRow[] }
}>()

const view = defineModel<LogbookView>('view', { required: true })
const search = defineModel<string>('search', { required: true })
const tours = defineModel<boolean>('tours', { required: true })

const groups = computed(() => groupByMonth(props.flights.data, props.months))
const matching = computed(() =>
  props.months.reduce((sum, m) => sum + m.flights, 0)
)
const filtered = computed(
  () => Boolean(props.filters.search) || props.filters.tours
)

const statCards = computed(() => [
  {
    label: 'Flights',
    value: count(props.stats.flights),
    note: props.stats.flightsThisMonth
      ? `+${props.stats.flightsThisMonth} this month`
      : null,
  },
  {
    label: 'Block hours',
    value: hhmm(props.stats.minutes),
    note:
      props.stats.averageMinutes === null
        ? null
        : `avg ${hhmm(props.stats.averageMinutes)}`,
  },
  { label: 'Points', value: count(props.stats.points), note: props.stats.rank },
  {
    label: 'Distance',
    value: nm(props.stats.distance),
    note: props.stats.longest ? `longest ${nm(props.stats.longest)}` : null,
  },
])

const th =
  'px-4 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <div class="space-y-5">
    <div class="flex items-center gap-4">
      <h1 class="text-2xl font-bold">Logbook</h1>
      <LogbookViewToggle v-model="view" />
    </div>

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div
        v-for="s in statCards"
        :key="s.label"
        class="rounded-2xl border bg-card px-4 py-3 shadow-card"
      >
        <dt class="text-xs text-muted-foreground">{{ s.label }}</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">{{ s.value }}</dd>
        <dd v-if="s.note" class="text-xs text-muted-foreground">
          {{ s.note }}
        </dd>
      </div>
    </dl>

    <div class="flex items-center gap-2">
      <LogbookFilters
        v-model:search="search"
        v-model:tours="tours"
        class="flex-1"
      />
      <p class="hidden text-sm text-muted-foreground sm:block">Newest first</p>
    </div>

    <div
      v-if="months.length === 0"
      class="rounded-2xl border bg-card p-8 text-center shadow-card"
    >
      <p class="font-semibold">
        {{ filtered ? 'No flights match' : 'No flights yet' }}
      </p>
      <p class="mt-1 text-sm text-muted-foreground">
        {{
          filtered
            ? filters.tours
              ? 'Try another search, or turn off Tours only.'
              : 'Try another ICAO, airport or registration.'
            : 'Flights appear here once they are flown and accepted.'
        }}
      </p>
    </div>

    <InfiniteScroll v-else data="flights" :buffer="600" preserve-url>
      <div class="space-y-5">
        <section
          v-for="g in groups"
          :key="g.month.month"
          :aria-labelledby="`month-${g.month.month}`"
        >
          <div class="mb-2 flex items-baseline justify-between gap-2">
            <h2 :id="`month-${g.month.month}`" class="font-semibold">
              {{ monthLabel(g.month.month) }}
            </h2>
            <p class="font-mono text-xs text-muted-foreground">
              {{ g.month.flights }}
              {{ g.month.flights === 1 ? 'flight' : 'flights' }} ·
              {{ hhmm(g.month.minutes) }} · {{ money(g.month.pay) }}
            </p>
          </div>

          <div class="overflow-hidden rounded-2xl border bg-card shadow-card">
            <!-- Fixed widths so the columns line up from month to month. -->
            <table class="w-full table-fixed text-sm">
              <colgroup>
                <col class="w-24" />
                <col />
                <col class="hidden w-36 lg:table-column" />
                <col class="hidden w-48 xl:table-column" />
                <col class="hidden w-20 sm:table-column" />
                <col class="hidden w-24 md:table-column" />
                <col class="hidden w-36 sm:table-column" />
                <col class="hidden w-16 md:table-column" />
                <col class="w-28" />
              </colgroup>
              <thead class="border-b bg-surface-2">
                <tr>
                  <th :class="th">Date</th>
                  <th :class="th">Route</th>
                  <th :class="[th, 'hidden lg:table-cell']">Aircraft</th>
                  <th :class="[th, 'hidden xl:table-cell']">Tour</th>
                  <th :class="[th, 'hidden sm:table-cell']">Block</th>
                  <th :class="[th, 'hidden md:table-cell']">Distance</th>
                  <th :class="[th, 'hidden sm:table-cell']">Landing</th>
                  <th :class="[th, 'hidden text-right md:table-cell']">Pts</th>
                  <th :class="[th, 'text-right']">Pay</th>
                </tr>
              </thead>
              <tbody class="divide-y">
                <tr
                  v-for="f in g.rows"
                  :key="f.id"
                  class="relative transition-colors hover:bg-sunken"
                >
                  <td class="px-4 py-3 font-mono whitespace-nowrap">
                    {{ shortDay(f.submittedAt) }}
                  </td>
                  <td class="px-4 py-3">
                    <Link
                      :href="detail(f.id)"
                      prefetch="hover"
                      class="font-mono font-semibold outline-none after:absolute after:inset-0 focus-visible:after:rounded-sm focus-visible:after:ring-3 focus-visible:after:ring-ring/50"
                    >
                      {{ f.departure.icao }} → {{ f.arrival.icao }}
                    </Link>
                    <p class="text-xs text-muted-foreground">
                      {{ f.departure.name }} to {{ f.arrival.name }}
                    </p>
                    <Badge
                      v-if="f.inReview"
                      class="mt-1 border-transparent bg-warn-soft text-warn"
                    >
                      In review
                    </Badge>
                  </td>
                  <td class="hidden px-4 py-3 lg:table-cell">
                    <template v-if="f.aircraft">
                      <p class="font-mono">{{ f.aircraft.registration }}</p>
                      <p class="text-xs text-muted-foreground">
                        {{ f.aircraft.type }}
                      </p>
                    </template>
                    <span v-else class="text-muted-foreground">—</span>
                  </td>
                  <td class="hidden px-4 py-3 xl:table-cell">
                    <Badge
                      v-if="f.tour"
                      :title="f.tour"
                      class="max-w-full border-transparent bg-primary-soft text-primary-text"
                    >
                      <span class="truncate">Tour · {{ f.tour }}</span>
                    </Badge>
                  </td>
                  <td class="hidden px-4 py-3 font-mono sm:table-cell">
                    {{ hhmm(f.flightTime) }}
                  </td>
                  <td
                    class="hidden px-4 py-3 font-mono whitespace-nowrap md:table-cell"
                  >
                    {{ nm(f.distance) }}
                  </td>
                  <td class="hidden px-4 py-3 sm:table-cell">
                    <Badge
                      v-if="f.landingBand && f.landingRate !== null"
                      :class="['border-transparent', bandBadge(f.landingBand)]"
                    >
                      {{ f.landingBand }} · {{ count(f.landingRate) }} fpm
                    </Badge>
                    <span v-else class="text-xs text-muted-foreground"
                      >Manual</span
                    >
                  </td>
                  <td
                    class="hidden px-4 py-3 text-right font-mono md:table-cell"
                  >
                    {{ count(f.score) }}
                  </td>
                  <td
                    :class="[
                      'px-4 py-3 text-right font-mono font-semibold',
                      f.pay > 0 && 'text-good',
                    ]"
                  >
                    {{ money(f.pay) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <template #loading>
        <p role="status" class="mt-5 text-center text-sm text-muted-foreground">
          Loading older flights…
        </p>
      </template>
    </InfiniteScroll>

    <p v-if="months.length" class="text-sm text-muted-foreground">
      Showing
      <span class="font-semibold text-foreground">{{
        count(flights.data.length)
      }}</span>
      of
      <span class="font-semibold text-foreground">{{ count(matching) }}</span>
      flights
    </p>
  </div>
</template>

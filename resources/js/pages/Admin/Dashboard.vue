<script setup lang="ts">
import { Deferred, Head, Link, router } from '@inertiajs/vue3'
import { computed } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import {
  type DashboardSummary,
  type DayFlights,
  type Period,
  type Share,
  type TopPilot,
  type TrackerVersions,
  change,
  periodLabel,
  periods,
} from '@/components/admin/dashboard'
import FlightsPerDayChart from '@/components/admin/FlightsPerDayChart.vue'
import ShareCard from '@/components/admin/ShareCard.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import { dashboard, pireps } from '@/routes/admin'
import { show as pilot } from '@/routes/pilots'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * How the community is flying over the last `days` days (7, 30 or 90,
 * picked in the header): headline tiles,
 * then (deferred) flights per day, top pilots, countries, simulators and
 * Bush Tracker versions.
 */
const props = defineProps<{
  days: number
  summary: DashboardSummary
  perDay?: DayFlights[]
  topPilots?: TopPilot[]
  countries?: { country: string; flights: number }[]
  simulators?: Share[]
  tracker?: TrackerVersions
}>()

const s = computed(() => props.summary)
const period = computed(() => periodLabel(props.days))
const picked = computed({
  get: () => String(props.days) as Period,
  set: (days: Period) =>
    router.visit(dashboard({ query: { days } }), {
      preserveScroll: true,
      preserveState: true,
    }),
})
const flightsChange = computed(() =>
  change(s.value.flights, s.value.flightsBefore)
)
const hoursChange = computed(() => change(s.value.hours, s.value.hoursBefore))
const average = computed(() =>
  props.perDay?.length
    ? Math.round(
        props.perDay.reduce((n, d) => n + d.flights, 0) / props.perDay.length
      )
    : 0
)
const topCountry = computed(() => props.countries?.[0]?.flights ?? 1)

const card = 'rounded-2xl border bg-card p-4 shadow-card'
const tile = 'rounded-2xl border bg-card px-4 py-3 shadow-card'
const eyebrow = 'text-[11px] font-semibold tracking-wider uppercase'
const skeleton = 'animate-pulse rounded-2xl border bg-card shadow-card'
</script>

<template>
  <Head title="Admin dashboard" />
  <div class="space-y-5">
    <AdminHeader
      group="Overview"
      title="Dashboard"
      :description="`How the community is flying. Last ${period} unless it says otherwise.`"
    >
      <SegmentedControl
        v-model="picked"
        label="Period"
        :options="[...periods]"
      />
    </AdminHeader>

    <section
      :aria-label="`Last ${period}`"
      class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5"
    >
      <div :class="tile">
        <p class="text-[13px] text-muted-foreground">Flights</p>
        <p class="font-mono text-2xl font-semibold">{{ count(s.flights) }}</p>
        <p
          v-if="flightsChange"
          :class="[
            'text-xs font-semibold',
            flightsChange.startsWith('+')
              ? 'text-good'
              : 'text-muted-foreground',
          ]"
        >
          {{ flightsChange }} on previous {{ period }}
        </p>
      </div>
      <div :class="tile">
        <p class="text-[13px] text-muted-foreground">Flight hours</p>
        <p class="font-mono text-2xl font-semibold">{{ count(s.hours) }}</p>
        <p
          v-if="hoursChange"
          :class="[
            'text-xs font-semibold',
            hoursChange.startsWith('+') ? 'text-good' : 'text-muted-foreground',
          ]"
        >
          {{ hoursChange }} on previous {{ period }}
        </p>
      </div>
      <div :class="tile">
        <p class="text-[13px] text-muted-foreground">Active pilots</p>
        <p class="font-mono text-2xl font-semibold">
          {{ count(s.activePilots) }}
        </p>
        <p class="text-xs text-muted-foreground">
          of {{ count(s.members) }} members
        </p>
      </div>
      <div :class="tile">
        <p class="text-[13px] text-muted-foreground">New pilots</p>
        <p class="font-mono text-2xl font-semibold">{{ count(s.newPilots) }}</p>
        <p class="text-xs text-muted-foreground">
          {{ s.newPilotsYetToFly }} still to fly
        </p>
      </div>
      <component
        :is="s.toReview > 0 ? Link : 'div'"
        v-bind="s.toReview > 0 ? { href: pireps() } : {}"
        :class="[
          tile,
          s.toReview > 0 &&
            'transition-shadow outline-none hover:shadow-card-hover focus-visible:ring-3 focus-visible:ring-ring/50',
        ]"
      >
        <p class="text-[13px] text-muted-foreground">PIREPs to review</p>
        <p class="font-mono text-2xl font-semibold">{{ count(s.toReview) }}</p>
        <p
          v-if="s.oldestReviewDays !== null"
          class="text-xs font-semibold text-warn"
        >
          oldest {{ s.oldestReviewDays }}
          {{ s.oldestReviewDays === 1 ? 'day' : 'days' }}
        </p>
        <p v-else class="text-xs text-muted-foreground">All caught up</p>
      </component>
    </section>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
      <Deferred data="perDay">
        <template #fallback><div :class="[skeleton, 'h-56']" /></template>
        <section :class="card">
          <div class="mb-4 flex items-baseline justify-between gap-2">
            <h2 :class="eyebrow">Flights per day · last {{ period }}</h2>
            <p class="font-mono text-xs text-muted-foreground">
              avg {{ average }} / day
            </p>
          </div>
          <FlightsPerDayChart :days="perDay ?? []" />
        </section>
      </Deferred>

      <Deferred data="topPilots">
        <template #fallback><div :class="[skeleton, 'h-56']" /></template>
        <section :class="card">
          <h2 :class="eyebrow">Top pilots · {{ period }}</h2>
          <p
            v-if="!topPilots?.length"
            class="mt-3 text-sm text-muted-foreground"
          >
            No flights yet.
          </p>
          <ol v-else class="mt-2 divide-y">
            <li
              v-for="(p, i) in topPilots"
              :key="p.id"
              class="flex items-center gap-3 py-2 text-sm"
            >
              <span class="w-4 font-mono text-xs text-muted-foreground">{{
                i + 1
              }}</span>
              <Link
                :href="pilot(p.id)"
                class="min-w-0 flex-1 truncate rounded outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
              >
                <span class="font-mono font-semibold">{{ p.pilotId }}</span>
                {{ p.name }}
              </Link>
              <span class="font-mono text-xs text-muted-foreground"
                >{{ p.flights }} flights · {{ p.hours }} h</span
              >
            </li>
          </ol>
        </section>
      </Deferred>
    </div>

    <Deferred data="countries">
      <template #fallback>
        <div class="grid gap-4 lg:grid-cols-3">
          <div v-for="n in 3" :key="n" :class="[skeleton, 'h-64']" />
        </div>
      </template>
      <div class="grid items-start gap-4 lg:grid-cols-3">
        <section :class="card">
          <h2 :class="eyebrow">Top countries · flights from</h2>
          <p
            v-if="!countries?.length"
            class="mt-3 text-sm text-muted-foreground"
          >
            No flights yet.
          </p>
          <ul v-else class="mt-2 space-y-2.5">
            <li v-for="c in countries" :key="c.country" class="text-sm">
              <div class="flex justify-between gap-2">
                <span class="truncate">{{ c.country }}</span>
                <span class="font-mono font-semibold">{{
                  count(c.flights)
                }}</span>
              </div>
              <div
                class="mt-1 h-1 overflow-hidden rounded-full bg-sunken"
                aria-hidden="true"
              >
                <div
                  class="h-full rounded-full bg-primary"
                  :style="{ width: `${(c.flights / topCountry) * 100}%` }"
                />
              </div>
            </li>
          </ul>
        </section>

        <ShareCard
          title="Simulator in use"
          :rows="simulators ?? []"
          :tones="['accent', 'info', 'muted']"
        />

        <ShareCard
          title="Bush Tracker version"
          :rows="tracker?.versions ?? []"
          :tones="['good', 'info', 'warn', 'danger']"
        >
          <template #label="{ row, index }">
            {{ row.label
            }}<span v-if="index === 0" class="text-muted-foreground">
              (latest)</span
            >
          </template>
          <p
            v-if="tracker && tracker.behind > 0"
            class="mt-3 rounded-lg bg-warn-soft px-3 py-2 text-[13px] font-semibold text-warn"
          >
            {{ tracker.behind }}
            {{ tracker.behind === 1 ? 'pilot is' : 'pilots are' }} not on the
            latest Bush Tracker ({{ tracker.latest }}).
          </p>
        </ShareCard>
      </div>
    </Deferred>
  </div>
</template>

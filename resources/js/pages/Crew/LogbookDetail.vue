<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { Plane } from '@lucide/vue'
import { computed } from 'vue'

import AirportLink from '@/components/airport/AirportLink.vue'
import { contractTitle, loadText } from '@/components/contracts/contract'
import { sourceBadge } from '@/components/dispatch/dispatch'
import FlightRouteMap from '@/components/logbook/FlightRouteMap.vue'
import LandingCard from '@/components/logbook/LandingCard.vue'
import type { LogbookFlight, Narrative } from '@/components/logbook/logbook'
import { Badge } from '@/components/ui/badge'
import { count, dayDate, gal, hhmm, money, nm, zulu } from '@/lib/format'
import { aircraft as aircraftPage, logbook } from '@/routes'

/**
 * One flight from the pilot's logbook: the route flown and how it went,
 * the landing, what was carried, and what it paid. Read-only.
 */
interface CargoLine {
  id: number
  cargo_type: 1 | 2
  cargo: string
  cargo_qty: number | string
  payload: number | string | null
  contract_value: number
  distance: number
  from: string | null
  to: string | null
}

interface MoneyLine {
  label: string
  total: number
}

const props = defineProps<{
  flight: LogbookFlight
  /** [lon, lat] from the flight log, in time order. */
  track: [number, number][]
  narrative: Narrative
  cargo: CargoLine[]
  points: { label: string; points: number }[]
  pilotLines: MoneyLine[]
  pilotTotal: number
  companyLines: MoneyLine[]
  companyTotal: number
}>()

const from = computed(() => props.flight.departure)
const to = computed(() => props.flight.arrival)
const routeName = computed(() => `${from.value.icao} → ${to.value.icao}`)
const routeStats = computed(() =>
  [
    nm(props.flight.distance),
    props.flight.flightTime === null ? null : hhmm(props.flight.flightTime),
  ]
    .filter(Boolean)
    .join(' · ')
)

const touchdown = computed<[number, number] | null>(() => {
  const l = props.flight.landing
  return l && l.lat !== null && l.lon !== null ? [l.lon, l.lat] : null
})

const source = computed(() =>
  props.flight.aircraft ? sourceBadge[props.flight.aircraft.source] : null
)

const stats = computed(() => [
  { label: 'Block time', value: hhmm(props.flight.flightTime) },
  { label: 'Distance', value: nm(props.flight.distance) },
  { label: 'Fuel used', value: gal(props.flight.fuelUsed) },
  { label: 'Points', value: count(props.flight.score) },
  {
    label: 'Your pay',
    value: money(props.pilotTotal),
    good: props.pilotTotal > 0,
  },
])

// Only what's stored: there are no take-off or climb times.
const timeline = computed(() =>
  [
    { time: props.flight.blockOff, label: 'Blocks off', where: from.value },
    { time: props.flight.blockOn, label: 'Blocks on', where: to.value },
  ].filter((step) => step.time)
)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="`${routeName} · Logbook`" />

  <div class="space-y-4">
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
      <Link
        :href="logbook()"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >Logbook</Link
      >
      / <span class="font-mono" aria-current="page">{{ routeName }}</span>
    </nav>

    <!-- Route header -->
    <section
      aria-labelledby="flight-title"
      class="grid gap-x-6 gap-y-4 rounded-2xl border bg-card p-4 shadow-card lg:grid-cols-[auto_1fr_auto] lg:items-center lg:px-5"
    >
      <h1 id="flight-title" class="sr-only">
        Flight {{ routeName }}, {{ dayDate(flight.submittedAt) }}
      </h1>

      <div class="flex flex-wrap items-center gap-1.5 lg:col-span-3">
        <Badge
          :class="[
            'border-transparent',
            flight.inReview
              ? 'bg-warn-soft text-warn'
              : 'bg-good-soft text-good',
          ]"
        >
          {{ flight.inReview ? 'In review' : 'Completed' }}
        </Badge>
        <span class="text-sm text-foreground-2">{{
          dayDate(flight.submittedAt)
        }}</span>
        <span v-if="flight.isManual" class="text-sm text-muted-foreground"
          >· filed by hand</span
        >
        <span class="flex-1" />
        <template v-if="flight.aircraft">
          <Badge variant="outline" class="font-mono">
            <Link
              v-if="flight.aircraft.id"
              :href="aircraftPage(flight.aircraft.id)"
              class="underline-offset-4 hover:underline"
              >{{ flight.aircraft.registration }}</Link
            >
            <template v-else>{{ flight.aircraft.registration }}</template>
            · {{ flight.aircraft.type }}
          </Badge>
          <Badge v-if="source" :class="['border-transparent', source.class]">
            {{ source.label }}
          </Badge>
        </template>
        <span v-else class="text-sm text-muted-foreground"
          >Aircraft sold or no longer available</span
        >
        <Badge
          v-if="flight.tour"
          class="border-transparent bg-primary-soft text-primary-text"
        >
          Tour · {{ flight.tour.title }}
        </Badge>
      </div>

      <div>
        <p class="font-mono text-[32px] leading-none font-semibold">
          <span class="sr-only">From </span><AirportLink :airport="from" />
        </p>
        <p class="mt-1.5 text-sm text-foreground-2">
          {{ from.name }}
          <template v-if="flight.blockOff">
            · off blocks
            <span class="font-mono">{{ zulu(flight.blockOff) }}</span>
          </template>
        </p>
      </div>

      <div class="hidden min-w-24 text-center lg:block" aria-hidden="true">
        <p class="font-mono text-xs text-muted-foreground">{{ routeStats }}</p>
        <div class="mt-1 flex items-center gap-2 text-primary">
          <span class="flex-1 border-t-2 border-primary" />
          <Plane class="size-4 rotate-45" />
          <span class="flex-1 border-t-2 border-primary" />
        </div>
      </div>
      <p class="sr-only">Route: {{ routeStats }}</p>

      <div class="lg:text-right">
        <p class="font-mono text-[32px] leading-none font-semibold">
          <span class="sr-only">To </span><AirportLink :airport="to" />
        </p>
        <p class="mt-1.5 text-sm text-foreground-2">
          {{ to.name }}
          <template v-if="flight.blockOn">
            · on blocks
            <span class="font-mono">{{ zulu(flight.blockOn) }}</span>
          </template>
        </p>
      </div>
    </section>

    <!-- Stats -->
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
      <div
        v-for="s in stats"
        :key="s.label"
        class="rounded-2xl border bg-card px-4 py-3 shadow-card"
      >
        <dt class="text-xs text-muted-foreground">{{ s.label }}</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            s.good && 'text-good',
          ]"
        >
          {{ s.value }}
        </dd>
      </div>
    </dl>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_340px]">
      <div class="space-y-4">
        <!-- Route -->
        <section
          aria-labelledby="route-title"
          class="space-y-3 rounded-2xl border bg-card p-4 shadow-card lg:p-5"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="route-title" :class="eyebrow">Route</h2>
            <ul
              class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-foreground-2"
              aria-label="Map key"
            >
              <li v-if="track.length > 1" class="flex items-center gap-1.5">
                <span class="w-4 border-t-[3px] border-primary" /> Flown
              </li>
              <li class="flex items-center gap-1.5">
                <span class="w-4 border-t-2 border-dashed border-chart-ink" />
                Direct
              </li>
              <li v-if="touchdown" class="flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-danger" /> Touchdown
              </li>
            </ul>
          </div>
          <div class="h-72 overflow-hidden rounded-xl border lg:h-80">
            <FlightRouteMap
              :departure="from"
              :arrival="to"
              :track="track"
              :touchdown="touchdown"
            />
          </div>
          <p
            v-if="narrative.route.length"
            class="text-sm leading-relaxed text-foreground-2"
          >
            {{ narrative.route.join(' ') }}
          </p>
        </section>

        <LandingCard :landing="flight.landing" :narrative="narrative.landing" />
      </div>

      <div class="space-y-4">
        <!-- Timeline -->
        <section
          v-if="timeline.length"
          aria-labelledby="timeline-title"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="timeline-title" :class="eyebrow">Timeline</h2>
          <ol class="mt-3 space-y-3">
            <li
              v-for="step in timeline"
              :key="step.label"
              class="grid grid-cols-[3.5rem_auto_1fr] items-start gap-3"
            >
              <span class="font-mono text-sm">{{ zulu(step.time) }}</span>
              <span
                class="mt-1.5 size-2 rounded-full bg-primary"
                aria-hidden="true"
              />
              <span>
                <span class="block text-sm font-semibold">{{
                  step.label
                }}</span>
                <span class="text-xs text-muted-foreground">
                  {{ step.where.name }},
                  <span class="font-mono">{{ step.where.icao }}</span>
                </span>
              </span>
            </li>
          </ol>
        </section>

        <!-- Cargo -->
        <section
          aria-labelledby="cargo-title"
          class="overflow-hidden rounded-2xl border bg-card shadow-card"
        >
          <h2 id="cargo-title" :class="[eyebrow, 'px-4 pt-4']">Cargo</h2>
          <p
            v-if="cargo.length === 0"
            class="p-4 pt-2 text-sm text-muted-foreground"
          >
            Flown empty.
          </p>
          <ul v-else class="mt-1 divide-y">
            <li
              v-for="c in cargo"
              :key="c.id"
              class="flex items-start justify-between gap-3 px-4 py-3"
            >
              <div class="min-w-0">
                <p class="text-sm font-semibold">{{ contractTitle(c) }}</p>
                <p class="mt-0.5 font-mono text-xs text-muted-foreground">
                  {{ c.from }} → {{ c.to }} · {{ loadText(c) }}
                </p>
              </div>
              <span class="font-mono text-sm font-semibold text-good">{{
                money(c.contract_value)
              }}</span>
            </li>
          </ul>
        </section>

        <!-- Money -->
        <section
          aria-labelledby="money-title"
          class="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="money-title" :class="eyebrow">Money</h2>
          <div
            v-for="group in [
              { title: 'Your account', lines: pilotLines, total: pilotTotal },
              { title: 'Company', lines: companyLines, total: companyTotal },
            ]"
            :key="group.title"
          >
            <h3 class="text-sm font-semibold">{{ group.title }}</h3>
            <p
              v-if="group.lines.length === 0"
              class="mt-1 text-sm text-muted-foreground"
            >
              Nothing recorded{{ flight.inReview ? ' yet' : '' }}.
            </p>
            <dl v-else class="mt-1 divide-y text-sm">
              <div
                v-for="(line, i) in group.lines"
                :key="i"
                class="flex justify-between gap-3 py-1.5"
              >
                <dt class="text-foreground-2">{{ line.label }}</dt>
                <dd class="font-mono">{{ money(line.total) }}</dd>
              </div>
              <div class="flex justify-between gap-3 py-1.5 font-semibold">
                <dt>Total</dt>
                <dd :class="['font-mono', group.total > 0 && 'text-good']">
                  {{ money(group.total) }}
                </dd>
              </div>
            </dl>
          </div>
        </section>

        <!-- Points -->
        <section
          aria-labelledby="points-title"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="points-title" :class="eyebrow">Points</h2>
          <p
            v-if="points.length === 0"
            class="mt-2 text-sm text-muted-foreground"
          >
            No points{{ flight.inReview ? ' yet' : '' }}.
          </p>
          <dl v-else class="mt-2 divide-y text-sm">
            <div
              v-for="(p, i) in points"
              :key="i"
              class="flex justify-between gap-3 py-1.5"
            >
              <dt class="text-foreground-2">{{ p.label }}</dt>
              <dd class="font-mono">{{ count(p.points) }}</dd>
            </div>
            <div class="flex justify-between gap-3 py-1.5 font-semibold">
              <dt>Total</dt>
              <dd class="font-mono">{{ count(flight.score) }}</dd>
            </div>
          </dl>
        </section>
      </div>
    </div>
  </div>
</template>

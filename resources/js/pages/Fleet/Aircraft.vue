<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { ArrowRight, Circle } from '@lucide/vue'
import { computed } from 'vue'

import {
  type ActiveFlight,
  type AircraftHealth,
  COSTLIER_CONDITION,
  HUNDRED_HOUR_MINS,
  MAINTENANCE_CONDITION,
  aircraftStatus,
  conditionTone,
  toneText,
} from '@/components/aircraft/aircraft'
import { type AirportInfo } from '@/components/airport/airport'
import AirportLink from '@/components/airport/AirportLink.vue'
import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import AircraftLocationMap from '@/components/aircraft/AircraftLocationMap.vue'
import AircraftManageMenu from '@/components/aircraft/AircraftManageMenu.vue'
import ConditionBar from '@/components/aircraft/ConditionBar.vue'
import MaintenanceAction from '@/components/aircraft/MaintenanceAction.vue'
import { fuelName } from '@/components/dispatch/dispatch'
import { type LandingBand, bandBadge } from '@/components/logbook/logbook'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  count,
  gal,
  hhmm,
  hours,
  kt,
  lb,
  money,
  nm,
  shortDate,
} from '@/lib/format'
import { dispatch, logbook } from '@/routes'
import { mine } from '@/routes/aircraft'
import { detail as logbookDetail } from '@/routes/logbook'

/**
 * One aircraft: where it is, its health and upkeep, specs and recent
 * flights. Its owner (or a fleet manager, for fleet aircraft) can book
 * maintenance, change its hub, relocate or sell it from here.
 */
type Source = 'owned' | 'fleet' | 'private' | 'forSale'

const props = defineProps<{
  aircraft: {
    id: number
    registration: string
    type: string
    name: string
    imageUrl: string | null
    source: Source
    /** Full airports, for their hover cards. */
    location: (AirportInfo & { icao: string; lat: number; lon: number }) | null
    hub: (AirportInfo & { icao: string }) | null
    fuelOnboard: number
    fuelCapacity: number | null
    fuelType: 1 | 2
    airframeMins: number
    health: AircraftHealth
    flight: ActiveFlight
  }
  specs: {
    variant: string | null
    seats: number | null
    payload: number | null
    fuelCapacity: number | null
    range: number | null
    cruise: number
    burn: number
  }
  stats: { flights: number; distance: number; earned: number | null }
  recentFlights: {
    id: string
    departure: string | null
    arrival: string | null
    submittedAt: string | null
    flightTime: number | null
    distance: number | null
    landingBand: LandingBand | null
    isMine: boolean
  }[]
  maintenanceLog: {
    id: number
    type: 1 | 2 | 3 | 4 | 5
    engine: number | null
    cost: number
    date: string | null
  }[]
  can: { manage: boolean; relocate: boolean; sell: boolean }
  /** Prices now; only for those who can manage it. */
  maintenance: {
    available: boolean
    general: number
    annual: number
    engines: {
      id: number
      hundredHour: number
      overhaul: number
      service: number
    }[]
  } | null
  salePrice: number | null
}>()

const page = usePage()
const here = computed(() => page.props.auth.user?.location?.identifier ?? null)

const ac = computed(() => props.aircraft)
const health = computed(() => ac.value.health)
const status = computed(() =>
  aircraftStatus(ac.value.flight, health.value.needsMaintenance)
)
const canDispatch = computed(
  () =>
    !ac.value.flight &&
    ac.value.source !== 'forSale' &&
    ac.value.source !== 'private' &&
    here.value !== null &&
    ac.value.location?.icao === here.value
)
const payer = computed(() =>
  ac.value.source === 'fleet' ? ('the airline' as const) : ('you' as const)
)

const sourceBadge: Record<Source, { label: string; class: string }> = {
  owned: { label: 'Owned', class: 'bg-primary-soft text-primary-text' },
  fleet: { label: 'Fleet', class: 'bg-info-soft text-info' },
  private: { label: 'Privately owned', class: 'bg-sunken text-foreground-2' },
  forSale: { label: 'For sale', class: 'bg-sunken text-foreground-2' },
}

const conditionTile = computed(() => {
  const c = Math.round(health.value.condition)
  return {
    value: `${c}%`,
    tone: conditionTone(c),
    note:
      c >= 85
        ? 'Excellent'
        : c > MAINTENANCE_CONDITION
          ? c < COSTLIER_CONDITION
            ? 'Worn: maintenance costs more'
            : 'Good'
          : 'Flies empty only',
  }
})

const fuelTile = computed(() =>
  ac.value.fuelCapacity
    ? `of ${count(ac.value.fuelCapacity)} · ${fuelName(ac.value.fuelType)}`
    : fuelName(ac.value.fuelType)
)

/** How far through its year the annual inspection is (0–100). */
const annualProgress = computed(() => {
  const { lastAt, dueAt } = health.value.annual
  if (!lastAt || !dueAt) return 0
  const start = new Date(lastAt).getTime()
  const end = new Date(dueAt).getTime()
  return Math.min(
    100,
    Math.max(0, ((Date.now() - start) / (end - start)) * 100)
  )
})
const annualDays = computed(() => {
  const due = health.value.annual.dueAt
  return due
    ? Math.ceil((new Date(due).getTime() - Date.now()) / 86_400_000)
    : null
})

const pct = (part: number, whole: number) =>
  `${Math.min(100, Math.max(0, (part / whole) * 100))}%`
/** Engine service restores every engine; it's priced on the most worn one. */
const worstEngine = computed(
  () => [...health.value.engines].sort((a, b) => a.condition - b.condition)[0]
)
const quoteFor = (engineId: number) =>
  props.maintenance?.engines.find((e) => e.id === engineId)

const logLabel: Record<number, string> = {
  1: '100-hour check',
  2: 'Engine overhaul (TBO)',
  3: 'Annual inspection',
  4: 'General maintenance',
  5: 'Engine maintenance',
}

const specRows = computed(() =>
  [
    {
      label: 'Seats',
      value: props.specs.seats === null ? null : count(props.specs.seats),
    },
    {
      label: 'Max payload',
      value: props.specs.payload === null ? null : lb(props.specs.payload),
    },
    {
      label: 'Fuel capacity',
      value:
        props.specs.fuelCapacity === null
          ? null
          : gal(props.specs.fuelCapacity),
    },
    { label: 'Cruise', value: kt(props.specs.cruise) },
    { label: 'Fuel burn', value: `${gal(props.specs.burn)}/h` },
    {
      label: 'Range',
      value: props.specs.range === null ? null : nm(props.specs.range),
    },
  ].filter((s) => s.value !== null)
)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const card = 'rounded-2xl border bg-card p-4 shadow-card lg:p-5'
</script>

<template>
  <Head :title="`${ac.registration} · ${ac.name}`" />

  <div class="space-y-4">
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
      <Link
        :href="mine()"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >My aircraft</Link
      >
      / <span class="font-mono" aria-current="page">{{ ac.registration }}</span>
    </nav>

    <!-- Header -->
    <section
      aria-labelledby="aircraft-title"
      :class="[card, 'flex flex-wrap items-center gap-x-6 gap-y-4']"
    >
      <AircraftImage :src="ac.imageUrl" class="h-24 w-40 shrink-0" />
      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1
            id="aircraft-title"
            class="font-mono text-[32px] leading-none font-semibold"
          >
            {{ ac.registration }}
          </h1>
          <Badge :class="['border-transparent', sourceBadge[ac.source].class]">
            {{ sourceBadge[ac.source].label }}
          </Badge>
          <Badge class="border-transparent bg-info-soft font-mono text-info">
            {{ fuelName(ac.fuelType) }}
          </Badge>
        </div>
        <p class="mt-1.5 text-foreground-2">
          {{ ac.name }} · <span class="font-mono">{{ ac.type }}</span>
        </p>
        <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-sm">
          <span
            :class="[
              'flex items-center gap-1.5 font-semibold',
              toneText[status.tone],
            ]"
          >
            <Circle class="size-2 fill-current" aria-hidden="true" />
            {{ status.label }}
          </span>
          <template v-if="ac.location">
            at
            <AirportLink :airport="ac.location" class="font-semibold" />
            {{ ac.location.name }}
          </template>
          <template v-if="ac.hub">
            · home hub
            <AirportLink :airport="ac.hub" class="font-semibold" />
          </template>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <Button v-if="canDispatch" as-child>
          <Link :href="dispatch({ query: { aircraft: ac.registration } })">
            Dispatch from {{ ac.location?.icao }}
          </Link>
        </Button>
        <AircraftManageMenu
          v-if="can.manage"
          :aircraft-id="ac.id"
          :registration="ac.registration"
          :hub="ac.hub?.icao ?? null"
          :can-relocate="can.relocate"
          :sale-price="can.sell ? salePrice : null"
          :busy="ac.flight !== null"
        />
      </div>
    </section>

    <!-- Stats -->
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
      <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
        <dt class="text-xs text-muted-foreground">Condition</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            toneText[conditionTile.tone],
          ]"
        >
          {{ conditionTile.value }}
        </dd>
        <dd class="text-xs text-muted-foreground">{{ conditionTile.note }}</dd>
      </div>
      <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
        <dt class="text-xs text-muted-foreground">Airframe</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ hours(ac.airframeMins) }}
        </dd>
        <dd class="text-xs text-muted-foreground">total time</dd>
      </div>
      <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
        <dt class="text-xs text-muted-foreground">Fuel on board</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ gal(ac.fuelOnboard) }}
        </dd>
        <dd class="text-xs text-muted-foreground">{{ fuelTile }}</dd>
      </div>
      <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
        <dt class="text-xs text-muted-foreground">Flights</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ count(stats.flights) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          {{ nm(stats.distance) }} flown
        </dd>
      </div>
      <div
        v-if="stats.earned !== null"
        class="rounded-2xl border bg-card px-4 py-3 shadow-card"
      >
        <dt class="text-xs text-muted-foreground">Earned</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            stats.earned > 0 && 'text-good',
          ]"
        >
          {{ money(stats.earned) }}
        </dd>
        <dd class="text-xs text-muted-foreground">flight pay in it</dd>
      </div>
    </dl>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_360px]">
      <div class="space-y-4">
        <!-- Health & maintenance -->
        <section aria-labelledby="health-title" :class="[card, 'space-y-4']">
          <div class="flex items-center justify-between gap-2">
            <h2 id="health-title" :class="eyebrow">Health & maintenance</h2>
            <Badge
              :class="[
                'border-transparent',
                health.needsMaintenance
                  ? 'bg-warn-soft text-warn'
                  : 'bg-good-soft text-good',
              ]"
            >
              {{ health.needsMaintenance ? 'Needs maintenance' : 'Airworthy' }}
            </Badge>
          </div>

          <p
            v-if="maintenance && !maintenance.available"
            class="rounded-lg bg-warn-soft px-3 py-2 text-sm text-warn"
          >
            Maintenance isn't available at {{ ac.location?.icao }}. Fly it to a
            hub or a medium or larger airport.
          </p>

          <div>
            <ConditionBar :value="health.condition" label="Overall condition" />
            <p class="mt-1.5 text-xs text-muted-foreground">
              The airframe and engines wear a little each flight, faster with
              hard landings. Below {{ COSTLIER_CONDITION }}% maintenance costs
              more; at {{ MAINTENANCE_CONDITION }}% or less it can only fly
              empty.
            </p>
            <div v-if="maintenance" class="mt-3 flex flex-wrap gap-2">
              <MaintenanceAction
                :aircraft-id="ac.id"
                :type="4"
                label="General maintenance"
                description="Restores the airframe to 100%."
                :cost="maintenance.general"
                :payer="payer"
                :disabled="!maintenance.available || ac.flight !== null"
              />
              <MaintenanceAction
                v-if="worstEngine && quoteFor(worstEngine.id)"
                :aircraft-id="ac.id"
                :type="5"
                :engine-id="worstEngine.id"
                label="Engine service"
                :description="`Restores ${health.engines.length > 1 ? 'every engine' : 'the engine'} to 100% condition.`"
                :cost="quoteFor(worstEngine.id)!.service"
                :payer="payer"
                :disabled="!maintenance.available || ac.flight !== null"
              />
            </div>
          </div>

          <!-- Annual -->
          <div class="rounded-xl border bg-surface-2 p-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h3 class="font-semibold">Annual inspection</h3>
                <p class="text-sm text-foreground-2">
                  <template v-if="health.annual.lastAt">
                    Last done {{ shortDate(health.annual.lastAt) }} · next due
                    <strong :class="health.annual.overdue && 'text-danger'">{{
                      shortDate(health.annual.dueAt)
                    }}</strong>
                    <template v-if="annualDays !== null && annualDays > 0">
                      ({{ annualDays }} days)</template
                    >
                    <template v-else> (overdue)</template>
                  </template>
                  <template v-else>No inspection recorded</template>
                </p>
              </div>
              <MaintenanceAction
                v-if="maintenance"
                :aircraft-id="ac.id"
                :type="3"
                label="Annual inspection"
                description="Inspects the airframe and starts a new year."
                :cost="maintenance.annual"
                :payer="payer"
                :disabled="!maintenance.available || ac.flight !== null"
              />
            </div>
            <div
              class="mt-2 h-1.5 overflow-hidden rounded-full bg-sunken"
              aria-hidden="true"
            >
              <div
                :class="[
                  'h-full rounded-full',
                  health.annual.overdue ? 'bg-danger' : 'bg-good',
                ]"
                :style="{ width: `${annualProgress}%` }"
              />
            </div>
          </div>

          <!-- Engines -->
          <div class="grid gap-3 md:grid-cols-2">
            <div
              v-for="engine in health.engines"
              :key="engine.id"
              class="space-y-3 rounded-xl border bg-surface-2 p-3"
            >
              <h3 class="font-semibold">
                Engine{{ health.engines.length > 1 ? ` ${engine.number}` : '' }}
              </h3>

              <div>
                <div class="flex justify-between text-sm">
                  <span class="text-foreground-2">100-hour check</span>
                  <span class="font-mono"
                    >{{ hours(engine.minsSince100hr) }} /
                    {{ hours(HUNDRED_HOUR_MINS) }}</span
                  >
                </div>
                <div
                  class="mt-1 h-1.5 overflow-hidden rounded-full bg-sunken"
                  aria-hidden="true"
                >
                  <div
                    :class="[
                      'h-full rounded-full',
                      engine.minsSince100hr >= HUNDRED_HOUR_MINS
                        ? 'bg-danger'
                        : 'bg-good',
                    ]"
                    :style="{
                      width: pct(engine.minsSince100hr, HUNDRED_HOUR_MINS),
                    }"
                  />
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                  {{
                    engine.minsSince100hr >= HUNDRED_HOUR_MINS
                      ? 'Overdue'
                      : `Due in ${hours(HUNDRED_HOUR_MINS - engine.minsSince100hr)}`
                  }}
                </p>
              </div>

              <div>
                <div class="flex justify-between text-sm">
                  <span class="text-foreground-2">Since overhaul (TBO)</span>
                  <span class="font-mono"
                    >{{ hours(engine.minsSinceTbo) }} /
                    {{ hours(engine.tboMins) }}</span
                  >
                </div>
                <div
                  class="mt-1 h-1.5 overflow-hidden rounded-full bg-sunken"
                  aria-hidden="true"
                >
                  <div
                    :class="[
                      'h-full rounded-full',
                      engine.minsSinceTbo >= engine.tboMins
                        ? 'bg-danger'
                        : 'bg-info',
                    ]"
                    :style="{ width: pct(engine.minsSinceTbo, engine.tboMins) }"
                  />
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                  {{
                    engine.minsSinceTbo >= engine.tboMins
                      ? 'Overhaul due'
                      : `Overhaul in ${hours(engine.tboMins - engine.minsSinceTbo)}`
                  }}
                </p>
              </div>

              <div class="flex items-center justify-between text-sm">
                <span class="text-foreground-2">Condition</span>
                <span
                  :class="[
                    'font-mono',
                    toneText[conditionTone(engine.condition)],
                  ]"
                  >{{ Math.round(engine.condition) }}%</span
                >
              </div>

              <div
                v-if="maintenance && quoteFor(engine.id)"
                class="flex flex-wrap gap-2 border-t pt-3"
              >
                <MaintenanceAction
                  :aircraft-id="ac.id"
                  :type="1"
                  :engine-id="engine.id"
                  label="100-hour check"
                  description="Resets this engine's 100-hour clock."
                  :cost="quoteFor(engine.id)!.hundredHour"
                  :payer="payer"
                  :disabled="!maintenance.available || ac.flight !== null"
                />
                <MaintenanceAction
                  :aircraft-id="ac.id"
                  :type="2"
                  :engine-id="engine.id"
                  label="Overhaul"
                  description="Overhauls this engine and resets its time since overhaul."
                  :cost="quoteFor(engine.id)!.overhaul"
                  :payer="payer"
                  :disabled="!maintenance.available || ac.flight !== null"
                />
              </div>
            </div>
          </div>
          <p
            v-if="maintenance && ac.flight !== null"
            class="text-xs text-muted-foreground"
          >
            Maintenance can be booked once the current flight is over.
          </p>
        </section>

        <!-- Maintenance log -->
        <section aria-labelledby="log-title">
          <h2 id="log-title" :class="[eyebrow, 'mb-2']">Maintenance log</h2>
          <div class="overflow-hidden rounded-2xl border bg-card shadow-card">
            <table v-if="maintenanceLog.length" class="w-full text-sm">
              <thead class="border-b bg-surface-2 text-left">
                <tr :class="eyebrow">
                  <th class="px-4 py-2.5 font-semibold">Type</th>
                  <th class="px-4 py-2.5 text-right font-semibold">Cost</th>
                  <th class="px-4 py-2.5 text-right font-semibold">Date</th>
                </tr>
              </thead>
              <tbody class="divide-y">
                <tr v-for="row in maintenanceLog" :key="row.id">
                  <td class="px-4 py-2.5 font-medium">
                    {{ logLabel[row.type] ?? 'Maintenance' }}
                    <span
                      v-if="row.engine && health.engines.length > 1"
                      class="text-muted-foreground"
                      >· engine {{ row.engine }}</span
                    >
                  </td>
                  <td class="px-4 py-2.5 text-right font-mono">
                    {{ money(row.cost) }}
                  </td>
                  <td class="px-4 py-2.5 text-right font-mono">
                    {{ shortDate(row.date) }}
                  </td>
                </tr>
              </tbody>
            </table>
            <p v-else class="px-4 py-6 text-sm text-muted-foreground">
              No maintenance yet.
            </p>
          </div>
        </section>
      </div>

      <!-- Right column -->
      <div class="space-y-4">
        <section
          v-if="ac.location"
          aria-labelledby="location-title"
          :class="[card, 'space-y-3']"
        >
          <h2 id="location-title" :class="eyebrow">Location</h2>
          <div class="h-52 overflow-hidden rounded-xl border">
            <AircraftLocationMap
              :lat="ac.location.lat"
              :lon="ac.location.lon"
              :icao="ac.location.icao"
            />
          </div>
          <dl class="divide-y text-sm">
            <div class="flex justify-between gap-4 py-2">
              <dt class="text-foreground-2">Parked at</dt>
              <dd class="text-right">
                <AirportLink :airport="ac.location" class="font-semibold" />
                {{ ac.location.name }}
              </dd>
            </div>
            <div class="flex justify-between gap-4 py-2">
              <dt class="text-foreground-2">Home hub</dt>
              <dd class="text-right">
                <template v-if="ac.hub">
                  <AirportLink :airport="ac.hub" class="font-semibold" />
                  {{ ac.hub.name }}
                </template>
                <template v-else>—</template>
              </dd>
            </div>
          </dl>
        </section>

        <section
          aria-labelledby="flights-title"
          class="overflow-hidden rounded-2xl border bg-card shadow-card"
        >
          <header class="flex items-center justify-between border-b px-4 py-3">
            <h2 id="flights-title" class="text-sm font-bold">Recent flights</h2>
            <Link
              :href="logbook()"
              prefetch="hover"
              class="flex items-center gap-1 text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
            >
              Logbook <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
          </header>
          <ul v-if="recentFlights.length" class="divide-y">
            <li v-for="f in recentFlights" :key="f.id">
              <component
                :is="f.isMine ? Link : 'div'"
                v-bind="
                  f.isMine
                    ? { href: logbookDetail(f.id), prefetch: 'hover' }
                    : {}
                "
                :class="[
                  'flex items-center justify-between gap-3 px-4 py-2.5',
                  f.isMine && 'hover:bg-sunken',
                ]"
              >
                <div class="min-w-0">
                  <p class="font-mono font-semibold">
                    {{ f.departure ?? '—' }} → {{ f.arrival ?? '—' }}
                  </p>
                  <p class="font-mono text-xs text-muted-foreground">
                    {{ shortDate(f.submittedAt) }} · {{ hhmm(f.flightTime) }} ·
                    {{ nm(f.distance) }}
                  </p>
                </div>
                <Badge
                  v-if="f.landingBand"
                  :class="['border-transparent', bandBadge(f.landingBand)]"
                >
                  {{ f.landingBand }}
                </Badge>
              </component>
            </li>
          </ul>
          <p v-else class="px-4 py-6 text-sm text-muted-foreground">
            No flights in it yet.
          </p>
        </section>

        <section aria-labelledby="specs-title" :class="card">
          <h2 id="specs-title" :class="eyebrow">
            Specs<template v-if="specs.variant">
              · {{ specs.variant }}</template
            >
          </h2>
          <dl class="mt-2 divide-y text-sm">
            <div
              v-for="s in specRows"
              :key="s.label"
              class="flex justify-between gap-4 py-2"
            >
              <dt class="text-foreground-2">{{ s.label }}</dt>
              <dd class="font-mono">{{ s.value }}</dd>
            </div>
          </dl>
        </section>
      </div>
    </div>
  </div>
</template>

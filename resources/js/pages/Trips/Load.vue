<script setup lang="ts">
import { Deferred, Head, Link, router, useForm } from '@inertiajs/vue3'
import { useIntervalFn, useNow, useStorage } from '@vueuse/core'
import { AlertTriangle, ArrowRight, Plus, Search } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'

import AirportLink from '@/components/airport/AirportLink.vue'
import { contractTitle, loadText } from '@/components/contracts/contract'
import FormField from '@/components/forms/FormField.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import Stepper from '@/components/Stepper.vue'
import CandidateRow from '@/components/trips/CandidateRow.vue'
import DeleteTripButton from '@/components/trips/DeleteTripButton.vue'
import TripLegStrip from '@/components/trips/TripLegStrip.vue'
import TripRouteMap from '@/components/trips/TripRouteMap.vue'
import {
  type Candidate,
  type SearchScope,
  type Trip,
  type TripContract,
  type TripSearch,
  candidateFit,
  legPlans,
  planningVariant,
  tripTotals,
} from '@/components/trips/trip'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { lb, money } from '@/lib/format'
import { aircraft as aircraftStep, load, show, topUp } from '@/routes/trips'
import {
  destroy as removeContract,
  store as addContract,
} from '@/routes/trips/contracts'
import { store as addStop } from '@/routes/trips/stops'

/**
 * Step 2 of planning a trip: the load on each leg, the route, and a search
 * for contracts to add (riding the picked leg, near the route, or at an
 * airport). The search is a deferred prop, reloaded on its own.
 */
const props = defineProps<{
  trip: Trip
  search: TripSearch
  radii: number[]
  candidates?: Candidate[]
}>()

const now = useNow({ scheduler: (cb) => useIntervalFn(cb, 60_000) })
const variant = computed(() => planningVariant(props.trip))
const plans = computed(() => legPlans(props.trip))
const totals = computed(() => tripTotals(plans.value, variant.value))
const hasLegs = computed(() => props.trip.legs.length > 0)

// --- Search -------------------------------------------------------------------

const leg = ref<number | null>(hasLegs.value ? props.search.leg : null)
const scope = ref<SearchScope>(props.search.scope)
const savedRadius = useStorage('bd-trip-radius', 25)
const radius = ref(props.search.radius)
const icao = ref(props.search.icao)
const radiusChoice = computed({
  get: () => String(radius.value),
  set: (r: string) => (radius.value = Number(r)),
})

function reload() {
  router.get(
    load.url(props.trip.id),
    {
      scope: scope.value,
      leg: leg.value ?? 0,
      radius: radius.value,
      ...(scope.value === 'anywhere' && icao.value ? { icao: icao.value } : {}),
    },
    {
      only: ['candidates', 'search'],
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

watch([leg, scope], reload)

// Contracts are only made when asked for. If the airports this search uses
// (the stops ahead, or the airport searched for) are low, ask for more, as
// Find contracts does (loading this page never writes); the redirect back
// reloads the results.
const generating = ref(false)
watch(
  () =>
    props.search.needs_contracts
      ? `${props.search.scope}:${props.search.icao}:${props.trip.stops.map((s) => s.id).join(',')}`
      : null,
  (key) => {
    if (!key) return
    generating.value = true
    router.post(
      topUp.url(props.trip.id),
      { scope: props.search.scope, icao: props.search.icao || null },
      {
        only: ['candidates', 'search'],
        preserveState: true,
        preserveScroll: true,
        // Not cancelled by the radius restored on load, or a filter change.
        async: true,
        onFinish: () => (generating.value = false),
      }
    )
  },
  { immediate: true }
)
watch(radius, (r) => {
  savedRadius.value = r
  reload()
})

// Use the radius remembered on this device when the URL doesn't give one.
onMounted(() => {
  const inUrl = new URLSearchParams(window.location.search).has('radius')
  if (!inUrl && props.radii.includes(savedRadius.value))
    radius.value = savedRadius.value
})

// After a change to the trip the legs may move: keep the picked leg valid.
watch(
  () => props.trip.legs.length,
  (n) => {
    if (n === 0) leg.value = null
    else if (leg.value === null || leg.value >= n)
      leg.value = Math.max(props.trip.reached, Math.min(n - 1, leg.value ?? 0))
  }
)

const scopes = computed(() => [
  ...(hasLegs.value && leg.value !== null
    ? [{ value: 'leg' as const, label: `Rides leg ${leg.value + 1}` }]
    : []),
  {
    value: 'trip' as const,
    label: hasLegs.value
      ? 'Along the trip'
      : `Near ${props.trip.stops[0]?.airport.identifier ?? 'start'}`,
  },
  { value: 'anywhere' as const, label: 'Search an airport' },
])

// Contracts that fit first, keeping the server's order (least detour) within each
const fitOrder = { fits: 0, noRoom: 1, tooHeavy: 2 } as const
const found = computed(() =>
  (props.candidates ?? [])
    .map((c) => ({
      c,
      fit: variant.value ? candidateFit(c, plans.value, variant.value) : null,
    }))
    .sort(
      (a, b) => (a.fit ? fitOrder[a.fit] : 0) - (b.fit ? fitOrder[b.fit] : 0)
    )
)

// The contract shown as a ghost on the map; gone once it leaves the results
// (added, or a new search).
const previewId = ref<number | null>(null)
const previewRoute = computed(() => {
  const c = props.candidates?.find((x) => x.contract.id === previewId.value)
  return c
    ? { from: c.contract.current_airport, to: c.contract.arr_airport }
    : null
})

const picked = computed(() =>
  leg.value === null ? null : (plans.value[leg.value] ?? null)
)

// --- Changes ------------------------------------------------------------------

const busyId = ref<number | null>(null)

function add(c: Candidate) {
  busyId.value = c.contract.id
  router.post(
    addContract.url({ trip: props.trip.id, contract: c.contract.id }),
    {},
    { preserveScroll: true, onFinish: () => (busyId.value = null) }
  )
}

function remove(c: TripContract) {
  busyId.value = c.id
  router.delete(removeContract.url({ trip: props.trip.id, contract: c.id }), {
    preserveScroll: true,
    onFinish: () => (busyId.value = null),
  })
}

// A new stop goes after a stop the trip hasn't left yet; the last by default.
const stopForm = useForm({ icao: '', after: '' })
const addingStop = ref(false)
const stopsAhead = computed(() =>
  props.trip.stops
    .map((s, i) => ({ value: String(i), label: s.airport.identifier }))
    .slice(props.trip.reached)
)
function openStopForm() {
  stopForm.after = String(props.trip.stops.length - 1)
  addingStop.value = true
}
function submitStop() {
  stopForm
    .transform((data) => ({
      icao: data.icao,
      position: Number(data.after) + 1,
    }))
    .post(addStop.url(props.trip.id), {
      preserveScroll: true,
      onSuccess: () => {
        stopForm.reset()
        addingStop.value = false
      },
    })
}

// --- The picked leg's load -----------------------------------------------------

const byId = computed(() => new Map(props.trip.contracts.map((c) => [c.id, c])))
const onLeg = computed(() =>
  (picked.value?.leg.on_board ?? [])
    .map((id) => byId.value.get(id))
    .filter((c): c is TripContract => !!c)
)
function legRole(c: TripContract): string {
  const p = picked.value
  if (!p) return ''
  if (p.leg.board.includes(c.id) && p.leg.leave.includes(c.id))
    return 'This leg only'
  if (p.leg.board.includes(c.id)) return `Loads at ${p.from.identifier}`
  if (p.leg.leave.includes(c.id)) return `Unloads at ${p.to.identifier}`
  return 'Riding through'
}
const offRoute = computed(() =>
  props.trip.off_route
    .map((id) => byId.value.get(id))
    .filter((c): c is TripContract => !!c)
)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="`${trip.name} · Load`" />

  <div class="space-y-3 pb-20">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <h1 class="text-base font-bold">{{ trip.name }}</h1>
        <Stepper
          label="Trip planning steps"
          :current="1"
          :steps="[
            {
              label: 'Aircraft',
              detail: trip.aircraft?.registration,
              href: ['draft', 'planned'].includes(trip.status)
                ? aircraftStep.url(trip.id)
                : undefined,
            },
            { label: 'Load' },
            { label: 'Review & dispatch', href: show.url(trip.id) },
          ]"
        />
      </div>
      <p
        v-if="trip.aircraft && variant"
        class="font-mono text-sm text-foreground-2"
      >
        {{ trip.aircraft.registration }} · {{ lb(variant.cargo_capacity) }}
        payload
      </p>
    </div>

    <p v-if="trip.status === 'planned'" class="text-sm text-foreground-2">
      This trip is planned. Changing it puts it back to draft until you finalise
      it again on Review.
    </p>

    <TripLegStrip v-model:selected="leg" :trip="trip" :plans="plans" />
    <p v-if="!hasLegs" class="text-sm text-foreground-2">
      Your trip starts at
      <AirportLink v-if="trip.stops[0]" :airport="trip.stops[0].airport" />. Add
      a contract or a stop to make the first leg.
    </p>

    <div
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:items-stretch"
    >
      <!-- Map and stops -->
      <section
        aria-labelledby="route-title"
        class="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 id="route-title" :class="eyebrow">Route</h2>
          <Button
            v-if="!addingStop"
            variant="outline"
            size="sm"
            @click="openStopForm"
          >
            <Plus aria-hidden="true" /> Add stop
          </Button>
        </div>
        <form
          v-if="addingStop"
          class="flex flex-wrap items-end gap-2"
          @submit.prevent="submitStop"
        >
          <FormField
            id="stop-icao"
            class="flex-1"
            label="New stop"
            :error="stopForm.errors.icao"
          >
            <template #default="{ id, invalid, describedby }">
              <Input
                :id="id"
                v-model="stopForm.icao"
                class="font-mono uppercase"
                placeholder="ICAO"
                autocomplete="off"
                :aria-invalid="invalid"
                :aria-describedby="describedby"
              />
            </template>
          </FormField>
          <FormField id="stop-after" label="After">
            <template #default="{ id }">
              <Select v-model="stopForm.after">
                <SelectTrigger :id="id" class="w-28 bg-surface font-mono">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="o in stopsAhead"
                    :key="o.value"
                    :value="o.value"
                    class="font-mono"
                    >{{ o.label }}</SelectItem
                  >
                </SelectContent>
              </Select>
            </template>
          </FormField>
          <Button
            type="submit"
            variant="outline"
            :disabled="stopForm.processing"
            >Add</Button
          >
          <Button type="button" variant="ghost" @click="addingStop = false"
            >Cancel</Button
          >
        </form>
        <div class="h-80 overflow-hidden rounded-xl lg:h-[28rem]">
          <TripRouteMap
            :preview="previewRoute"
            :stops="trip.stops"
            :reached="trip.reached"
            :selected="leg"
          />
        </div>
      </section>

      <!-- On wide screens this column is as tall as the route card, and the
           search results scroll in what's left of it. -->
      <div class="lg:relative">
        <div class="flex flex-col gap-4 lg:absolute lg:inset-0">
          <!-- Contracts off the route -->
          <section
            v-if="offRoute.length"
            class="shrink-0 rounded-2xl border border-warn/40 bg-warn-soft p-4 text-sm"
            aria-labelledby="off-route-title"
          >
            <h2
              id="off-route-title"
              class="flex items-center gap-2 font-semibold text-warn"
            >
              <AlertTriangle class="size-4" aria-hidden="true" />
              Not on the route in order
            </h2>
            <ul class="mt-2 space-y-1">
              <li
                v-for="c in offRoute"
                :key="c.id"
                class="flex items-center justify-between gap-2"
              >
                <span>
                  {{ contractTitle(c) }}
                  <span class="font-mono text-xs"
                    ><AirportLink :airport="c.current_airport" />→<AirportLink
                      :airport="c.arr_airport"
                  /></span>
                </span>
                <Button
                  size="xs"
                  variant="ghost"
                  :disabled="busyId === c.id"
                  @click="remove(c)"
                  >Remove</Button
                >
              </li>
            </ul>
          </section>

          <!-- On board the picked leg -->
          <section
            v-if="picked"
            aria-labelledby="on-board-title"
            class="shrink-0 rounded-2xl border bg-card shadow-card"
          >
            <div class="flex items-baseline justify-between gap-2 px-4 pt-4">
              <h2 id="on-board-title" class="text-sm font-bold">
                On board leg {{ picked.leg.index + 1 }}
                <span class="ml-1 font-mono font-normal text-foreground-2"
                  >{{ picked.from.identifier }} →
                  {{ picked.to.identifier }}</span
                >
              </h2>
              <span class="font-mono text-xs text-foreground-2"
                >{{ lb(picked.load.weight) }}
                <template v-if="variant"
                  >· {{ lb(picked.freeWeight) }} free</template
                ></span
              >
            </div>
            <p
              v-if="onLeg.length === 0"
              class="px-4 py-3 text-sm text-muted-foreground"
            >
              Nothing on board yet: this leg is a deadhead.
            </p>
            <ul v-else class="mt-2 divide-y">
              <li
                v-for="c in onLeg"
                :key="c.id"
                class="flex items-center gap-3 px-4 py-2.5"
              >
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-medium">
                    {{ contractTitle(c) }}
                  </p>
                  <p class="font-mono text-xs text-foreground-2">
                    <AirportLink :airport="c.current_airport" />→<AirportLink
                      :airport="c.arr_airport"
                    />
                    · {{ loadText(c) }} · {{ legRole(c) }}
                  </p>
                </div>
                <span class="font-mono text-sm text-good">{{
                  money(c.contract_value)
                }}</span>
                <Button
                  size="xs"
                  variant="ghost"
                  :disabled="busyId === c.id || picked.flown"
                  :aria-label="`Remove ${contractTitle(c)} from the trip`"
                  @click="remove(c)"
                  >Remove</Button
                >
              </li>
            </ul>
            <p
              v-for="problem in picked.problems"
              :key="problem"
              class="border-t px-4 py-2 text-xs font-medium text-danger"
            >
              {{ problem }}
            </p>
          </section>

          <!-- Search -->
          <section
            aria-labelledby="search-title"
            class="flex min-h-0 flex-1 flex-col rounded-2xl border bg-card shadow-card"
          >
            <div class="space-y-3 px-4 pt-4">
              <h2 id="search-title" class="text-sm font-bold">
                Add contracts
                <span
                  v-if="picked && scope === 'leg'"
                  class="ml-1 font-mono font-normal text-foreground-2"
                  >{{ picked.from.identifier }} →
                  {{ picked.to.identifier }}</span
                >
              </h2>
              <div class="flex flex-wrap items-center gap-2">
                <SegmentedControl
                  v-model="scope"
                  label="Where to look"
                  :options="scopes"
                />
                <SegmentedControl
                  v-if="scope === 'trip'"
                  v-model="radiusChoice"
                  label="Distance from the route"
                  :options="
                    radii.map((r) => ({ value: String(r), label: `${r} nm` }))
                  "
                />
              </div>
              <form
                v-if="scope === 'anywhere'"
                class="flex gap-2"
                role="search"
                @submit.prevent="reload"
              >
                <label for="search-icao" class="sr-only">Airport ICAO</label>
                <Input
                  id="search-icao"
                  v-model="icao"
                  class="font-mono uppercase"
                  placeholder="Leaving from or going to (ICAO)"
                  autocomplete="off"
                />
                <Button type="submit" variant="outline">
                  <Search aria-hidden="true" /> Search
                </Button>
              </form>
            </div>

            <Deferred data="candidates">
              <template #fallback>
                <div class="space-y-2 p-4" aria-label="Loading contracts">
                  <div
                    v-for="n in 4"
                    :key="n"
                    class="h-12 animate-pulse rounded-xl bg-sunken"
                  />
                </div>
              </template>
              <!-- Scrolls on its own so the route and footer stay in view. -->
              <ul
                v-if="found.length"
                class="mt-3 max-h-[70vh] min-h-0 flex-1 divide-y overflow-y-auto overscroll-contain rounded-b-xl border-t focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:max-h-none"
                tabindex="0"
                aria-label="Contracts found"
              >
                <CandidateRow
                  v-for="{ c, fit } in found"
                  :key="c.contract.id"
                  :candidate="c"
                  :fit="fit"
                  :busy="busyId === c.contract.id"
                  :now="now"
                  :previewing="previewId === c.contract.id"
                  @preview="
                    previewId =
                      previewId === c.contract.id ? null : c.contract.id
                  "
                  @add="add(c)"
                />
              </ul>
              <p v-else class="px-4 py-4 text-sm text-muted-foreground">
                <template v-if="scope === 'anywhere' && !search.icao"
                  >Enter an airport to see contracts leaving from or going to
                  it.</template
                >
                <template
                  v-else-if="scope === 'anywhere' && !search.airport_found"
                  >There's no airport
                  <span class="font-mono">{{ search.icao }}</span>.</template
                >
                <template v-else-if="generating && scope !== 'anywhere'"
                  >Finding work along the trip…</template
                >
                <template v-else-if="scope === 'anywhere' && generating"
                  >Finding work at
                  <span class="font-mono">{{ search.icao }}</span>…</template
                >
                <template v-else-if="scope === 'anywhere'"
                  >No contracts leave from or go to
                  <span class="font-mono">{{ search.icao }}</span> right
                  now.</template
                >
                <template v-else-if="scope === 'leg'"
                  >Nothing rides this leg on the route as it is. Try Along the
                  trip, or search an airport.</template
                >
                <template v-else
                  >No contracts found. Try a wider distance, or search an
                  airport.</template
                >
              </p>
            </Deferred>
          </section>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div
      class="sticky bottom-3 z-10 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-2xl border bg-card px-4 py-3 shadow-card"
    >
      <span class="text-sm text-muted-foreground">Trip so far</span>
      <span class="font-mono text-sm font-semibold"
        >{{ trip.contracts.length }}
        {{ trip.contracts.length === 1 ? 'contract' : 'contracts' }}</span
      >
      <span v-if="variant" class="font-mono text-sm font-semibold"
        >Avg load {{ Math.round(totals.averageLoad * 100) }}%</span
      >
      <span class="font-mono text-sm font-semibold text-good">{{
        money(totals.pay)
      }}</span>
      <DeleteTripButton :trip="trip" class="ml-auto" />
      <Button as-child size="lg" class="text-[15px]">
        <Link :href="show(trip.id)">
          Review trip <ArrowRight aria-hidden="true" />
        </Link>
      </Button>
    </div>
  </div>
</template>

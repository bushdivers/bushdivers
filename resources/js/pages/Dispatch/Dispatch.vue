<script setup lang="ts">
import {
  Head,
  Link,
  setLayoutProps,
  useForm,
  useHttp,
  usePage,
} from '@inertiajs/vue3'
import { useIntervalFn, useNow } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import type { AirportInfo } from '@/components/airport/airport'
import AircraftPicker from '@/components/dispatch/AircraftPicker.vue'
import CargoList, {
  type NearestWork,
} from '@/components/dispatch/CargoList.vue'
import DispatchFooter from '@/components/dispatch/DispatchFooter.vue'
import FuelWeightPanel from '@/components/dispatch/FuelWeightPanel.vue'
import RouteHeader from '@/components/dispatch/RouteHeader.vue'
import {
  type DispatchAircraft,
  type DispatchContract,
  type Suggestion,
  type Tour,
  type Variant,
  cargoSuggestions,
  checklist,
  defaultVariant,
  estimatedPay,
  fuelPlan,
  loadOf,
  maxFuelLoad,
  needsMaintenance,
  sourceOf,
  takeoffWeight,
} from '@/components/dispatch/dispatch'
import { bearing } from '@/lib/geo'
import { search as airportSearch } from '@/routes/airport'
import { create as createDispatch } from '@/routes/dispatch'
import { show as showTrip } from '@/routes/trips'

const props = defineProps<{
  cargo: { cargoAtAirport: DispatchContract[] }
  aircraft: DispatchAircraft[]
  airport: AirportInfo
  tours: Tour[]
  /** The pilot's last flight, when they're still where it landed. */
  lastPirep: {
    aircraft_id: number
    is_rental: boolean
    tour_id: number | null
  } | null
  suggestions: Suggestion[]
  nearestWork?: NearestWork | null
  /** A trip's next leg to fill in (?trip=ID), when the pilot is at its start. */
  tripLeg: {
    trip_id: number
    name: string
    leg: number
    legs: number
    destination: string
    aircraft_id: number | null
    is_rental: boolean
    fleet_variant_id: number | null
    contracts: number[]
  } | null
}>()

// On wide, tall windows the page fits the window and each column scrolls
// on its own (the `columns` variant); otherwise the page scrolls.
setLayoutProps({ fitViewport: true })

const page = usePage()
const userId = computed(() => page.props.auth.user?.id ?? 0)
const now = useNow({ scheduler: (cb) => useIntervalFn(cb, 60_000) })

// --- Flight type ----------------------------------------------------------------

const flightType = ref<'standard' | 'tour'>('standard')
const tourId = ref<number | null>(null)
watch(flightType, (type) => {
  tourId.value =
    type === 'tour' ? (tourId.value ?? props.tours[0]?.id ?? null) : null
})
const tour = computed(
  () => props.tours.find((t) => t.id === tourId.value) ?? null
)

// --- Aircraft -------------------------------------------------------------------

const selected = ref<DispatchAircraft | null>(null)
const variant = ref<Variant | null>(null)
const forceEmpty = computed(
  () => selected.value !== null && needsMaintenance(selected.value)
)
const onboard = computed(() => Number(selected.value?.fuel_onboard ?? 0))

// --- Destination ----------------------------------------------------------------

type FoundAirport = AirportInfo & { distance: number }
const destination = ref('')
const lookup = useHttp<Record<string, never>, { airport: FoundAirport | null }>(
  {}
)
const found = ref<FoundAirport | null>(null)
const lookupError = ref<string | null>(null)

async function setDestination(icao: string) {
  destination.value = icao
  found.value = null
  lookupError.value = null
  lookup.cancel()
  try {
    const { airport } = await lookup.get(
      airportSearch.url(icao, {
        query: { user: 1, distanceFrom: props.airport.id },
      })
    )
    if (destination.value !== icao) return
    if (airport) found.value = airport
    else {
      lookupError.value = `${icao} isn't an airport you can fly to`
      destination.value = ''
    }
  } catch {
    if (destination.value === icao)
      lookupError.value = 'Couldn’t look that up. Try again.'
  }
}
const destinationInfo = computed(() =>
  found.value
    ? {
        identifier: found.value.identifier,
        name: found.value.name,
        distance: Math.round(Number(found.value.distance)),
        heading: bearing(props.airport, found.value),
      }
    : null
)

// --- Cargo ----------------------------------------------------------------------

const contracts = computed(() => props.cargo.cargoAtAirport)
const selectedIds = ref<number[]>([])
const flyEmpty = ref(false)
const chosen = computed(() =>
  flyEmpty.value
    ? []
    : contracts.value.filter((c) => selectedIds.value.includes(c.id))
)
const load = computed(() => loadOf(chosen.value))

// Contracts that are split, shared or gone drop out of the selection.
watch(contracts, (list) => {
  selectedIds.value = selectedIds.value.filter((id) =>
    list.some((c) => c.id === id)
  )
})
// The first cargo picked sets the destination, if there isn't one yet.
watch(selectedIds, (ids, before) => {
  const added = ids.find((id) => !before.includes(id))
  const c = contracts.value.find((x) => x.id === added)
  if (c && !destination.value) setDestination(c.arr_airport.identifier)
})
watch(forceEmpty, (force) => {
  if (force) flyEmpty.value = true
})

function reposition(icao: string) {
  flyEmpty.value = true
  setDestination(icao)
}

const suggestions = computed(() => [
  ...cargoSuggestions(chosen.value),
  ...props.suggestions.filter(
    (s) => s.type !== 'tour' || s.tour_id === tourId.value
  ),
])

// --- Fuel and weight ------------------------------------------------------------

const fuel = ref(0)
const maxFuel = computed(() =>
  selected.value && variant.value
    ? maxFuelLoad(
        props.airport,
        selected.value.fleet.fuel_type,
        onboard.value,
        variant.value.fuel_capacity
      )
    : 0
)
// A new aircraft starts with what's in its tanks; a smaller variant trims it.
watch(selected, () => (fuel.value = onboard.value))
watch(maxFuel, (max) => (fuel.value = Math.min(fuel.value, Math.max(max, 0))))

const plan = computed(() =>
  selected.value && destinationInfo.value
    ? fuelPlan(selected.value.fleet, destinationInfo.value.distance)
    : null
)
const takeoff = computed(() =>
  selected.value && variant.value
    ? takeoffWeight(
        variant.value,
        load.value,
        selected.value.fleet.fuel_type,
        fuel.value
      )
    : null
)

// --- Filing ---------------------------------------------------------------------

const checks = computed(() =>
  checklist({
    aircraft: selected.value,
    source: selected.value ? sourceOf(selected.value, userId.value) : null,
    variant: variant.value,
    // A destination counts once it's been found.
    destination: found.value ? destination.value : '',
    departure: props.airport.identifier,
    cargo: chosen.value,
    flyEmpty: flyEmpty.value,
    fuel: fuel.value,
    maxFuel: maxFuel.value,
    takeoff: takeoff.value,
    pax: load.value.pax,
    tour: tour.value,
  })
)
const pay = computed(() => estimatedPay(chosen.value, destination.value))

const form = useForm({})
function file() {
  form
    .transform(() => ({
      aircraft: selected.value?.registration,
      fleet_variant_id: variant.value?.id,
      destination: destination.value,
      fuel: fuel.value,
      cargo: chosen.value.map((c) => c.id),
      is_empty: flyEmpty.value,
      tour: tour.value?.id ?? null,
      trip: props.tripLeg?.trip_id ?? null,
    }))
    .submit(createDispatch(), { preserveScroll: true, preserveState: true })
}

// --- Start where the last flight left off -------------------------------------

if (props.lastPirep) {
  const last = props.lastPirep
  const ac = props.aircraft.find(
    (a) =>
      a.id === last.aircraft_id &&
      Boolean(a.rental_airport_id) === last.is_rental
  )
  if (last.tour_id && props.tours.some((t) => t.id === last.tour_id)) {
    flightType.value = 'tour'
    tourId.value = last.tour_id
  }
  if (ac) {
    selected.value = ac
    variant.value = defaultVariant(ac)
    fuel.value = Number(ac.fuel_onboard)
  }
}

// --- Or with the aircraft asked for (?aircraft=REG, from My aircraft) ----------

const query = new URLSearchParams(page.url.split('?')[1] ?? '')
const asked = query.get('aircraft')
const askedAircraft = asked
  ? props.aircraft.find((a) => a.registration === asked)
  : undefined
if (askedAircraft) {
  selected.value = askedAircraft
  variant.value = defaultVariant(askedAircraft)
  fuel.value = Number(askedAircraft.fuel_onboard)
}

// --- Or on the tour asked for (?tour=ID, from a tour's page) --------------------
// Flown as a tour flight to the tour's next checkpoint. A tour the pilot
// isn't flying is ignored.

const askedTour = props.tours.find((t) => t.id === Number(query.get('tour')))
if (askedTour) {
  flightType.value = 'tour'
  tourId.value = askedTour.id
  const next = props.suggestions.find(
    (s) => s.type === 'tour' && s.tour_id === askedTour.id
  )
  if (next) setDestination(next.identifier)
}

// --- Or a trip's next leg (?trip=ID, from the trip's Review) -------------------
// The planning aircraft and variant, the leg's destination and the trip's
// contracts on board for it. Fuel is left to the pilot, as for any flight.

if (props.tripLeg) {
  const leg = props.tripLeg
  const ac = props.aircraft.find(
    (a) =>
      a.id === leg.aircraft_id && Boolean(a.rental_airport_id) === leg.is_rental
  )
  if (ac) {
    selected.value = ac
    variant.value =
      ac.fleet.variants.find((v) => v.id === leg.fleet_variant_id) ??
      defaultVariant(ac)
    fuel.value = Number(ac.fuel_onboard)
  }
  selectedIds.value = contracts.value
    .filter((c) => leg.contracts.includes(c.id))
    .map((c) => c.id)
  flyEmpty.value = selectedIds.value.length === 0
  setDestination(leg.destination)
}
</script>

<template>
  <Head title="Dispatch" />

  <div class="flex flex-col gap-4 columns:h-[calc(100dvh-4rem)]">
    <p
      v-if="tripLeg"
      class="shrink-0 rounded-2xl border border-info/30 bg-info-soft px-4 py-2.5 text-sm"
    >
      Leg <span class="font-mono">{{ tripLeg.leg + 1 }}</span> of
      <span class="font-mono">{{ tripLeg.legs }}</span> ·
      <span class="font-semibold">{{ tripLeg.name }}</span>
      <Link
        :href="showTrip(tripLeg.trip_id)"
        class="ml-2 font-semibold text-primary-text underline-offset-4 hover:underline"
        >View trip</Link
      >
    </p>
    <RouteHeader
      v-model:flight-type="flightType"
      v-model:tour-id="tourId"
      class="shrink-0"
      :departure="airport"
      :destination="destination"
      :destination-info="destinationInfo"
      :looking-up="lookup.processing"
      :lookup-error="lookupError"
      :ete-minutes="plan?.eteMinutes ?? null"
      :suggestions="suggestions"
      :tours="tours"
      @destination="setDestination"
    />

    <div
      class="grid items-start gap-4 lg:grid-cols-[minmax(240px,280px)_1fr] xl:grid-cols-[minmax(240px,280px)_1fr_300px] columns:min-h-0 columns:flex-1 columns:grid-rows-[minmax(0,1fr)] columns:items-stretch"
    >
      <AircraftPicker
        v-model:selected="selected"
        v-model:variant="variant"
        :aircraft="props.aircraft"
        :user-id="userId"
        :departure="airport.identifier"
      />
      <CargoList
        v-model:selected-ids="selectedIds"
        v-model:fly-empty="flyEmpty"
        :airport="airport"
        :contracts="contracts"
        :variant="variant"
        :destination="found ? destination : ''"
        :force-empty="forceEmpty"
        :cruise-speed="selected?.fleet.cruise_speed ?? null"
        :nearest-work="nearestWork"
        :now="now"
        @reposition="reposition"
      />
      <FuelWeightPanel
        v-model:fuel="fuel"
        class="lg:col-start-2 xl:col-start-auto"
        :airport="airport"
        :aircraft="selected"
        :variant="variant"
        :plan="plan"
        :max-fuel="maxFuel"
        :takeoff="takeoff"
        :pax="load.pax"
      />
    </div>

    <DispatchFooter
      class="shrink-0"
      :checks="checks"
      :pay="pay"
      :processing="form.processing"
      @file="file"
    />
  </div>
</template>

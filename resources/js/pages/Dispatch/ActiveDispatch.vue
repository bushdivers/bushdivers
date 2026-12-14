<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { Plane } from '@lucide/vue'
import { computed } from 'vue'

import {
  type AirportInfo,
  type Metar,
  windText,
} from '@/components/airport/airport'
import {
  type Contract,
  aircraftKind,
  contractTitle,
  loadText,
} from '@/components/contracts/contract'
import {
  type FuelType,
  type Variant,
  estimatedPay,
  fuelName,
  sourceBadge,
  takeoffWeight,
} from '@/components/dispatch/dispatch'
import TakeoffWeight from '@/components/dispatch/TakeoffWeight.vue'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { useMetar } from '@/composables/useMetar'
import { bearing, distance } from '@/lib/geo'
import { deg, gal, money, nm } from '@/lib/format'
import { download } from '@/routes'
import { cancel } from '@/routes/dispatch'
import { map as liveMap } from '@/routes/flights'
import { submit as manualPirep } from '@/routes/pireps'

/**
 * The flight that's been filed: where it goes, what's on board and what to
 * do next. Read-only; the pilot flies it with Bush Tracker, or cancels.
 */
type ActiveContract = Pick<
  Contract,
  'id' | 'cargo_type' | 'cargo' | 'cargo_qty' | 'payload' | 'contract_value'
> & { arr_airport: AirportInfo }

interface ActiveAircraft {
  id: number
  registration: string
  owner_id?: number
  rental_airport_id?: number
  fleet: {
    manufacturer: string
    name: string
    type: string
    fuel_type: FuelType
  }
}

interface ActivePirep {
  id: string
  /** `App\Models\Enums\PirepState`: 1 filed, 2 in flight. */
  state: number
  planned_fuel: number | string
  is_empty: boolean
  tour: { id: number; title: string } | null
  variant: Variant | null
  dep_airport: AirportInfo
  arr_airport: AirportInfo
}

const props = defineProps<{
  pirep: ActivePirep
  aircraft: ActiveAircraft
  cargo: ActiveContract[]
  /** lb, passengers at the standard weight. */
  cargoWeight: number
  passengerCount: number
}>()

const page = usePage()
const userId = computed(() => page.props.auth.user?.id ?? 0)

const from = computed(() => props.pirep.dep_airport)
const to = computed(() => props.pirep.arr_airport)
const inFlight = computed(() => props.pirep.state === 2)

const routeStats = computed(
  () =>
    `${nm(distance(from.value, to.value))} · ${deg(bearing(from.value, to.value))}`
)

const depMetar = useMetar(() => from.value.identifier)
const arrMetar = useMetar(() => to.value.identifier)
// Flight category and wind, leaving out what the report doesn't give.
const weatherLine = (m: Metar | null | undefined): string[] =>
  m
    ? [m.flight_category, windText(m)].filter(
        (part): part is string => Boolean(part) && part !== '—'
      )
    : []

const source = computed(
  () => sourceBadge[aircraftKind(props.aircraft, userId.value)]
)
const fuelType = computed(() => props.aircraft.fleet.fuel_type)
const fuel = computed(() => Number(props.pirep.planned_fuel))
const takeoff = computed(() =>
  props.pirep.variant
    ? takeoffWeight(
        props.pirep.variant,
        { weight: props.cargoWeight, pax: props.passengerCount },
        fuelType.value,
        fuel.value
      )
    : null
)
const pay = computed(() => estimatedPay(props.cargo, to.value.identifier))

const cancelText = computed(
  () =>
    `The flight to ${to.value.identifier} is removed${inFlight.value ? ' and its progress so far is lost' : ''}. The cargo goes back to the contracts list. This can't be undone.`
)

const cancelForm = useForm({ pirep: props.pirep.id })
const cancelDispatch = () => cancelForm.submit(cancel())
</script>

<template>
  <Head title="Active dispatch" />

  <div class="space-y-4">
    <!-- Route -->
    <section
      aria-labelledby="active-title"
      class="grid gap-x-6 gap-y-4 rounded-2xl border bg-card p-4 shadow-card lg:grid-cols-[auto_auto_1fr_auto] lg:items-center lg:px-5"
    >
      <div class="space-y-2">
        <h1
          id="active-title"
          class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
        >
          Dispatch · active flight
        </h1>
        <div class="flex flex-wrap gap-1.5">
          <Badge
            :class="[
              'border-transparent',
              inFlight ? 'bg-good-soft text-good' : 'bg-info-soft text-info',
            ]"
          >
            {{ inFlight ? 'In flight' : 'Filed' }}
          </Badge>
          <Badge
            v-if="pirep.tour"
            class="border-transparent bg-primary-soft text-primary-text"
          >
            Tour · {{ pirep.tour.title }}
          </Badge>
        </div>
      </div>

      <div>
        <p class="font-mono text-[32px] leading-none font-semibold">
          <span class="sr-only">From </span>{{ from.identifier }}
        </p>
        <p class="mt-1.5 text-sm text-foreground-2">
          {{ from.name }}
          <template v-for="part in weatherLine(depMetar)" :key="part">
            · <span class="font-mono">{{ part }}</span>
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
          <span class="sr-only">To </span>{{ to.identifier }}
        </p>
        <p class="mt-1.5 text-sm text-foreground-2">
          {{ to.name }}
          <template v-for="part in weatherLine(arrMetar)" :key="part">
            · <span class="font-mono">{{ part }}</span>
          </template>
        </p>
      </div>
    </section>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_320px]">
      <!-- On board -->
      <section aria-labelledby="load-title" class="space-y-2">
        <h2
          id="load-title"
          class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
        >
          On board
        </h2>
        <div class="overflow-hidden rounded-2xl border bg-card shadow-card">
          <p
            v-if="pirep.is_empty || cargo.length === 0"
            class="p-4 text-sm text-muted-foreground"
          >
            Flying empty: no cargo or passengers on this flight.
          </p>
          <ul v-else class="divide-y">
            <li
              v-for="c in cargo"
              :key="c.id"
              class="flex items-start justify-between gap-3 px-4 py-3"
            >
              <div class="min-w-0">
                <p class="text-sm font-semibold">{{ contractTitle(c) }}</p>
                <p class="mt-0.5 font-mono text-xs text-muted-foreground">
                  → {{ c.arr_airport.identifier }} · {{ loadText(c) }}
                  <template v-if="c.arr_airport.identifier !== to.identifier">
                    <br /><span class="font-sans text-foreground-2">
                      Unloaded at {{ to.identifier }}, to go on later
                    </span>
                  </template>
                </p>
              </div>
              <span class="font-mono text-base font-semibold text-good">
                {{ money(c.contract_value) }}
              </span>
            </li>
          </ul>
        </div>
      </section>

      <div class="space-y-4">
        <!-- Aircraft, fuel and weight -->
        <section aria-labelledby="aircraft-title" class="space-y-2">
          <h2
            id="aircraft-title"
            class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
          >
            Aircraft
          </h2>
          <div class="rounded-2xl border bg-card shadow-card">
            <div class="space-y-1 p-4">
              <p class="flex items-center justify-between gap-2">
                <span class="font-mono text-base font-semibold">{{
                  aircraft.registration
                }}</span>
                <Badge :class="['border-transparent', source.class]">
                  {{ source.label }}
                </Badge>
              </p>
              <p class="text-sm">
                {{ aircraft.fleet.manufacturer }} {{ aircraft.fleet.name }}
              </p>
              <p v-if="pirep.variant" class="text-xs text-muted-foreground">
                {{ pirep.variant.name }}
              </p>
              <p class="pt-1 font-mono text-xs text-foreground-2">
                {{ gal(fuel) }} {{ fuelName(fuelType) }} loaded
              </p>
            </div>
            <TakeoffWeight
              v-if="takeoff && pirep.variant"
              class="border-t p-4"
              :takeoff="takeoff"
              :variant="pirep.variant"
              :pax="passengerCount"
            />
          </div>
        </section>

        <!-- Next -->
        <section
          aria-labelledby="next-title"
          class="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
          <div class="flex items-baseline justify-between gap-2">
            <h2 id="next-title" class="text-sm font-semibold">Next</h2>
            <p class="text-right">
              <span class="text-xs text-muted-foreground">Est. pay </span>
              <span class="font-mono text-xl font-semibold text-good">{{
                money(pay)
              }}</span>
            </p>
          </div>
          <p v-if="inFlight" class="text-sm text-foreground-2">
            Bush Tracker is recording this flight. Follow it on the
            <Link
              :href="liveMap()"
              class="font-semibold text-primary-text underline-offset-4 hover:underline"
              >Live map</Link
            >.
          </p>
          <p v-else class="text-sm text-foreground-2">
            Load {{ aircraft.registration }} at
            <span class="font-mono">{{ from.identifier }}</span> in the sim and
            start the flight in Bush Tracker. Don't have it?
            <a
              :href="download().url"
              class="font-semibold text-primary-text underline-offset-4 hover:underline"
              >Download Bush Tracker</a
            >.
          </p>

          <div class="flex flex-wrap gap-2 pt-1">
            <Button as-child variant="outline" size="sm">
              <Link :href="manualPirep()">Submit a manual pirep</Link>
            </Button>
            <AlertDialog>
              <AlertDialogTrigger as-child>
                <Button
                  variant="ghost"
                  size="sm"
                  class="text-danger hover:bg-danger-soft hover:text-danger"
                >
                  Cancel dispatch
                </Button>
              </AlertDialogTrigger>
              <AlertDialogContent>
                <AlertDialogHeader>
                  <AlertDialogTitle>Cancel this dispatch?</AlertDialogTitle>
                  <AlertDialogDescription>
                    {{ cancelText }}
                  </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                  <AlertDialogCancel>Keep flight</AlertDialogCancel>
                  <AlertDialogAction
                    class="bg-danger text-white hover:bg-danger/90"
                    :disabled="cancelForm.processing"
                    @click="cancelDispatch"
                  >
                    Cancel dispatch
                  </AlertDialogAction>
                </AlertDialogFooter>
              </AlertDialogContent>
            </AlertDialog>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

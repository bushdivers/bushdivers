<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import { Circle } from '@lucide/vue'
import { computed } from 'vue'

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
import { money, shortDate } from '@/lib/format'
import { dispatch } from '@/routes'
import { end, extend } from '@/routes/rentals'

import {
  type ActiveFlight,
  type AirportRef,
  type RentalCharges,
  aircraftStatus,
  rentalPeriod,
  toneText,
} from './aircraft'
import AircraftImage from './AircraftImage.vue'

/** One aircraft the pilot is renting: where it is, its terms and costs. */
export interface RentedAircraft {
  id: number
  registration: string
  type: string
  name: string
  imageUrl: string | null
  location: AirportRef | null
  returnTo: AirportRef | null
  fuelOnboard: number
  fuelType: 1 | 2
  rate: number
  flight: ActiveFlight
  startedAt: string | null
  returnBy: string | null
  returnCharges: RentalCharges
  /** Charged on return away from the rental airport. */
  dropOffFee: number
}

const props = defineProps<{
  rental: RentedAircraft
  /** The pilot's airport: Dispatch is offered only from there. */
  here: string | null
}>()

const status = computed(() => aircraftStatus(props.rental.flight, false))
const period = computed(() =>
  rentalPeriod(props.rental.startedAt, props.rental.returnBy)
)
const canDispatch = computed(
  () =>
    !props.rental.flight &&
    props.here !== null &&
    props.rental.location?.icao === props.here
)
const awayFromHome = computed(
  () => props.rental.location?.icao !== props.rental.returnTo?.icao
)

const extendForm = useForm({})
const extendRental = () =>
  extendForm.submit(extend(props.rental.id), { preserveScroll: true })

const returnForm = useForm({})
const returnAircraft = () =>
  returnForm.submit(end(props.rental.id), { preserveScroll: true })
</script>

<template>
  <article
    class="flex flex-col rounded-2xl border bg-card p-4 shadow-card"
    :aria-labelledby="`rental-${rental.id}`"
  >
    <header class="flex items-start justify-between gap-2">
      <div class="min-w-0">
        <h3
          :id="`rental-${rental.id}`"
          class="font-mono text-xl leading-tight font-semibold"
        >
          {{ rental.registration }}
        </h3>
        <p class="truncate text-sm text-foreground-2">{{ rental.name }}</p>
      </div>
      <Badge class="border-transparent bg-warn-soft text-warn">Rental</Badge>
    </header>

    <AircraftImage :src="rental.imageUrl" class="mt-3 h-24" />

    <div class="mt-3 flex items-center justify-between gap-2 text-sm">
      <p class="min-w-0 truncate">
        <span class="font-mono font-semibold">{{
          rental.location?.icao ?? '—'
        }}</span>
        {{ rental.location?.name }}
      </p>
      <p
        :class="[
          'flex shrink-0 items-center gap-1.5 font-semibold',
          toneText[status.tone],
        ]"
      >
        <Circle class="size-2 fill-current" aria-hidden="true" />
        {{ status.label }}
      </p>
    </div>

    <dl
      class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 rounded-xl border bg-surface-2 p-3 text-xs text-muted-foreground"
    >
      <div>
        <dt>Rate</dt>
        <dd class="font-mono text-sm text-foreground">
          {{ money(rental.rate) }} / hr
        </dd>
      </div>
      <div>
        <dt>Charged so far</dt>
        <dd class="font-mono text-sm text-foreground">
          {{ money(rental.returnCharges.flown) }}
        </dd>
      </div>
      <div>
        <dt>Return to</dt>
        <dd class="text-sm text-foreground">
          <span class="font-mono font-semibold">{{
            rental.returnTo?.icao ?? '—'
          }}</span>
          {{ rental.returnTo?.name }}
        </dd>
      </div>
      <div v-if="rental.returnBy">
        <dt>Return by</dt>
        <dd
          :class="[
            'font-mono text-sm',
            period?.late ? 'text-danger' : 'text-foreground',
          ]"
        >
          {{ shortDate(rental.returnBy) }}
        </dd>
      </div>
    </dl>

    <div v-if="period" class="mt-3">
      <div class="flex items-baseline justify-between text-sm">
        <span class="text-foreground-2">Rental period</span>
        <span
          :class="[
            'font-mono',
            period.late ? 'text-danger' : 'text-foreground',
          ]"
          >{{ period.label }}</span
        >
      </div>
      <div
        class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-sunken"
        aria-hidden="true"
      >
        <div
          :class="[
            'h-full rounded-full',
            period.late ? 'bg-danger' : 'bg-warn',
          ]"
          :style="{ width: `${period.used}%` }"
        />
      </div>
    </div>

    <p class="mt-3 text-xs text-muted-foreground">
      <template v-if="rental.returnCharges.total > 0">
        Returning it now adds
        <span class="font-mono text-foreground">{{
          money(rental.returnCharges.total)
        }}</span>:
        {{
          rental.returnCharges.lines
            .map((l) => l.label.toLowerCase())
            .join(', ')
        }}.
      </template>
      <template v-else>Nothing more to pay if you return it now.</template>
      <template v-if="!awayFromHome && rental.returnTo">
        Dropping it anywhere but {{ rental.returnTo.icao }} costs
        {{ money(rental.dropOffFee) }}.
      </template>
    </p>

    <div class="mt-auto space-y-2 pt-4">
      <Button v-if="canDispatch" variant="outline" class="w-full" as-child>
        <Link :href="dispatch({ query: { aircraft: rental.registration } })">
          Dispatch
        </Link>
      </Button>
      <div class="grid grid-cols-2 gap-2">
        <Button
          v-if="rental.returnBy"
          variant="outline"
          :disabled="extendForm.processing"
          @click="extendRental"
        >
          Extend 1 day
        </Button>
        <AlertDialog>
          <AlertDialogTrigger as-child>
            <Button
              variant="outline"
              :class="!rental.returnBy && 'col-span-2'"
              :disabled="rental.flight !== null || returnForm.processing"
            >
              Return aircraft
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle
                >Return {{ rental.registration }}?</AlertDialogTitle
              >
              <AlertDialogDescription>
                The rental ends now and you can't fly it again unless you rent
                it again.
                <template v-if="rental.returnCharges.total === 0">
                  There's nothing more to pay.
                </template>
              </AlertDialogDescription>
            </AlertDialogHeader>
            <dl
              v-if="rental.returnCharges.total > 0"
              class="divide-y rounded-xl border text-sm"
            >
              <div
                v-for="line in rental.returnCharges.lines"
                :key="line.key"
                class="flex justify-between gap-4 px-3 py-2"
              >
                <dt>{{ line.label }}</dt>
                <dd class="font-mono">{{ money(line.amount) }}</dd>
              </div>
              <div
                class="flex justify-between gap-4 bg-surface-2 px-3 py-2 font-semibold"
              >
                <dt>Charged on return</dt>
                <dd class="font-mono">
                  {{ money(rental.returnCharges.total) }}
                </dd>
              </div>
            </dl>
            <AlertDialogFooter>
              <AlertDialogCancel>Keep it</AlertDialogCancel>
              <AlertDialogAction @click="returnAircraft">
                {{
                  rental.returnCharges.total > 0
                    ? `Return and pay ${money(rental.returnCharges.total)}`
                    : 'Return aircraft'
                }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>
    </div>
  </article>
</template>

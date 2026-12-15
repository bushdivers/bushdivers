<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import { Circle } from '@lucide/vue'
import { computed } from 'vue'

import { fuelName } from '@/components/dispatch/dispatch'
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
import { gal, money } from '@/lib/format'
import { dispatch } from '@/routes'
import { end } from '@/routes/rentals'

import {
  type ActiveFlight,
  type AirportRef,
  aircraftStatus,
  toneText,
} from './aircraft'
import AircraftImage from './AircraftImage.vue'

/** One aircraft the pilot is renting: where it is and what it costs. */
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
}

const props = defineProps<{
  rental: RentedAircraft
  /** The pilot's airport: Dispatch is offered only from there. */
  here: string | null
}>()

const status = computed(() => aircraftStatus(props.rental.flight, false))
const canDispatch = computed(
  () =>
    !props.rental.flight &&
    props.here !== null &&
    props.rental.location?.icao === props.here
)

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
        <dt>Fuel on board</dt>
        <dd class="font-mono text-sm text-foreground">
          {{ gal(rental.fuelOnboard) }}
          <span class="text-xs text-muted-foreground">{{
            fuelName(rental.fuelType)
          }}</span>
        </dd>
      </div>
      <div class="col-span-2">
        <dt>Return to</dt>
        <dd class="text-sm text-foreground">
          <span class="font-mono font-semibold">{{
            rental.returnTo?.icao ?? '—'
          }}</span>
          {{ rental.returnTo?.name }}
        </dd>
      </div>
    </dl>
    <p class="mt-3 text-xs text-muted-foreground">
      Charged by the flight hour after each flight. You pay for the fuel you
      load.
    </p>

    <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
      <Button v-if="canDispatch" variant="outline" as-child>
        <Link :href="dispatch({ query: { aircraft: rental.registration } })">
          Dispatch
        </Link>
      </Button>
      <p v-else class="flex items-center text-xs text-muted-foreground">
        {{
          rental.flight
            ? 'On a flight now'
            : `Dispatch from ${rental.location?.icao ?? 'its airport'}`
        }}
      </p>

      <AlertDialog>
        <AlertDialogTrigger as-child>
          <Button
            variant="outline"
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
              The rental ends now and the aircraft goes back to the rental
              company. You won't be able to fly it again unless you rent it
              again.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Keep it</AlertDialogCancel>
            <AlertDialogAction @click="returnAircraft">
              Return aircraft
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  </article>
</template>

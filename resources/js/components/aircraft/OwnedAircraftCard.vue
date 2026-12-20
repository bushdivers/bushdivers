<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { AlertTriangle, Check, Circle } from '@lucide/vue'
import { computed } from 'vue'

import { fuelName } from '@/components/dispatch/dispatch'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { gal, hours } from '@/lib/format'
import { aircraft as aircraftPage, dispatch } from '@/routes'

import {
  type ActiveFlight,
  type AircraftHealth,
  type AirportRef,
  type Tone,
  aircraftStatus,
  healthNotes,
  toneText,
} from './aircraft'
import AircraftImage from './AircraftImage.vue'
import ConditionBar from './ConditionBar.vue'

/** One aircraft the pilot owns: where it is, its condition and what's due. */
export interface OwnedAircraft {
  id: number
  registration: string
  type: string
  name: string
  imageUrl: string | null
  location: AirportRef | null
  hub: AirportRef | null
  fuelOnboard: number
  fuelType: 1 | 2
  airframeMins: number
  health: AircraftHealth
  flight: ActiveFlight
}

const props = defineProps<{
  aircraft: OwnedAircraft
  /** The pilot's airport: Dispatch is offered only from there. */
  here: string | null
}>()

const status = computed(() =>
  aircraftStatus(props.aircraft.flight, props.aircraft.health.needsMaintenance)
)
const notes = computed(() => healthNotes(props.aircraft.health).slice(0, 3))
const canDispatch = computed(
  () =>
    !props.aircraft.flight &&
    props.here !== null &&
    props.aircraft.location?.icao === props.here
)
const noteIcon = (tone: Tone) =>
  tone === 'good' ? Check : tone === 'muted' ? Circle : AlertTriangle
</script>

<template>
  <article
    class="flex flex-col rounded-2xl border bg-card p-4 shadow-card"
    :aria-labelledby="`ac-${aircraft.id}`"
  >
    <header class="flex items-start justify-between gap-2">
      <div class="min-w-0">
        <h3
          :id="`ac-${aircraft.id}`"
          class="font-mono text-xl leading-tight font-semibold"
        >
          {{ aircraft.registration }}
        </h3>
        <p class="truncate text-sm text-foreground-2">{{ aircraft.name }}</p>
      </div>
      <Badge class="border-transparent bg-primary-soft text-primary-text">
        Owned
      </Badge>
    </header>

    <AircraftImage :src="aircraft.imageUrl" class="mt-3 h-24" />

    <div class="mt-3 flex items-center justify-between gap-2 text-sm">
      <p class="min-w-0 truncate">
        <span class="font-mono font-semibold">{{
          aircraft.location?.icao ?? '—'
        }}</span>
        {{ aircraft.location?.name }}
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

    <ConditionBar :value="aircraft.health.condition" class="mt-3" />

    <dl class="mt-3 grid grid-cols-2 gap-x-4 text-xs text-muted-foreground">
      <div>
        <dt>Airframe</dt>
        <dd class="font-mono text-sm text-foreground">
          {{ hours(aircraft.airframeMins) }}
        </dd>
      </div>
      <div>
        <dt>Fuel on board</dt>
        <dd class="font-mono text-sm text-foreground">
          {{ gal(aircraft.fuelOnboard) }}
          <span class="text-xs text-muted-foreground">{{
            fuelName(aircraft.fuelType)
          }}</span>
        </dd>
      </div>
    </dl>

    <ul v-if="notes.length" class="mt-3 space-y-1 border-t pt-3 text-sm">
      <li
        v-for="note in notes"
        :key="note.text"
        :class="[
          'flex items-start gap-2',
          note.tone === 'muted' ? 'text-foreground-2' : toneText[note.tone],
        ]"
      >
        <component
          :is="noteIcon(note.tone)"
          :class="[
            'shrink-0',
            note.tone === 'muted'
              ? 'mx-[3px] mt-[7px] size-2 text-muted-foreground'
              : 'mt-0.5 size-3.5',
          ]"
          aria-hidden="true"
        />
        {{ note.text }}
      </li>
    </ul>

    <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
      <Button v-if="canDispatch" variant="outline" as-child>
        <Link :href="dispatch({ query: { aircraft: aircraft.registration } })">
          Dispatch
        </Link>
      </Button>
      <p v-else class="flex items-center text-xs text-muted-foreground">
        {{
          aircraft.flight
            ? 'On a flight now'
            : `Dispatch from ${aircraft.location?.icao ?? 'its airport'}`
        }}
      </p>
      <Button variant="outline" as-child>
        <Link :href="aircraftPage(aircraft.id)" prefetch="hover">Details</Link>
      </Button>
    </div>
  </article>
</template>

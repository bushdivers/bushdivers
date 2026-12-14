<script setup lang="ts">
import { Plane } from '@lucide/vue'
import { computed, nextTick, ref, watch } from 'vue'

import { type Metar, windText } from '@/components/airport/airport'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { useMetar } from '@/composables/useMetar'
import { deg, hhmm, nm } from '@/lib/format'

import DestinationField from './DestinationField.vue'
import type { Suggestion, Tour } from './dispatch'

/**
 * The flight in one line: where from (with the weather), the route, and
 * where to. The destination is typed or picked from suggestions; cargo
 * destinations are suggested first.
 */
export interface RouteEnd {
  identifier: string
  name: string
}

const props = defineProps<{
  departure: RouteEnd
  /** The destination as typed; `destinationInfo` once it's been found. */
  destination: string
  destinationInfo: (RouteEnd & { distance: number; heading: number }) | null
  lookingUp: boolean
  lookupError: string | null
  eteMinutes: number | null
  suggestions: Suggestion[]
  tours: Tour[]
}>()

const flightType = defineModel<'standard' | 'tour'>('flightType', {
  required: true,
})
const tourId = defineModel<number | null>('tourId', { required: true })
const emit = defineEmits<{ destination: [icao: string] }>()

const depMetar = useMetar(() => props.departure.identifier)
const arrMetar = useMetar(() => props.destinationInfo?.identifier ?? null)

// Flight category and wind, leaving out what the report doesn't give.
const weatherLine = (m: Metar | null | undefined): string[] =>
  m
    ? [m.flight_category, windText(m)].filter(
        (part): part is string => Boolean(part) && part !== '—'
      )
    : []

// The destination field: shown when there isn't one, or when changing it.
const editing = ref(!props.destination)
const field = ref<InstanceType<typeof DestinationField> | null>(null)
watch(
  () => props.destination,
  (icao) => {
    if (icao) editing.value = false
  }
)

function commit(icao: string) {
  if (icao !== props.destination) emit('destination', icao)
  else editing.value = false
}
function change() {
  editing.value = true
  nextTick(() => field.value?.focus())
}

const routeStats = computed(() => {
  const d = props.destinationInfo
  if (!d) return null
  return [
    nm(d.distance),
    deg(d.heading),
    props.eteMinutes === null ? null : `${hhmm(props.eteMinutes)} h`,
  ]
    .filter(Boolean)
    .join(' · ')
})
</script>

<template>
  <section
    aria-labelledby="dispatch-title"
    class="grid gap-x-6 gap-y-4 rounded-2xl border bg-card p-4 shadow-card lg:grid-cols-[auto_auto_1fr_auto] lg:items-center lg:px-5"
  >
    <!-- Flight type -->
    <div class="space-y-2">
      <h1
        id="dispatch-title"
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
      >
        Dispatch · next flight
      </h1>
      <fieldset class="inline-flex rounded-lg bg-sunken p-0.5">
        <legend class="sr-only">Flight type</legend>
        <label
          v-for="type in ['standard', 'tour'] as const"
          :key="type"
          :title="
            type === 'tour' && tours.length === 0
              ? 'You have no tours in progress'
              : undefined
          "
        >
          <input
            v-model="flightType"
            type="radio"
            name="flight-type"
            :value="type"
            :disabled="type === 'tour' && tours.length === 0"
            class="peer sr-only"
          />
          <span
            class="flex h-7 cursor-pointer items-center rounded-md px-3 text-sm font-medium text-muted-foreground capitalize peer-checked:bg-surface peer-checked:font-semibold peer-checked:text-foreground peer-checked:shadow-xs peer-focus-visible:ring-3 peer-focus-visible:ring-ring/50 peer-disabled:cursor-not-allowed peer-disabled:opacity-50 hover:text-foreground"
          >
            {{ type }}
          </span>
        </label>
      </fieldset>
      <Select v-if="flightType === 'tour'" v-model="tourId">
        <SelectTrigger size="sm" class="w-full bg-surface" aria-label="Tour">
          <SelectValue placeholder="Pick a tour" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem v-for="tour in tours" :key="tour.id" :value="tour.id">
            {{ tour.title }}
          </SelectItem>
        </SelectContent>
      </Select>
    </div>

    <!-- From -->
    <div>
      <p class="font-mono text-[32px] leading-none font-semibold">
        <span class="sr-only">From </span>{{ departure.identifier }}
      </p>
      <p class="mt-1.5 text-sm text-foreground-2">
        {{ departure.name }}
        <template v-for="part in weatherLine(depMetar)" :key="part">
          · <span class="font-mono">{{ part }}</span>
        </template>
      </p>
    </div>

    <!-- Route -->
    <div class="hidden min-w-24 text-center lg:block" aria-hidden="true">
      <p class="font-mono text-xs text-muted-foreground">
        {{ routeStats ?? (lookingUp ? 'Finding…' : 'No destination yet') }}
      </p>
      <div class="mt-1 flex items-center gap-2 text-primary">
        <span
          :class="[
            'flex-1 border-t-2',
            destinationInfo
              ? 'border-primary'
              : 'border-dashed border-border-strong',
          ]"
        />
        <Plane class="size-4 rotate-45" />
        <span
          :class="[
            'flex-1 border-t-2',
            destinationInfo
              ? 'border-primary'
              : 'border-dashed border-border-strong',
          ]"
        />
      </div>
    </div>
    <p v-if="routeStats" class="sr-only">Route: {{ routeStats }}</p>

    <!-- To -->
    <div class="lg:text-right">
      <DestinationField
        v-if="editing"
        ref="field"
        class="lg:inline-block lg:text-left"
        :suggestions="suggestions"
        :error="lookupError"
        @commit="commit"
      />
      <div v-else>
        <p class="font-mono text-[32px] leading-none font-semibold">
          <span class="sr-only">To </span
          >{{ destinationInfo?.identifier ?? destination }}
        </p>
        <p class="mt-1.5 text-sm text-foreground-2">
          {{ destinationInfo?.name ?? (lookingUp ? 'Finding…' : '') }}
          <template v-for="part in weatherLine(arrMetar)" :key="part">
            · <span class="font-mono">{{ part }}</span>
          </template>
          ·
          <button
            type="button"
            class="font-semibold text-primary-text underline-offset-4 hover:underline"
            @click="change"
          >
            change<span class="sr-only"> destination</span>
          </button>
        </p>
      </div>
    </div>
  </section>
</template>

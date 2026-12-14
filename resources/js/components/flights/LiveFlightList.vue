<script setup lang="ts">
import { Badge } from '@/components/ui/badge'
import { ft, kt } from '@/lib/format'

import { type LiveFlight, groupToken, isAirborne, phases } from './liveFlight'

defineProps<{ flights: LiveFlight[]; updatedLabel: string }>()
defineEmits<{ select: [id: string] }>()

function summary(flight: LiveFlight): string {
  if (isAirborne(flight.phase)) {
    return `${ft(flight.altitudeFt)} · ${kt(flight.groundSpeedKts)}`
  }
  return flight.phase === 'dispatched' ? 'Not started' : 'On stand'
}
</script>

<template>
  <section aria-labelledby="live-flights-heading">
    <header
      class="flex items-baseline justify-between gap-3 border-b px-4 py-3"
    >
      <h1 id="live-flights-heading" class="text-base font-bold">
        Live flights
        <span class="font-mono font-normal text-muted-foreground">
          {{ flights.length }}
        </span>
      </h1>
      <p
        class="flex items-center gap-1.5 text-xs text-muted-foreground"
        aria-live="polite"
      >
        <span class="size-1.5 rounded-full bg-good" aria-hidden="true" />
        {{ updatedLabel }}
      </p>
    </header>

    <p
      v-if="flights.length === 0"
      class="px-4 py-8 text-center text-sm text-muted-foreground"
    >
      No one's flying right now.
    </p>

    <ul v-else class="divide-y">
      <li v-for="flight in flights" :key="flight.id">
        <button
          type="button"
          class="w-full px-4 py-3 text-left outline-none hover:bg-sunken focus-visible:bg-sunken focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset"
          :aria-label="`${flight.callsign} ${flight.pilot}, ${flight.departure.icao} to ${flight.arrival.icao}, ${phases[flight.phase].label}`"
          @click="$emit('select', flight.id)"
        >
          <span class="flex items-center gap-2">
            <span class="font-mono text-sm font-semibold">
              {{ flight.callsign }}
            </span>
            <span class="truncate text-sm text-muted-foreground">
              {{ flight.pilot }}
            </span>
            <span class="ml-auto flex shrink-0 gap-1">
              <Badge
                v-if="flight.isTour"
                class="border-transparent bg-sunken text-foreground-2"
              >
                Tour
              </Badge>
              <Badge
                :class="['border-transparent', phases[flight.phase].badge]"
              >
                {{ phases[flight.phase].label }}
              </Badge>
            </span>
          </span>

          <span
            class="mt-2 flex items-center gap-3 font-mono text-sm font-semibold"
          >
            {{ flight.departure.icao }}
            <span
              class="h-1 flex-1 overflow-hidden rounded-full bg-sunken"
              aria-hidden="true"
            >
              <span
                class="block h-full rounded-full"
                :style="{
                  width: `${Math.round(flight.progress * 100)}%`,
                  backgroundColor: `var(${groupToken[phases[flight.phase].group]})`,
                }"
              />
            </span>
            {{ flight.arrival.icao }}
          </span>

          <span
            class="mt-1.5 flex justify-between gap-3 font-mono text-xs text-muted-foreground"
          >
            <span class="truncate">{{ flight.aircraft?.type ?? '—' }}</span>
            <span class="shrink-0">{{ summary(flight) }}</span>
          </span>
        </button>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUp } from '@lucide/vue'

import { bearing } from '@/lib/geo'
import { deg, nm } from '@/lib/format'
import { airport as airportRoute } from '@/routes'

import { type AirportInfo, type FuelAirport } from './airport'
import FuelOffers from './FuelOffers.vue'

/** The nearest airports selling fuel, with distance and bearing from here. */
defineProps<{ airport: AirportInfo; fuel: FuelAirport[] }>()
</script>

<template>
  <section aria-labelledby="fuel-heading" class="space-y-2">
    <h2 id="fuel-heading" class="text-sm font-bold">Nearby fuel</h2>

    <p v-if="fuel.length === 0" class="text-sm text-muted-foreground">
      No fuel within 500 nm.
    </p>

    <ul v-else class="divide-y">
      <li v-for="stop in fuel" :key="stop.id" class="py-2">
        <div class="flex items-baseline justify-between gap-3">
          <Link
            :href="airportRoute(stop.identifier)"
            prefetch="click"
            class="min-w-0 truncate rounded text-sm outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
          >
            <span class="font-mono font-semibold">{{ stop.identifier }}</span>
            {{ stop.name }}
          </Link>
          <span
            class="flex shrink-0 items-center gap-1 font-mono text-xs text-muted-foreground"
          >
            {{ nm(stop.distance) }}
            <ArrowUp
              class="size-3"
              :style="{ transform: `rotate(${bearing(airport, stop)}deg)` }"
              aria-hidden="true"
            />
            {{ deg(bearing(airport, stop)) }}
          </span>
        </div>
        <FuelOffers :airport="stop" />
      </li>
    </ul>
  </section>
</template>

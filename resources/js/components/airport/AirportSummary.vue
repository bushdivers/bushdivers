<script setup lang="ts">
import { computed } from 'vue'

import { type AirportInfo, fuelOffers, runwayLine } from './airport'
import AirportTags from './AirportTags.vue'
import FuelOffers from './FuelOffers.vue'

/** A short profile of an airport, shown when hovering its ICAO code. */
const props = defineProps<{ airport: AirportInfo }>()

const runway = computed(() => runwayLine(props.airport))
const hasFuel = computed(() => fuelOffers(props.airport).length > 0)
</script>

<template>
  <div class="space-y-2 text-sm">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="truncate leading-tight font-bold">{{ airport.name }}</p>
        <p class="truncate text-muted-foreground">
          <span class="font-mono font-semibold text-foreground-2">{{
            airport.identifier
          }}</span>
          <template v-if="airport.country"> · {{ airport.country }}</template>
        </p>
      </div>
      <img
        v-if="airport.flag"
        :src="airport.flag"
        alt=""
        class="mt-0.5 h-4 shrink-0 rounded-sm"
      />
    </div>
    <p v-if="runway" class="font-mono text-xs text-muted-foreground">
      {{ runway }}
    </p>
    <AirportTags :airport="airport" />
    <div v-if="hasFuel" class="border-t pt-1">
      <FuelOffers :airport="airport" />
    </div>
  </div>
</template>

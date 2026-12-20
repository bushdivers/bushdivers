<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import {
  HoverCard,
  HoverCardContent,
  HoverCardTrigger,
} from '@/components/ui/hover-card'
import { airport as airportPage } from '@/routes'

import type { AirportInfo } from './airport'
import AirportSummary from './AirportSummary.vue'

/**
 * An airport's ICAO code, linking to its page. Hovering or focusing it shows
 * a short profile of the airport. Clicks don't reach a clickable row behind it.
 */
defineProps<{ airport: AirportInfo }>()
</script>

<template>
  <!-- Link drops any @click given to it, so stop the click out here. -->
  <span @click.stop>
    <HoverCard :open-delay="300" :close-delay="100">
      <HoverCardTrigger as-child>
        <Link
          :href="airportPage.url(airport.identifier)"
          class="font-mono text-primary-text underline-offset-2 hover:underline"
        >
          {{ airport.identifier }}
        </Link>
      </HoverCardTrigger>
      <HoverCardContent side="top" class="w-72">
        <AirportSummary :airport="airport" />
      </HoverCardContent>
    </HoverCard>
  </span>
</template>

<script setup lang="ts">
import { Anchor, Star } from '@lucide/vue'

import { Badge } from '@/components/ui/badge'

import { type AirportInfo, isWater, simTypeNames } from './airport'

/** What kind of airport it is: hub, water, third-party, and its sims. */
defineProps<{ airport: AirportInfo }>()
</script>

<template>
  <ul class="flex flex-wrap gap-1.5" aria-label="Airport tags">
    <li v-if="airport.is_hub">
      <Badge class="border-transparent bg-primary-soft text-primary-text">
        <Star class="size-3 fill-current" aria-hidden="true" />
        Hub
      </Badge>
    </li>
    <li v-if="isWater(airport)">
      <Badge class="border-transparent bg-info-soft text-info">
        <Anchor class="size-3" aria-hidden="true" />
        Water
      </Badge>
    </li>
    <li v-if="airport.is_thirdparty">
      <Badge class="border-transparent bg-sunken text-foreground-2">
        Third-party
      </Badge>
    </li>
    <li v-for="sim in airport.sim_type ?? []" :key="sim">
      <Badge class="border-transparent bg-sunken text-foreground-2">
        {{ simTypeNames[sim] ?? sim.toUpperCase() }}
      </Badge>
    </li>
  </ul>
</template>

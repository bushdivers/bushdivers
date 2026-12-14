<script setup lang="ts">
import { computed } from 'vue'

import { gal, perGallon } from '@/lib/format'

import { type AirportInfo, fuelOffers } from './airport'

/** The fuel on sale at an airport: type, price and stock. */
const props = defineProps<{ airport: AirportInfo }>()

const offers = computed(() => fuelOffers(props.airport))
</script>

<template>
  <ul v-if="offers.length" class="divide-y">
    <li
      v-for="offer in offers"
      :key="offer.label"
      class="flex items-center justify-between gap-3 py-1.5"
    >
      <span
        :class="[
          'rounded-md px-1.5 py-0.5 text-xs font-semibold',
          offer.label === '100LL'
            ? 'bg-info-soft text-info'
            : 'bg-good-soft text-good',
        ]"
      >
        {{ offer.label }}
      </span>
      <span class="font-mono text-sm">
        {{ perGallon(offer.price) }} ·
        {{ offer.stock === null ? 'unlimited' : gal(offer.stock) }}
      </span>
    </li>
  </ul>
  <p v-else class="py-1.5 text-sm text-muted-foreground">No fuel for sale</p>
</template>

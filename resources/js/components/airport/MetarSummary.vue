<script setup lang="ts">
import { computed } from 'vue'

import { count, deg, nm } from '@/lib/format'

import {
  type Metar,
  cloudsText,
  qnh,
  visibilityText,
  windText,
} from './airport'

/**
 * The weather that matters for a go/no-go: wind, visibility and QNH, then
 * the raw METAR. `compact` fits it into one line for tight spaces.
 */
const props = defineProps<{ metar: Metar; compact?: boolean }>()

const stats = computed(() => [
  { label: 'Wind', value: windText(props.metar) },
  { label: 'Vis', value: visibilityText(props.metar) },
  { label: 'QNH', value: count(qnh(props.metar)) },
])

const line = computed(() =>
  [
    windText(props.metar),
    visibilityText(props.metar),
    cloudsText(props.metar),
    qnh(props.metar) === null ? null : `Q${qnh(props.metar)}`,
  ]
    .filter(Boolean)
    .join(' · ')
)
</script>

<template>
  <p v-if="compact" class="font-mono text-sm">{{ line }}</p>
  <div v-else class="space-y-3">
    <dl class="grid grid-cols-3 gap-3">
      <div v-for="stat in stats" :key="stat.label">
        <dt
          class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
        >
          {{ stat.label }}
        </dt>
        <dd class="mt-0.5 font-mono text-sm font-semibold">{{ stat.value }}</dd>
      </div>
    </dl>
    <p
      v-if="metar.raw_text"
      class="rounded-lg bg-sunken px-3 py-2 font-mono text-xs leading-relaxed break-words text-foreground-2"
    >
      {{ metar.raw_text }}
    </p>
  </div>
  <p
    v-if="metar.distance && metar.bearing !== undefined"
    class="mt-1.5 text-xs text-muted-foreground"
  >
    Reported at <span class="font-mono">{{ metar.icao }}</span>,
    <span class="font-mono">{{ nm(metar.distance) }}</span> on
    <span class="font-mono">{{ deg(metar.bearing) }}</span>
  </p>
</template>

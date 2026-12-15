<script setup lang="ts">
import { computed } from 'vue'

import { conditionTone, toneBar } from './aircraft'

/** "Condition" with a bar coloured by how worn it is and the percentage. */
const props = defineProps<{ value: number; label?: string }>()

const pct = computed(() => Math.max(0, Math.min(100, Math.round(props.value))))
</script>

<template>
  <div>
    <div class="flex items-baseline justify-between text-sm">
      <span class="text-foreground-2">{{ label ?? 'Condition' }}</span>
      <span class="font-mono text-foreground">{{ pct }}%</span>
    </div>
    <div
      class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-sunken"
      aria-hidden="true"
    >
      <div
        :class="['h-full rounded-full', toneBar[conditionTone(pct)]]"
        :style="{ width: `${pct}%` }"
      />
    </div>
  </div>
</template>

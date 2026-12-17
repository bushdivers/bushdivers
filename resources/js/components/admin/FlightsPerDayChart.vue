<script setup lang="ts">
import { computed } from 'vue'

import { dayMonth } from '@/lib/format'

import { type DayFlights, axisMax } from './dashboard'

/**
 * Flights per day as bars, oldest on the left; today in the accent. The
 * numbers are also in a visually hidden list for screen readers.
 */
const props = defineProps<{ days: DayFlights[] }>()

const top = computed(() => axisMax(props.days.map((d) => d.flights)))
const ticks = computed(() => [top.value, top.value / 2, 0])
</script>

<template>
  <div class="flex gap-2">
    <div
      class="flex h-36 flex-col justify-between text-right font-mono text-[10px] text-muted-foreground"
      aria-hidden="true"
    >
      <span v-for="t in ticks" :key="t" class="-my-1.5">{{ t }}</span>
    </div>
    <div class="min-w-0 flex-1">
      <div
        :class="[
          'relative flex h-36 items-end border-b border-border-strong',
          // Three months of bars need thinner gaps to stay readable.
          days.length > 31 ? 'gap-px' : 'gap-[3px]',
        ]"
        aria-hidden="true"
      >
        <div
          class="pointer-events-none absolute inset-x-0 top-0 border-t border-dashed"
        />
        <div
          class="pointer-events-none absolute inset-x-0 top-1/2 border-t border-dashed"
        />
        <div
          v-for="(d, i) in days"
          :key="d.date"
          :title="`${dayMonth(d.date)}: ${d.flights}`"
          :class="[
            'relative flex-1 rounded-t-[3px]',
            i === days.length - 1 ? 'bg-primary' : 'bg-info',
          ]"
          :style="{ height: `${(d.flights / top) * 100}%` }"
        />
      </div>
      <div
        class="mt-1 flex justify-between font-mono text-[10px] text-muted-foreground"
        aria-hidden="true"
      >
        <span>{{ dayMonth(days[0]?.date) }}</span>
        <span>Today</span>
      </div>
      <ul class="sr-only">
        <li v-for="d in days" :key="d.date">
          {{ dayMonth(d.date) }}: {{ d.flights }} flights
        </li>
      </ul>
    </div>
  </div>
</template>

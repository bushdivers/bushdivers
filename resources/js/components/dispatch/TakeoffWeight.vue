<script setup lang="ts">
import { computed } from 'vue'

import LoadBar, { type LoadPart } from '@/components/LoadBar.vue'
import { count, lb } from '@/lib/format'

import { type Takeoff, type Variant, weightProblems } from './dispatch'

/** Takeoff weight against the maximum, by part, with what's over a limit. */
const props = defineProps<{
  takeoff: Takeoff
  variant: Variant
  pax: number
}>()

const parts = computed<LoadPart[]>(() => [
  { label: 'Empty', value: props.takeoff.empty, class: 'bg-muted-foreground' },
  { label: 'Pilot', value: props.takeoff.pilot, class: 'bg-foreground-2' },
  { label: 'Cargo', value: props.takeoff.cargo, class: 'bg-primary' },
  { label: 'Fuel', value: props.takeoff.fuel, class: 'bg-info' },
])
const problems = computed(() =>
  weightProblems(props.variant, props.takeoff, props.pax)
)
</script>

<template>
  <div class="space-y-3">
    <div class="flex items-baseline justify-between gap-2">
      <span class="text-sm font-semibold">Takeoff weight</span>
      <span
        :class="[
          'font-mono text-sm font-semibold',
          takeoff.total > takeoff.max ? 'text-danger' : '',
        ]"
      >
        {{ count(takeoff.total) }} /
        {{ lb(takeoff.max) }}
      </span>
    </div>
    <LoadBar :parts="parts" :max="takeoff.max" label="Takeoff weight" />
    <ul
      class="grid grid-cols-2 gap-x-4 gap-y-1 font-mono text-xs text-foreground-2"
    >
      <li
        v-for="part in parts"
        :key="part.label"
        class="flex items-center gap-1.5"
      >
        <span :class="['size-2 rounded-xs', part.class]" aria-hidden="true" />
        {{ part.label }} {{ count(part.value) }}
      </li>
    </ul>
    <ul v-if="problems.length" class="space-y-1">
      <li
        v-for="problem in problems"
        :key="problem"
        class="text-sm font-semibold text-danger"
      >
        {{ problem }}
      </li>
    </ul>
  </div>
</template>

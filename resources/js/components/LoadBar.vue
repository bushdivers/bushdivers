<script setup lang="ts">
import { computed } from 'vue'

import { lb } from '@/lib/format'

/**
 * A horizontal bar of weights against a limit: one coloured block per part,
 * hatched empty space, and a danger edge when the parts go over. The parts
 * and their total are also given in text, for screen readers.
 */
export interface LoadPart {
  label: string
  value: number
  /** Background class for the block, e.g. `bg-info`. */
  class: string
}

const props = defineProps<{ parts: LoadPart[]; max: number; label: string }>()

const total = computed(() => props.parts.reduce((sum, p) => sum + p.value, 0))
const over = computed(() => total.value > props.max)
// Scale to the limit, or to the total when it's over.
const scale = computed(() => Math.max(props.max, total.value, 1))
const width = (value: number) => `${(Math.max(value, 0) / scale.value) * 100}%`
</script>

<template>
  <div
    role="img"
    :aria-label="`${label}: ${lb(total)} of ${lb(max)}${over ? ', over the limit' : ''}`"
    :class="[
      'flex h-2.5 w-full overflow-hidden rounded-full bg-hatch',
      over ? 'ring-2 ring-danger' : '',
    ]"
  >
    <div
      v-for="part in parts"
      :key="part.label"
      :class="['h-full first:rounded-l-full', part.class]"
      :style="{ width: width(part.value) }"
    />
  </div>
</template>

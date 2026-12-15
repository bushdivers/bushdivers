<script setup lang="ts">
/**
 * Legs flown out of a tour's legs, as a thin bar: accent while flying, good
 * once every leg is flown. The count is given as text next to it.
 */
const props = defineProps<{ done: number; legs: number; label: string }>()

const pct = () =>
  props.legs > 0 ? Math.min(100, (props.done / props.legs) * 100) : 0
</script>

<template>
  <span
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="done"
    aria-valuemin="0"
    :aria-valuemax="legs"
    class="block h-1.5 overflow-hidden rounded-full bg-sunken"
  >
    <span
      :class="[
        'block h-full rounded-full',
        done >= legs ? 'bg-good' : 'bg-primary',
      ]"
      :style="{ width: `${pct()}%` }"
    />
  </span>
</template>

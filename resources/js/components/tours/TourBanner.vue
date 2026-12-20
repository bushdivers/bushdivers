<script setup lang="ts">
import { bannerColour } from './tours'

/**
 * A tour card's coloured header: the region as an eyebrow and the title in
 * white, over faint contour rings. The colour is one of the fixed tour
 * tokens, picked by id, so a tour keeps its colour.
 */
defineProps<{ id: number; region: string | null; title: string }>()

const rings = [40, 70, 100, 130, 160, 190, 220]
</script>

<template>
  <div
    class="relative overflow-hidden px-4 pt-4 pb-3 text-white"
    :style="{ backgroundColor: bannerColour(id) }"
  >
    <svg
      class="absolute inset-0 size-full opacity-15"
      preserveAspectRatio="xMaxYMid slice"
      viewBox="0 0 400 80"
      aria-hidden="true"
    >
      <circle
        v-for="r in rings"
        :key="r"
        cx="330"
        cy="90"
        :r="r"
        fill="none"
        stroke="currentColor"
        stroke-width="1"
      />
    </svg>
    <!-- White, not the eyebrow's muted grey, which fails on the tour colours. -->
    <p class="relative min-h-4 eyebrow text-white">
      {{ region }}
    </p>
    <p class="relative truncate text-lg leading-snug font-bold">{{ title }}</p>
  </div>
</template>

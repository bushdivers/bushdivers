<script setup lang="ts">
import { computed } from 'vue'

import { dayMonth, money } from '@/lib/format'

import { type DailyBalance, chartGeometry } from './finances'

/**
 * The closing balance of each day as a line over a soft fill, with round
 * gridlines labelled on the right and the dates under it. The chart is
 * summed up in its label for screen readers.
 */
const props = defineProps<{ series: DailyBalance[] }>()

const W = 600
const H = 160

const geometry = computed(() => chartGeometry(props.series, W, H))
const line = computed(() =>
  geometry.value.points.map(([x, y], i) => `${i ? 'L' : 'M'}${x},${y}`).join('')
)
const area = computed(() =>
  line.value ? `${line.value}L${W},${H}L0,${H}Z` : ''
)
const last = computed(() => geometry.value.points.at(-1))

const first = computed(() => props.series[0])
const middle = computed(() => props.series[Math.floor(props.series.length / 2)])
const latest = computed(() => props.series.at(-1))

const summary = computed(() =>
  first.value && latest.value
    ? `Balance chart: ${money(first.value.balance)} on ${dayMonth(first.value.date)}, ${money(latest.value.balance)} today`
    : 'Balance chart: no data'
)

// Percent positions, so the labels stay crisp while the SVG stretches.
const pct = (v: number, of: number) => `${(v / of) * 100}%`
</script>

<template>
  <figure :aria-label="summary" role="img" class="select-none">
    <div class="relative h-40">
      <svg
        :viewBox="`0 0 ${W} ${H}`"
        preserveAspectRatio="none"
        class="absolute inset-0 size-full overflow-visible text-primary"
        aria-hidden="true"
      >
        <line
          v-for="g in geometry.gridlines"
          :key="g.value"
          x1="0"
          :x2="W"
          :y1="g.y"
          :y2="g.y"
          class="text-border"
          stroke="currentColor"
          vector-effect="non-scaling-stroke"
        />
        <path :d="area" fill="currentColor" fill-opacity="0.08" />
        <path
          :d="line"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linejoin="round"
          vector-effect="non-scaling-stroke"
        />
      </svg>
      <span
        v-if="last"
        class="absolute size-2.5 -translate-1/2 rounded-full bg-primary ring-2 ring-card"
        :style="{ left: pct(last[0], W), top: pct(last[1], H) }"
        aria-hidden="true"
      />
      <span
        v-for="g in geometry.gridlines"
        :key="`label-${g.value}`"
        class="absolute right-0 -translate-y-full pb-0.5 font-mono text-[10px] text-muted-foreground"
        :style="{ top: pct(g.y, H) }"
        aria-hidden="true"
      >
        {{ money(g.value) }}
      </span>
    </div>
    <div
      class="mt-2 flex justify-between font-mono text-[11px] text-muted-foreground"
      aria-hidden="true"
    >
      <span>{{ dayMonth(first?.date) }}</span>
      <span>{{ dayMonth(middle?.date) }}</span>
      <span>Today</span>
    </div>
  </figure>
</template>

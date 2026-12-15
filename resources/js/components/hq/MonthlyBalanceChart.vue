<script setup lang="ts">
import { computed } from 'vue'

import { chartGeometry } from '@/components/finances/finances'
import { money } from '@/lib/format'

import { type MonthTotals, monthName } from './hq'

/**
 * The company balance at the end of each month as a line over a soft fill,
 * with round gridlines labelled on the right and the months under it. The
 * chart is summed up in its label for screen readers.
 */
const props = defineProps<{ months: MonthTotals[] }>()

const W = 600
const H = 180

const geometry = computed(() =>
  chartGeometry(
    props.months.map((m) => ({ date: m.month, balance: m.balance })),
    W,
    H
  )
)
const line = computed(() =>
  geometry.value.points.map(([x, y], i) => `${i ? 'L' : 'M'}${x},${y}`).join('')
)
const area = computed(() =>
  line.value ? `${line.value}L${W},${H}L0,${H}Z` : ''
)
const last = computed(() => geometry.value.points.at(-1))

const summary = computed(() => {
  const first = props.months[0]
  const latest = props.months.at(-1)
  return first && latest
    ? `Company balance chart: ${money(first.balance)} at the end of ${monthName(first.month, true)}, ${money(latest.balance)} now`
    : 'Company balance chart: no data'
})

const pct = (v: number, of: number) => `${(v / of) * 100}%`
</script>

<template>
  <figure :aria-label="summary" role="img" class="select-none">
    <div class="relative h-44">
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
      <span v-for="m in months" :key="m.month">{{ monthName(m.month) }}</span>
    </div>
  </figure>
</template>

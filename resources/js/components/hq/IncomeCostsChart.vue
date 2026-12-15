<script setup lang="ts">
import { computed } from 'vue'

import { niceScale } from '@/components/finances/finances'
import { money } from '@/lib/format'

import { type MonthTotals, monthName } from './hq'

/**
 * Income (good) beside costs (muted) for each month, on round gridlines
 * labelled on the left. Each month's figures are in its bars' title and the
 * whole chart is summed up for screen readers.
 */
const props = defineProps<{ months: MonthTotals[] }>()

const scale = computed(() =>
  niceScale(0, Math.max(1, ...props.months.flatMap((m) => [m.income, m.costs])))
)
const gridlines = computed(() => {
  const { max, step } = scale.value
  const lines = []
  for (let v = 0; v <= max + step / 2; v += step) lines.push(v)
  return lines
})
const height = (v: number) => `${(v / scale.value.max) * 100}%`

const summary = computed(
  () =>
    `Income and costs by month: ${props.months
      .map(
        (m) =>
          `${monthName(m.month)} in ${money(m.income)}, out ${money(m.costs)}`
      )
      .join('; ')}`
)
</script>

<template>
  <figure :aria-label="summary" role="img" class="select-none">
    <div class="grid grid-cols-[3.5rem_1fr] gap-2" aria-hidden="true">
      <div class="relative h-48">
        <span
          v-for="v in gridlines"
          :key="v"
          class="absolute right-0 translate-y-1/2 font-mono text-[10px] text-muted-foreground"
          :style="{ bottom: height(v) }"
        >
          {{ money(v) }}
        </span>
      </div>
      <div class="relative h-48">
        <div
          v-for="v in gridlines"
          :key="v"
          class="absolute inset-x-0 border-t"
          :style="{ bottom: height(v) }"
        />
        <div class="absolute inset-0 flex items-end justify-around gap-1">
          <div
            v-for="m in months"
            :key="m.month"
            class="flex h-full flex-1 items-end justify-center gap-0.5"
            :title="`${monthName(m.month, true)}: income ${money(m.income)}, costs ${money(m.costs)}`"
          >
            <div
              class="w-full max-w-4 rounded-t-sm bg-good"
              :style="{ height: height(m.income) }"
            />
            <div
              class="w-full max-w-4 rounded-t-sm bg-muted-foreground/60"
              :style="{ height: height(m.costs) }"
            />
          </div>
        </div>
      </div>
      <div />
      <div
        class="flex justify-around font-mono text-[11px] text-muted-foreground"
      >
        <span v-for="m in months" :key="m.month" class="flex-1 text-center">{{
          monthName(m.month)
        }}</span>
      </div>
    </div>
  </figure>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import { money } from '@/lib/format'

import { type MonthSummary, categories } from './finances'

/**
 * This month so far: money in, out and net, the best-earning aircraft, then
 * a bar per category scaled to the largest, income in good and costs in danger.
 */
const props = defineProps<{ month: MonthSummary; monthName: string }>()

const largest = computed(() =>
  Math.max(1, ...props.month.categories.map((c) => Math.abs(c.total)))
)

const label = 'text-xs text-muted-foreground'
</script>

<template>
  <div>
    <dl class="flex flex-wrap gap-x-8 gap-y-3">
      <div>
        <dt :class="label">{{ monthName }} so far · in</dt>
        <dd class="font-mono text-lg font-semibold text-good">
          {{ money(month.in) }}
        </dd>
      </div>
      <div>
        <dt :class="label">out</dt>
        <dd class="font-mono text-lg font-semibold text-danger">
          {{ money(month.out) }}
        </dd>
      </div>
      <div>
        <dt :class="label">net</dt>
        <dd
          :class="[
            'font-mono text-lg font-semibold',
            month.net < 0 && 'text-danger',
          ]"
        >
          {{ month.net > 0 ? '+' : '' }}{{ money(month.net) }}
        </dd>
      </div>
      <div v-if="month.bestEarner">
        <dt :class="label">best earner</dt>
        <dd class="font-mono text-sm leading-7 font-semibold">
          {{ month.bestEarner.registration }} ·
          {{ money(month.bestEarner.total) }}
        </dd>
      </div>
    </dl>

    <ul v-if="month.categories.length" class="mt-4 space-y-2">
      <li
        v-for="c in month.categories"
        :key="c.category"
        class="grid grid-cols-[7.5rem_1fr_5.5rem] items-center gap-3 text-sm"
      >
        <span class="text-foreground-2">{{
          categories[c.category].label
        }}</span>
        <span class="h-1.5 overflow-hidden rounded-full bg-sunken">
          <span
            :class="[
              'block h-full rounded-full',
              c.total > 0 ? 'bg-good' : 'bg-danger',
            ]"
            :style="{ width: `${(Math.abs(c.total) / largest) * 100}%` }"
          />
        </span>
        <span
          :class="[
            'text-right font-mono',
            c.total > 0 ? 'text-good' : 'text-danger',
          ]"
        >
          {{ c.total > 0 ? '+' : '' }}{{ money(c.total) }}
        </span>
      </li>
    </ul>
    <p v-else class="mt-3 text-sm text-muted-foreground">
      Nothing earned or spent yet this month.
    </p>
  </div>
</template>

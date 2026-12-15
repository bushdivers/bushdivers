<script setup lang="ts">
import { dayMonth, money } from '@/lib/format'

import type { UpcomingCost } from './finances'

/** What the pilot will be charged next, soonest first. Estimates get a ~. */
defineProps<{ items: UpcomingCost[] }>()
</script>

<template>
  <section
    class="rounded-2xl border bg-card p-4 shadow-card"
    aria-labelledby="coming-up-title"
  >
    <h2
      id="coming-up-title"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      Coming up
    </h2>
    <ul v-if="items.length" class="mt-2 divide-y">
      <li
        v-for="item in items"
        :key="`${item.date}-${item.title}`"
        class="grid grid-cols-[3.5rem_1fr_auto] gap-3 py-2.5 text-sm"
      >
        <span class="font-mono text-xs leading-5 text-muted-foreground">{{
          dayMonth(item.date)
        }}</span>
        <div class="min-w-0">
          <p class="font-semibold">{{ item.title }}</p>
          <p class="text-xs text-muted-foreground">{{ item.detail }}</p>
        </div>
        <span class="font-mono text-danger">
          <span v-if="item.estimate" title="Estimate">~</span
          ><span v-if="item.estimate" class="sr-only">about </span
          >{{ money(item.amount) }}
        </span>
      </li>
    </ul>
    <p v-else class="mt-2 text-sm text-muted-foreground">
      Nothing due. Loan payments, rental returns and inspections show here.
    </p>
  </section>
</template>

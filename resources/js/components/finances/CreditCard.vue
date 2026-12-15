<script setup lang="ts">
import { computed } from 'vue'

import { count, money } from '@/lib/format'

import type { Credit } from './finances'

/**
 * How much the pilot can still borrow against their limit, and what the
 * next rank would raise the limit to.
 */
const props = defineProps<{ credit: Credit }>()

const used = computed(() =>
  props.credit.limit > 0
    ? Math.min(1, props.credit.owed / props.credit.limit)
    : 0
)
</script>

<template>
  <section
    class="rounded-2xl border bg-card p-4 shadow-card"
    aria-labelledby="credit-title"
  >
    <h2
      id="credit-title"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      Credit
    </h2>
    <p class="mt-2 flex items-baseline justify-between gap-2">
      <span class="font-mono text-2xl font-semibold text-good">{{
        money(credit.available)
      }}</span>
      <span class="text-xs text-muted-foreground"
        >available of {{ money(credit.limit) }}</span
      >
    </p>
    <div
      class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-sunken"
      role="img"
      :aria-label="`${money(credit.owed)} borrowed of a ${money(credit.limit)} limit`"
    >
      <div
        class="h-full rounded-full bg-primary"
        :style="{ width: `${used * 100}%` }"
      />
    </div>
    <p class="mt-3 text-sm text-foreground-2">
      Your limit grows with your rank and the aircraft you own.
      <template v-if="credit.nextRank">
        {{ credit.nextRank.name }}
        <template v-if="credit.nextRank.points > 0"
          >({{ count(credit.nextRank.points) }} points away)</template
        >
        raises it to
        <span class="font-mono font-semibold text-foreground">{{
          money(credit.nextRank.limit)
        }}</span>.
      </template>
    </p>
  </section>
</template>

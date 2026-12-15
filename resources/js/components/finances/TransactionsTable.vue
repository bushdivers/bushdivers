<script setup lang="ts">
import { InfiniteScroll, Link } from '@inertiajs/vue3'

import { Badge } from '@/components/ui/badge'
import { cents, count, dayMonth } from '@/lib/format'
import { detail } from '@/routes/logbook'

import { type Transaction, categories } from './finances'

/**
 * The ledger, newest first, with the balance after each line, loading more
 * as the pilot nears the end. A flight's lines link to it in the logbook.
 */
defineProps<{ transactions: { data: Transaction[] }; total: number }>()

const th =
  'px-4 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <div>
    <InfiniteScroll data="transactions" :buffer="600" preserve-url>
      <div class="overflow-hidden rounded-2xl border bg-card shadow-card">
        <table class="w-full table-fixed text-sm">
          <colgroup>
            <col class="w-20" />
            <col />
            <col class="hidden w-32 md:table-column" />
            <col class="hidden w-36 lg:table-column" />
            <col class="w-32" />
            <col class="hidden w-32 sm:table-column" />
          </colgroup>
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Date</th>
              <th :class="th">Description</th>
              <th :class="[th, 'hidden md:table-cell']">Category</th>
              <th :class="[th, 'hidden lg:table-cell']">Logbook</th>
              <th :class="[th, 'text-right']">Amount</th>
              <th :class="[th, 'hidden text-right sm:table-cell']">Balance</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="t in transactions.data" :key="t.id">
              <td class="px-4 py-3 font-mono whitespace-nowrap">
                {{ dayMonth(t.date) }}
              </td>
              <td class="px-4 py-3">
                <p class="font-semibold">{{ t.label }}</p>
                <p
                  v-if="t.flight"
                  class="truncate font-mono text-xs text-muted-foreground"
                >
                  {{ t.flight.from ?? '—' }} → {{ t.flight.to ?? '—'
                  }}<template v-if="t.flight.registration">
                    · {{ t.flight.registration }}</template
                  >
                </p>
              </td>
              <td class="hidden px-4 py-3 md:table-cell">
                <Badge
                  :class="['border-transparent', categories[t.category].badge]"
                >
                  {{ categories[t.category].label }}
                </Badge>
              </td>
              <td class="hidden px-4 py-3 lg:table-cell">
                <Link
                  v-if="t.flight?.inLogbook"
                  :href="detail(t.flight.id)"
                  prefetch="hover"
                  class="font-mono text-primary-text underline-offset-2 hover:underline focus-visible:rounded-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                  {{ t.flight.from }} → {{ t.flight.to }}
                </Link>
                <span v-else class="text-muted-foreground">—</span>
              </td>
              <td
                :class="[
                  'px-4 py-3 text-right font-mono font-semibold',
                  t.amount > 0 && 'text-good',
                ]"
              >
                {{ cents(t.amount, true) }}
              </td>
              <td
                class="hidden px-4 py-3 text-right font-mono text-foreground-2 sm:table-cell"
              >
                {{ cents(t.balance) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <template #loading>
        <p role="status" class="mt-4 text-center text-sm text-muted-foreground">
          Loading older transactions…
        </p>
      </template>
    </InfiniteScroll>

    <p class="mt-3 text-sm text-muted-foreground">
      Showing
      <span class="font-semibold text-foreground">{{
        count(transactions.data.length)
      }}</span>
      of
      <span class="font-semibold text-foreground">{{ count(total) }}</span>
      transactions
    </p>
  </div>
</template>

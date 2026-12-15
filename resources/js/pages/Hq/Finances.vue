<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { CircleAlert, CircleCheck, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'

import CompanyTransactionsTable from '@/components/hq/CompanyTransactionsTable.vue'
import HqHeader from '@/components/hq/HqHeader.vue'
import {
  type CompanyTransaction,
  type CostCategory,
  type Health,
  type HqCounts,
  type MonthTotals,
  costCategories,
  healthLabels,
  healthSentence,
  monthName,
} from '@/components/hq/hq'
import IncomeCostsChart from '@/components/hq/IncomeCostsChart.vue'
import { money } from '@/lib/format'

/**
 * The company's money: a health read, balance, this month, fixed costs and
 * fleet value; income and costs by month; where this month's money went;
 * and every transaction.
 */
const props = defineProps<{
  counts: HqCounts
  summary: {
    balance: number
    changeThisMonth: number
    fixedCosts: {
      hubs: number
      parking: number
      ownership: number
      total: number
    }
    fleetValue: number
    fleetCount: number
  }
  transactionCount: number
  transactions: { data: CompanyTransaction[] }
  /** Deferred: the last 12 months, this month last. */
  months?: MonthTotals[]
  /** Deferred. */
  health?: Health
  /** Deferred: this month's costs by category, largest first. */
  costs?: { category: CostCategory; total: number }[]
}>()

const thisMonth = computed(() => props.months?.at(-1))
const currentMonth = monthName(new Date().toISOString().slice(0, 7))
const largest = computed(() =>
  Math.max(1, ...(props.costs ?? []).map((c) => c.total))
)
const totalCosts = computed(() =>
  (props.costs ?? []).reduce((sum, c) => sum + c.total, 0)
)

const banner = {
  healthy: {
    icon: CircleCheck,
    class: 'border-good/30 bg-good-soft',
    text: 'text-good',
  },
  watch: {
    icon: TriangleAlert,
    class: 'border-warn/30 bg-warn-soft',
    text: 'text-warn',
  },
  risk: {
    icon: CircleAlert,
    class: 'border-danger/30 bg-danger-soft',
    text: 'text-danger',
  },
}

const card = 'rounded-2xl border bg-card shadow-card'
const stat = 'rounded-2xl border bg-card px-4 py-3 shadow-card'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head title="Finances · Bush Divers HQ" />

  <div class="space-y-5">
    <HqHeader :counts="counts" current="finances" />

    <Deferred data="health">
      <template #fallback>
        <div
          class="h-12 animate-pulse rounded-2xl bg-sunken"
          aria-label="Loading"
        />
      </template>
      <p
        v-if="health"
        :class="[
          'flex items-center gap-3 rounded-2xl border px-4 py-3 text-sm',
          banner[health.status].class,
        ]"
      >
        <component
          :is="banner[health.status].icon"
          :class="['size-4 shrink-0', banner[health.status].text]"
          aria-hidden="true"
        />
        <span :class="['font-bold', banner[health.status].text]">{{
          healthLabels[health.status].label
        }}</span>
        <span class="text-foreground-2">{{ healthSentence(health) }}</span>
      </p>
    </Deferred>

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Company balance</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            summary.balance < 0 && 'text-danger',
          ]"
        >
          {{ money(summary.balance) }}
        </dd>
        <dd class="text-xs text-muted-foreground">all transactions to date</dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Net this month</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            summary.changeThisMonth > 0 && 'text-good',
            summary.changeThisMonth < 0 && 'text-danger',
          ]"
        >
          {{ summary.changeThisMonth > 0 ? '+' : ''
          }}{{ money(summary.changeThisMonth) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          <template v-if="thisMonth"
            >in {{ money(thisMonth.income) }} · out
            {{ money(thisMonth.costs) }}</template
          >
          <template v-else>{{ currentMonth }} so far</template>
        </dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Fixed costs a month</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ money(summary.fixedCosts.total) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          hubs {{ money(summary.fixedCosts.hubs) }} · aircraft
          {{ money(summary.fixedCosts.parking + summary.fixedCosts.ownership) }}
        </dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Fleet value</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ money(summary.fleetValue) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          {{ summary.fleetCount }} aircraft at resale value
        </dd>
      </div>
    </dl>

    <div
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_24rem]"
    >
      <section :class="[card, 'p-4']" aria-labelledby="months-title">
        <div class="mb-4 flex items-center justify-between gap-4">
          <h2 id="months-title" :class="eyebrow">Income and costs by month</h2>
          <ul class="flex gap-3 text-xs text-foreground-2">
            <li class="flex items-center gap-1.5">
              <span class="size-2 rounded-xs bg-good" aria-hidden="true" />
              Income
            </li>
            <li class="flex items-center gap-1.5">
              <span
                class="size-2 rounded-xs bg-muted-foreground/60"
                aria-hidden="true"
              />
              Costs
            </li>
          </ul>
        </div>
        <Deferred data="months">
          <template #fallback>
            <div
              class="h-54 animate-pulse rounded-xl bg-sunken"
              aria-label="Loading"
            />
          </template>
          <IncomeCostsChart v-if="months" :months="months" />
        </Deferred>
      </section>

      <section :class="[card, 'p-4']" aria-labelledby="costs-title">
        <h2 id="costs-title" :class="[eyebrow, 'mb-3']">
          Where the money went · {{ currentMonth }}
        </h2>
        <Deferred data="costs">
          <template #fallback>
            <div
              class="h-40 animate-pulse rounded-xl bg-sunken"
              aria-label="Loading"
            />
          </template>
          <p v-if="!costs?.length" class="text-sm text-muted-foreground">
            No costs yet this month.
          </p>
          <template v-else>
            <ul class="space-y-3">
              <li v-for="c in costs" :key="c.category">
                <div class="flex justify-between gap-3 text-sm">
                  <span>{{ costCategories[c.category].label }}</span>
                  <span class="font-mono font-semibold">{{
                    money(c.total)
                  }}</span>
                </div>
                <div
                  class="mt-1 h-1.5 overflow-hidden rounded-full bg-sunken"
                  aria-hidden="true"
                >
                  <div
                    class="h-full rounded-full bg-primary"
                    :style="{ width: `${(c.total / largest) * 100}%` }"
                  />
                </div>
              </li>
            </ul>
            <p
              class="mt-4 flex justify-between border-t pt-3 text-sm font-semibold"
            >
              <span>Total costs</span>
              <span class="font-mono">{{ money(totalCosts) }}</span>
            </p>
          </template>
        </Deferred>
      </section>
    </div>

    <section aria-labelledby="transactions-title" class="space-y-3">
      <h2 id="transactions-title" :class="eyebrow">Company transactions</h2>
      <div
        v-if="transactionCount === 0"
        class="rounded-2xl border bg-card p-8 text-center shadow-card"
      >
        <p class="font-semibold">No transactions yet</p>
        <p class="mt-1 text-sm text-muted-foreground">
          Contract income, fuel, pilot pay and fees show here as they happen.
        </p>
      </div>
      <CompanyTransactionsTable
        v-else
        :transactions="transactions"
        :total="transactionCount"
      />
    </section>
  </div>
</template>

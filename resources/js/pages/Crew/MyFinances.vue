<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

import BalanceChart from '@/components/finances/BalanceChart.vue'
import ComingUpCard from '@/components/finances/ComingUpCard.vue'
import CreditCard from '@/components/finances/CreditCard.vue'
import {
  type Credit,
  type DailyBalance,
  type Loan,
  type LoanTerms,
  type MonthSummary,
  type Range,
  type Summary,
  type Transaction,
  type TransactionFilter,
  type UpcomingCost,
  filters,
  lastDays,
  ranges,
} from '@/components/finances/finances'
import LoanCard from '@/components/finances/LoanCard.vue'
import MonthBreakdown from '@/components/finances/MonthBreakdown.vue'
import TransactionsTable from '@/components/finances/TransactionsTable.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { money } from '@/lib/format'
import { finances } from '@/routes/crew'

/**
 * The pilot's money: balance, loan, credit and net worth, the balance over
 * time with this month's breakdown, what's coming up, and every transaction.
 */
const props = defineProps<{
  summary: Summary
  credit: Credit
  terms: LoanTerms
  loan: Loan | null
  comingUp: UpcomingCost[]
  filter: TransactionFilter
  transactionCount: number
  transactions: { data: Transaction[] }
  /** Deferred: the last year's closing balance per day. */
  history?: DailyBalance[]
  /** Deferred: this month so far. */
  month?: MonthSummary
}>()

const range = ref<Range>('30d')
const picked = computed(() => ranges.find((r) => r.value === range.value)!)
const series = computed(() => lastDays(props.history ?? [], picked.value.days))

const monthName = new Date().toLocaleString('en-GB', { month: 'long' })

const filter = ref<TransactionFilter>(props.filter)
watch(filter, (value) =>
  router.get(finances.url(), value === 'all' ? {} : { filter: value }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['filter', 'transactionCount', 'transactions'],
    reset: ['transactions'],
  })
)

const owed = computed(() => props.loan?.owed ?? 0)
const card = 'rounded-2xl border bg-card px-4 py-3 shadow-card'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head title="My finances" />

  <div class="space-y-5">
    <h1 class="text-[22px] font-bold">My finances</h1>

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div :class="card">
        <dt class="text-xs text-muted-foreground">Balance</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            summary.balance < 0 && 'text-danger',
          ]"
        >
          {{ money(summary.balance) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          <span
            :class="[
              'font-mono font-semibold',
              summary.change30Days > 0 && 'text-good',
              summary.change30Days < 0 && 'text-danger',
            ]"
            >{{ summary.change30Days > 0 ? '+' : ''
            }}{{ money(summary.change30Days) }}</span
          >
          in the last 30 days
        </dd>
      </div>
      <div :class="card">
        <dt class="text-xs text-muted-foreground">Loan outstanding</dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-2xl font-semibold',
            owed > 0 && 'text-warn',
          ]"
        >
          {{ money(owed) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          <template v-if="loan"
            >of {{ money(loan.borrowed) }} · {{ (terms.apr * 100).toFixed(1) }}%
            APR</template
          >
          <template v-else>no loan</template>
        </dd>
      </div>
      <div :class="card">
        <dt class="text-xs text-muted-foreground">Available credit</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold text-good">
          {{ money(credit.available) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          of {{ money(credit.limit) }} limit
        </dd>
      </div>
      <div :class="card">
        <dt class="text-xs text-muted-foreground">Net worth</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ money(summary.netWorth) }}
        </dd>
        <dd class="text-xs text-muted-foreground">cash + aircraft − loan</dd>
      </div>
    </dl>

    <div
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_22rem]"
    >
      <div class="min-w-0 space-y-4">
        <section
          class="rounded-2xl border bg-card p-4 shadow-card"
          aria-labelledby="balance-title"
        >
          <div class="mb-4 flex items-center justify-between gap-4">
            <h2 id="balance-title" :class="eyebrow">
              Balance · {{ picked.title }}
            </h2>
            <SegmentedControl
              v-model="range"
              label="Period"
              :options="ranges"
            />
          </div>
          <Deferred data="history">
            <template #fallback>
              <div
                class="h-46 animate-pulse rounded-xl bg-sunken"
                aria-label="Loading"
              />
            </template>
            <BalanceChart :series="series" />
          </Deferred>

          <div class="mt-5 border-t pt-4">
            <Deferred data="month">
              <template #fallback>
                <div
                  class="h-32 animate-pulse rounded-xl bg-sunken"
                  aria-label="Loading"
                />
              </template>
              <MonthBreakdown
                v-if="month"
                :month="month"
                :month-name="monthName"
              />
            </Deferred>
          </div>
        </section>
        <ComingUpCard :items="comingUp" />
      </div>

      <div class="space-y-4">
        <LoanCard
          :loan="loan"
          :credit="credit"
          :terms="terms"
          :balance="summary.balance"
        />
        <CreditCard :credit="credit" />
      </div>
    </div>

    <section aria-labelledby="transactions-title" class="space-y-3">
      <div class="flex flex-wrap items-center gap-3">
        <h2 id="transactions-title" class="text-base font-bold">
          Transactions
        </h2>
        <SegmentedControl
          v-model="filter"
          label="Show transactions"
          :options="filters"
        />
      </div>

      <div
        v-if="transactionCount === 0"
        class="rounded-2xl border bg-card p-8 text-center shadow-card"
      >
        <p class="font-semibold">
          {{ filter === 'all' ? 'No transactions yet' : 'None of these yet' }}
        </p>
        <p class="mt-1 text-sm text-muted-foreground">
          Pay, fuel, fees and loan payments show here as they happen.
        </p>
      </div>
      <TransactionsTable
        v-else
        :transactions="transactions"
        :total="transactionCount"
      />
    </section>
  </div>
</template>

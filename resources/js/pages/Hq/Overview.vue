<script setup lang="ts">
import { Deferred, Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

import { toneBar } from '@/components/aircraft/aircraft'
import HqHeader from '@/components/hq/HqHeader.vue'
import {
  type CompanyAircraft,
  type HqCounts,
  type MonthTotals,
  monthName,
  statuses,
} from '@/components/hq/hq'
import MonthlyBalanceChart from '@/components/hq/MonthlyBalanceChart.vue'
import { count, money } from '@/lib/format'
import { map as liveMap } from '@/routes/flights'
import { finances, fleet as fleetPage, hubs as hubsPage } from '@/routes/hq'

/**
 * The company at a glance: money, fleet, hubs and pilots; the balance over
 * the last year; what the fleet is doing now; and the hubs.
 */
const props = defineProps<{
  counts: HqCounts
  summary: {
    balance: number
    changeThisMonth: number
    available: number
    countries: string[]
    activePilots: number
    flights: number
  }
  fleet: Pick<
    CompanyAircraft,
    'id' | 'registration' | 'name' | 'status' | 'flight'
  >[]
  hubs: {
    icao: string
    name: string
    location: string | null
    country: string | null
    aircraft: number
    openContracts: number
  }[]
  /** Deferred: the last 12 months, this month last. */
  months?: MonthTotals[]
}>()

const thisMonth = computed(() => props.months?.at(-1))

const parts = computed(() => {
  const n = (s: CompanyAircraft['status'][]) =>
    props.fleet.filter((a) => s.includes(a.status)).length
  return [
    { label: 'available', count: n(['available']), tone: 'good' as const },
    {
      label: 'in use',
      count: n(['flying', 'dispatched']),
      tone: 'info' as const,
    },
    {
      label: 'need maintenance',
      count: n(['maintenance']),
      tone: 'warn' as const,
    },
  ]
})

const inUse = computed(() =>
  props.fleet
    .filter((a) => a.status === 'flying' || a.status === 'dispatched')
    .sort(
      (a, b) => Number(b.status === 'flying') - Number(a.status === 'flying')
    )
)
const shown = computed(() => inUse.value.slice(0, 5))

const card = 'rounded-2xl border bg-card shadow-card'
const stat = 'rounded-2xl border bg-card px-4 py-3 shadow-card'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const more =
  'text-sm font-semibold text-primary-text underline-offset-2 hover:underline focus-visible:rounded-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none'
</script>

<template>
  <Head title="Bush Divers HQ" />

  <div class="space-y-5">
    <HqHeader :counts="counts" current="overview" />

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
        <dd class="text-xs text-muted-foreground">
          <span
            :class="[
              'font-mono font-semibold',
              summary.changeThisMonth > 0 && 'text-good',
              summary.changeThisMonth < 0 && 'text-danger',
            ]"
            >{{ summary.changeThisMonth > 0 ? '+' : ''
            }}{{ money(summary.changeThisMonth) }}</span
          >
          this month
        </dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Fleet</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ count(counts.fleet) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          {{ summary.available }} available to fly now
        </dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Hubs</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ count(counts.hubs) }}
        </dd>
        <dd class="truncate text-xs text-muted-foreground">
          {{ summary.countries.join(', ') || 'No hubs yet' }}
        </dd>
      </div>
      <div :class="stat">
        <dt class="text-xs text-muted-foreground">Active pilots · 30 days</dt>
        <dd class="mt-0.5 font-mono text-2xl font-semibold">
          {{ count(summary.activePilots) }}
        </dd>
        <dd class="text-xs text-muted-foreground">
          {{ count(summary.flights) }} flights in 30 days
        </dd>
      </div>
    </dl>

    <div
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_24rem]"
    >
      <section :class="[card, 'p-4']" aria-labelledby="balance-title">
        <div class="mb-4 flex items-center justify-between gap-4">
          <h2 id="balance-title" :class="eyebrow">
            Company balance · last 12 months
          </h2>
          <Link :href="finances()" prefetch="hover" :class="more">
            Finances →
          </Link>
        </div>
        <Deferred data="months">
          <template #fallback>
            <div
              class="h-50 animate-pulse rounded-xl bg-sunken"
              aria-label="Loading"
            />
          </template>
          <MonthlyBalanceChart v-if="months" :months="months" />
        </Deferred>

        <dl v-if="thisMonth" class="mt-5 grid grid-cols-3 gap-4 border-t pt-4">
          <div>
            <dt class="text-xs text-muted-foreground">
              Income in {{ monthName(thisMonth.month) }}
            </dt>
            <dd class="font-mono text-lg font-semibold text-good">
              {{ money(thisMonth.income) }}
            </dd>
          </div>
          <div>
            <dt class="text-xs text-muted-foreground">
              Costs in {{ monthName(thisMonth.month) }}
            </dt>
            <dd class="font-mono text-lg font-semibold">
              {{ money(thisMonth.costs) }}
            </dd>
          </div>
          <div>
            <dt class="text-xs text-muted-foreground">
              Net in {{ monthName(thisMonth.month) }}
            </dt>
            <dd
              :class="[
                'font-mono text-lg font-semibold',
                thisMonth.income - thisMonth.costs > 0 && 'text-good',
                thisMonth.income - thisMonth.costs < 0 && 'text-danger',
              ]"
            >
              {{ thisMonth.income - thisMonth.costs > 0 ? '+' : ''
              }}{{ money(thisMonth.income - thisMonth.costs) }}
            </dd>
          </div>
        </dl>
      </section>

      <section :class="[card, 'p-4']" aria-labelledby="fleet-now-title">
        <div class="mb-3 flex items-center justify-between gap-4">
          <h2 id="fleet-now-title" :class="eyebrow">Fleet right now</h2>
          <Link :href="fleetPage()" prefetch="hover" :class="more">
            All {{ counts.fleet }} →
          </Link>
        </div>

        <div
          v-if="fleet.length"
          class="flex h-2 gap-0.5 overflow-hidden rounded-full"
          aria-hidden="true"
        >
          <div
            v-for="p in parts.filter((p) => p.count)"
            :key="p.label"
            :class="['h-full', toneBar[p.tone]]"
            :style="{ flexGrow: p.count }"
          />
        </div>
        <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
          <li
            v-for="p in parts"
            :key="p.label"
            class="flex items-center gap-1.5"
          >
            <span
              :class="['size-2 rounded-xs', toneBar[p.tone]]"
              aria-hidden="true"
            />
            <span class="font-mono font-semibold">{{ p.count }}</span>
            <span class="text-foreground-2">{{ p.label }}</span>
          </li>
        </ul>

        <h3
          class="mt-4 border-b pb-1.5 text-xs font-semibold text-muted-foreground"
        >
          In use now
        </h3>
        <p v-if="!inUse.length" class="py-3 text-sm text-muted-foreground">
          Nothing is flying right now.
        </p>
        <ul v-else class="divide-y">
          <li
            v-for="a in shown"
            :key="a.id"
            class="flex items-center justify-between gap-3 py-2.5"
          >
            <div class="min-w-0">
              <p class="truncate text-sm">
                <span class="font-mono font-semibold">{{
                  a.registration
                }}</span>
                <span class="text-foreground-2"> · {{ a.name }}</span>
              </p>
              <p class="truncate text-xs text-muted-foreground">
                <span class="font-mono">{{ a.flight?.pilotId }}</span>
                {{ a.flight?.pilot }}
                <template v-if="a.status === 'dispatched'">
                  · {{ statuses.dispatched.label }}</template
                >
              </p>
            </div>
            <p v-if="a.flight" class="shrink-0 font-mono text-xs font-semibold">
              {{ a.flight.from ?? '—' }} → {{ a.flight.to ?? '—' }}
            </p>
          </li>
        </ul>
        <p
          v-if="inUse.length > shown.length"
          class="pt-1 text-xs text-muted-foreground"
        >
          and {{ inUse.length - shown.length }} more
        </p>
        <Link
          :href="liveMap()"
          prefetch="click"
          :class="[more, 'mt-3 inline-block']"
        >
          Open live map →
        </Link>
      </section>
    </div>

    <section aria-labelledby="hubs-title" class="space-y-3">
      <div class="flex items-center justify-between gap-4">
        <h2 id="hubs-title" :class="eyebrow">Hubs</h2>
        <Link :href="hubsPage()" prefetch="hover" :class="more">
          Hub details →
        </Link>
      </div>
      <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        <li v-for="hub in hubs" :key="hub.icao" :class="[card, 'p-4']">
          <p class="font-mono text-xl font-semibold">{{ hub.icao }}</p>
          <p class="mt-1 truncate text-sm font-semibold">{{ hub.name }}</p>
          <p class="truncate text-xs text-muted-foreground">
            {{ [hub.location, hub.country].filter(Boolean).join(', ') }}
          </p>
          <p class="mt-3 border-t pt-2 text-sm text-foreground-2">
            <span class="font-mono font-semibold text-foreground">{{
              hub.aircraft
            }}</span>
            aircraft ·
            <span class="font-mono font-semibold text-foreground">{{
              hub.openContracts
            }}</span>
            contracts
          </p>
        </li>
      </ul>
    </section>
  </div>
</template>

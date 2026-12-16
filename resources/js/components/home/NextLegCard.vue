<script setup lang="ts">
import { dispatch } from '@/routes'
import { show as showTrip } from '@/routes/trips'
import { ArrowRight } from '@lucide/vue'
import { Link } from '@inertiajs/vue3'

import SectionalChart, { type ChartStop } from '@/components/SectionalChart.vue'
import { Button } from '@/components/ui/button'
import { hhmm, lb, money } from '@/lib/format'

export interface NextLeg {
  tripId: number
  /** The pilot is at the leg's start, so it can be dispatched now. */
  atStart: boolean
  legNumber: number
  legCount: number
  tripName: string
  from: { icao: string; name: string }
  to: { icao: string; name: string }
  aircraft: { registration: string; type: string }
  cargoLb: number
  fuelGal: number
  eteMinutes: number
  pay: number
  stops: ChartStop[]
}

defineProps<{ leg: NextLeg }>()
</script>

<template>
  <section
    aria-labelledby="next-leg-title"
    class="relative overflow-hidden rounded-2xl border bg-chart-bg shadow-card"
  >
    <!-- Decorative chart on the right; the same trip is described in text below. -->
    <div class="absolute inset-y-0 right-0 hidden w-[62%] md:block">
      <SectionalChart :stops="leg.stops" :current-leg="leg.legNumber - 1" />
    </div>
    <div
      class="absolute inset-0 hidden bg-linear-to-r from-chart-bg from-35% via-chart-bg/85 via-50% to-transparent to-75% md:block"
      aria-hidden="true"
    />

    <div class="relative p-5 md:p-6">
      <p
        class="flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-primary-text uppercase"
      >
        <span class="size-2 rounded-full bg-primary" aria-hidden="true" />
        {{ leg.atStart ? 'Next leg ready' : 'Next leg' }} ·
        {{ leg.legNumber }} of {{ leg.legCount }}
      </p>

      <h2
        id="next-leg-title"
        class="mt-2 flex items-center gap-2 font-mono text-[32px] leading-none font-bold tracking-tight"
      >
        {{ leg.from.icao }}
        <ArrowRight class="size-6 text-primary" aria-label="to" />
        {{ leg.to.icao }}
      </h2>

      <p class="mt-1.5 text-sm text-foreground-2">
        {{ leg.from.name }} to {{ leg.to.name }} ·
        <span class="font-mono">{{ leg.aircraft.registration }}</span>
        {{ leg.aircraft.type }} · {{ leg.tripName }}
      </p>
      <p class="sr-only">
        Trip stops: {{ leg.stops.map((s) => s.code).join(', ') }}.
      </p>

      <dl class="mt-3 flex flex-wrap gap-y-3 divide-x divide-border-strong">
        <div class="pr-5">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Cargo
          </dt>
          <dd class="font-mono text-base font-semibold">
            {{ lb(leg.cargoLb) }}
          </dd>
        </div>
        <div class="px-5">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Fuel
          </dt>
          <dd class="font-mono text-base font-semibold">
            {{ leg.fuelGal }} gal
          </dd>
        </div>
        <div class="px-5">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            ETE
          </dt>
          <dd class="font-mono text-base font-semibold">
            {{ hhmm(leg.eteMinutes) }}
          </dd>
        </div>
        <div class="pl-5">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Pays
          </dt>
          <dd class="font-mono text-base font-semibold text-good">
            {{ money(leg.pay) }}
          </dd>
        </div>
      </dl>

      <div class="mt-4 flex flex-wrap items-center gap-5">
        <Button
          v-if="leg.atStart"
          as-child
          size="lg"
          class="h-10 rounded-lg px-5 text-[15px] font-semibold"
        >
          <Link :href="dispatch({ query: { trip: leg.tripId } })">
            Dispatch leg {{ leg.legNumber }}
            <ArrowRight aria-hidden="true" />
          </Link>
        </Button>
        <p v-else class="text-sm text-foreground-2">
          Get to <span class="font-mono">{{ leg.from.icao }}</span> to dispatch
          it.
        </p>
        <Link
          :href="showTrip(leg.tripId)"
          prefetch="hover"
          class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
          >View whole trip</Link
        >
      </div>
    </div>
  </section>
</template>

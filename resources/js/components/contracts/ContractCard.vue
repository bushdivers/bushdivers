<script setup lang="ts">
import { Link, useHttp } from '@inertiajs/vue3'
import { CircleAlert, CircleCheck, X } from '@lucide/vue'
import { computed, watch } from 'vue'

import {
  type Metar,
  categoryBadge,
  runwaySurface,
} from '@/components/airport/airport'
import FuelOffers from '@/components/airport/FuelOffers.vue'
import MetarSummary from '@/components/airport/MetarSummary.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { deg, ft, money, nm, timeLeft } from '@/lib/format'
import { dispatch } from '@/routes'
import { metar as metarRoute } from '@/routes/airport'

import { type Contract, contractTitle, isPassenger, loadText } from './contract'

/**
 * A picked contract: route, load, pay, the destination, and Take. After
 * Take it confirms (`taken`, with Dispatch next) or says why it didn't work
 * (`failed`, with Try again when the contract is still free).
 */
const props = defineProps<{
  contract: Contract
  now: Date
  state?: 'taken' | 'failed'
  message?: string
  canRetry?: boolean
}>()
defineEmits<{ close: []; take: [id: number] }>()

const destination = computed(() => props.contract.arr_airport)

// The destination's weather, looked up when the contract changes.
const weather = useHttp<Record<string, never>, { metar: Metar | null }>(
  'get',
  () => metarRoute.url(destination.value.identifier),
  {}
)
watch(
  () => destination.value.identifier,
  () => {
    weather.cancel()
    weather.submit().catch(() => {
      // Shown as "No weather report" below; nothing else to do.
    })
  },
  { immediate: true }
)
const metar = computed(() =>
  weather.processing ? undefined : (weather.response?.metar ?? null)
)

const stats = computed(() => [
  {
    label: 'Distance',
    value: `${nm(props.contract.distance)} · ${deg(props.contract.heading)}`,
  },
  { label: 'Load', value: loadText(props.contract) },
  { label: 'Pays', value: money(props.contract.contract_value), good: true },
  { label: 'Expires', value: timeLeft(props.contract.expires_at, props.now) },
])

const runway = computed(() => {
  const a = destination.value
  if (!a.longest_runway_length) return null
  return `${runwaySurface(a.longest_runway_surface)} · ${ft(a.longest_runway_length)}`
})
</script>

<template>
  <section :aria-labelledby="`contract-${contract.id}`" class="space-y-4 p-4">
    <div role="status" aria-live="polite">
      <p
        v-if="state === 'taken'"
        class="flex items-center gap-2 rounded-lg bg-good-soft px-3 py-2 text-sm font-semibold text-good"
      >
        <CircleCheck class="size-4 shrink-0" aria-hidden="true" />
        Added to My contracts
      </p>
      <p
        v-else-if="state === 'failed'"
        class="flex items-start gap-2 rounded-lg bg-danger-soft px-3 py-2 text-sm font-semibold text-danger"
      >
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        {{ message }}
      </p>
    </div>

    <header class="flex items-start justify-between gap-3">
      <div class="min-w-0 space-y-1.5">
        <Badge
          :class="[
            'border-transparent',
            isPassenger(contract)
              ? 'bg-primary-soft text-primary-text'
              : 'bg-info-soft text-info',
          ]"
        >
          {{ isPassenger(contract) ? 'Passengers' : 'Cargo' }}
        </Badge>
        <h2
          :id="`contract-${contract.id}`"
          class="text-lg leading-tight font-bold"
        >
          {{ contractTitle(contract) }}
        </h2>
      </div>
      <Button
        variant="outline"
        size="icon-sm"
        class="shrink-0 cursor-pointer"
        aria-label="Close contract"
        @click="$emit('close')"
      >
        <X />
      </Button>
    </header>

    <!-- Route -->
    <div class="flex items-center gap-3 font-mono text-base font-semibold">
      {{ contract.dep_airport.identifier }}
      <span
        class="flex-1 border-t-2 border-dashed border-primary"
        aria-hidden="true"
      />
      <span class="sr-only">to</span>
      {{ destination.identifier }}
    </div>

    <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
      <div v-for="stat in stats" :key="stat.label">
        <dt
          class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
        >
          {{ stat.label }}
        </dt>
        <dd
          :class="[
            'mt-0.5 font-mono text-sm font-semibold',
            stat.good ? 'text-good' : '',
          ]"
        >
          {{ stat.value }}
        </dd>
      </div>
    </dl>

    <!-- Destination -->
    <div class="space-y-2 rounded-xl border bg-surface-2 p-3">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h3
            class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
          >
            At <span class="font-mono">{{ destination.identifier }}</span>
          </h3>
          <p class="truncate text-sm font-semibold">{{ destination.name }}</p>
          <p v-if="runway" class="font-mono text-xs text-muted-foreground">
            {{ runway }}
          </p>
        </div>
        <Badge
          v-if="metar?.flight_category"
          :class="[
            'shrink-0 border-transparent',
            categoryBadge(metar.flight_category),
          ]"
        >
          {{ metar.flight_category }}
        </Badge>
      </div>

      <p v-if="metar === undefined" class="text-sm text-muted-foreground">
        Loading weather…
      </p>
      <MetarSummary v-else-if="metar" :metar="metar" compact />
      <p v-else class="text-sm text-muted-foreground">
        No weather report near here.
      </p>

      <FuelOffers :airport="destination" />
    </div>

    <div v-if="state === 'taken'" class="flex gap-2">
      <Button
        as-child
        class="h-10 flex-1 cursor-pointer text-[15px] font-semibold"
      >
        <Link :href="dispatch()" prefetch="click">Dispatch</Link>
      </Button>
      <Button
        variant="outline"
        class="h-10 cursor-pointer"
        @click="$emit('close')"
      >
        Keep browsing
      </Button>
    </div>
    <Button
      v-else-if="state !== 'failed' || canRetry"
      class="h-10 w-full cursor-pointer text-[15px] font-semibold"
      @click="$emit('take', contract.id)"
    >
      {{ state === 'failed' ? 'Try again' : 'Take contract' }}
    </Button>
  </section>
</template>

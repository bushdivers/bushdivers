<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ChevronRight, Search } from '@lucide/vue'
import { computed, ref } from 'vue'

import { type AirportInfo, runwaySurface } from '@/components/airport/airport'
import { count, ft, lb, money, nm, timeLeft } from '@/lib/format'
import { airport as airportRoute } from '@/routes'

import {
  type Contract,
  type ContractFilters,
  type ContractKind,
  activeFilterCount,
  contractTitle,
  loadText,
} from './contract'

/**
 * The left panel on Find contracts: search for another airport, then the
 * contracts leaving this one, filtered and sorted.
 */
const props = defineProps<{
  airport: AirportInfo
  /** Every contract here, and the ones that pass the filters. */
  total: number
  contracts: Contract[]
  selectedId: number | null
  generating: boolean
  now: Date
  /** The airport line opens the airport card (when there's no room for it
   * beside this panel). */
  airportDetails?: boolean
}>()
const filters = defineModel<ContractFilters>('filters', { required: true })
defineEmits<{ select: [id: number]; resetFilters: []; showAirport: [] }>()

const search = ref('')
function goTo() {
  const icao = search.value.trim().toUpperCase()
  if (icao && icao !== props.airport.identifier) {
    router.visit(airportRoute.url(icao))
  }
}

const kinds: { value: ContractKind; label: string }[] = [
  { value: 'all', label: 'Cargo + pax' },
  { value: 'cargo', label: 'Cargo' },
  { value: 'passenger', label: 'Passengers' },
]

const runway = computed(() =>
  props.airport.longest_runway_length
    ? `${ft(props.airport.longest_runway_length)} ${runwaySurface(props.airport.longest_runway_surface).toLowerCase()}`
    : null
)

const airportLine = computed(() =>
  [props.airport.identifier, props.airport.name, runway.value]
    .filter(Boolean)
    .join(' · ')
)

const summary = computed(() => {
  const shown = props.contracts.length
  const head =
    shown === props.total
      ? `${count(shown)} ${shown === 1 ? 'contract' : 'contracts'}`
      : `${count(shown)} of ${count(props.total)} contracts`
  const limits = []
  if (filters.value.maxDistance !== null) {
    limits.push(`within ${nm(filters.value.maxDistance)}`)
  }
  if (filters.value.maxLoad !== null) {
    limits.push(`up to ${lb(filters.value.maxLoad)}`)
  }
  return [head, ...limits].join(' · ')
})

const soon = (c: Contract) =>
  new Date(c.expires_at).getTime() - props.now.getTime() < 86_400_000
</script>

<template>
  <section aria-labelledby="contracts-heading" class="flex min-h-0 flex-col">
    <form
      role="search"
      class="flex items-center gap-2 rounded-t-2xl border-b px-4 py-2.5 focus-within:ring-2 focus-within:ring-ring focus-within:ring-inset"
      @submit.prevent="goTo"
    >
      <Search
        class="size-4 shrink-0 text-muted-foreground"
        aria-hidden="true"
      />
      <label for="airport-search" class="sr-only">Go to airport (ICAO)</label>
      <input
        id="airport-search"
        v-model="search"
        type="search"
        placeholder="Go to ICAO"
        autocomplete="off"
        class="min-w-0 flex-1 bg-transparent font-mono text-sm uppercase outline-none placeholder:text-foreground-2"
      />
    </form>

    <header class="space-y-2.5 border-b px-4 py-3">
      <div>
        <div class="flex items-center justify-between gap-3">
          <p class="truncate font-mono text-xs text-muted-foreground">
            {{ airportLine }}
          </p>
          <button
            v-if="airportDetails"
            id="airport-details"
            type="button"
            class="-my-1 flex shrink-0 cursor-pointer items-center gap-0.5 rounded py-1 text-xs font-semibold text-primary-text outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
            @click="$emit('showAirport')"
          >
            Airport info
            <ChevronRight class="size-3.5" aria-hidden="true" />
          </button>
        </div>
        <h1 id="contracts-heading" class="text-base font-bold">
          {{ summary }}
        </h1>
      </div>

      <div class="flex flex-wrap gap-1.5" aria-label="Contract type">
        <button
          v-for="kind in kinds"
          :key="kind.value"
          type="button"
          :aria-pressed="filters.kind === kind.value"
          :class="[
            'cursor-pointer rounded-full border px-3 py-1 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
            filters.kind === kind.value
              ? 'border-primary bg-primary-soft font-semibold text-primary-text'
              : 'bg-surface text-foreground-2 hover:bg-sunken',
          ]"
          @click="filters = { ...filters, kind: kind.value }"
        >
          {{ kind.label }}
        </button>
      </div>
    </header>

    <p
      v-if="generating"
      class="px-4 py-8 text-center text-sm text-muted-foreground"
      role="status"
    >
      Finding work at
      <span class="font-mono">{{ airport.identifier }}</span>…
    </p>

    <div
      v-else-if="contracts.length === 0"
      class="space-y-3 px-4 py-8 text-center text-sm text-muted-foreground"
    >
      <template v-if="total > 0">
        <p>No contracts here match your filters.</p>
        <button
          type="button"
          class="cursor-pointer rounded font-semibold text-primary-text outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
          @click="$emit('resetFilters')"
        >
          Reset filters ({{ activeFilterCount(filters) }})
        </button>
      </template>
      <p v-else>
        No contracts at
        <span class="font-mono">{{ airport.identifier }}</span> right now.
      </p>
    </div>

    <ul v-else class="min-h-0 divide-y overflow-y-auto">
      <li v-for="c in contracts" :key="c.id">
        <button
          type="button"
          :aria-pressed="c.id === selectedId"
          :class="[
            'w-full cursor-pointer border-l-3 py-2.5 pr-4 pl-[13px] text-left outline-none focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset',
            c.id === selectedId
              ? 'border-primary bg-primary-soft'
              : 'border-transparent hover:bg-sunken',
          ]"
          @click="$emit('select', c.id)"
        >
          <span class="flex items-start justify-between gap-3">
            <span class="text-sm leading-snug font-semibold">
              {{ contractTitle(c) }}
            </span>
            <span class="shrink-0 font-mono text-sm font-semibold text-good">
              {{ money(c.contract_value) }}
            </span>
          </span>
          <span
            class="mt-1 flex flex-wrap gap-x-2.5 font-mono text-xs text-muted-foreground"
          >
            <span>→ {{ c.arr_airport.identifier }}</span>
            <span>{{ nm(c.distance) }}</span>
            <span>{{ loadText(c) }}</span>
            <span :class="soon(c) ? 'font-semibold text-warn' : ''">
              {{ timeLeft(c.expires_at, now) }}
            </span>
          </span>
        </button>
      </li>
    </ul>
  </section>
</template>

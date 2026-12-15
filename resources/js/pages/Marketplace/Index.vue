<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { Search } from '@lucide/vue'
import { computed, reactive } from 'vue'

import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import {
  type MarketShow,
  type MarketType,
  countBy,
  emptyFilters,
  filterMarket,
  lowestPrice,
} from '@/components/marketplace/marketplace'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Slider } from '@/components/ui/slider'
import { count, kt, lb, money } from '@/lib/format'
import { mine } from '@/routes/aircraft'
import { used as typePage } from '@/routes/marketplace/list'

/**
 * Aircraft types for sale, new and used, with filters on the left. A card
 * opens the type: buy it new or pick a used one. The admin buyer buys for
 * the Bush Divers fleet with the airline's balance.
 */
const props = defineProps<{
  fleet: MarketType[]
  buyer: 'user' | 'admin'
  balance: number
  aircraftTypes: { value: number; label: string }[]
}>()

const filters = reactive(emptyFilters())
const shown = computed(() => filterMarket(props.fleet, filters, props.balance))
const showOptions: { value: MarketShow; label: string }[] = [
  { value: 'all', label: 'All' },
  { value: 'new', label: 'New' },
  { value: 'used', label: 'Used' },
]

const kindLabel = (v: number | null) =>
  props.aircraftTypes.find((t) => t.value === v)?.label ?? 'Other'
const kindCounts = computed(() => countBy(props.fleet, (t) => t.aircraftType))
const kinds = computed(() =>
  props.aircraftTypes.filter((t) => kindCounts.value.has(t.value))
)
const makerCounts = computed(() => countBy(props.fleet, (t) => t.manufacturer))
const makers = computed(() => [...makerCounts.value.keys()].sort())

// The slider runs to the dearest price on offer; at the top it means any.
const topPrice = computed(() =>
  Math.max(0, ...props.fleet.map((t) => lowestPrice(t, 'all') ?? 0))
)
const priceStep = 10000
const priceModel = computed({
  get: () => [filters.maxPrice ?? topPrice.value],
  set: ([v]) => {
    const value = v ?? topPrice.value
    filters.maxPrice = value >= topPrice.value ? null : value
  },
})

function toggle<T>(list: T[], value: T) {
  const i = list.indexOf(value)
  if (i === -1) list.push(value)
  else list.splice(i, 1)
}
const clear = () => Object.assign(filters, emptyFilters())
const usedCount = computed(
  () => shown.value.filter((t) => t.usedFrom !== null).length
)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head title="Aircraft marketplace" />

  <div class="space-y-4">
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
      <Link
        :href="mine()"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >My aircraft</Link
      >
      / <span aria-current="page">Marketplace</span>
    </nav>

    <header class="flex flex-wrap items-center gap-x-4 gap-y-3">
      <h1 class="text-[22px] font-bold">
        {{ buyer === 'admin' ? 'Buy for the fleet' : 'Aircraft marketplace' }}
      </h1>
      <SegmentedControl
        v-model="filters.show"
        label="New or used"
        :options="showOptions"
      />
      <p class="ml-auto text-sm text-foreground-2">
        {{ buyer === 'admin' ? 'Airline balance' : 'Balance' }}
        <span class="font-mono font-semibold text-foreground">{{
          money(balance)
        }}</span>
      </p>
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[260px_1fr]">
      <!-- Filters -->
      <aside
        aria-label="Filters"
        class="space-y-4 rounded-2xl border bg-card p-4 shadow-card lg:sticky lg:top-16"
      >
        <div class="relative">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
          />
          <Input
            v-model="filters.search"
            type="search"
            placeholder="Name, type code, maker"
            aria-label="Search aircraft"
            class="pl-9"
          />
        </div>

        <fieldset v-if="kinds.length > 1" class="space-y-2">
          <legend :class="[eyebrow, 'mb-2']">Type</legend>
          <div
            v-for="k in kinds"
            :key="k.value"
            class="flex items-center gap-2"
          >
            <Checkbox
              :id="`kind-${k.value}`"
              :model-value="filters.kinds.includes(k.value)"
              @update:model-value="toggle(filters.kinds, k.value)"
            />
            <Label :for="`kind-${k.value}`" class="flex-1 font-normal">{{
              k.label
            }}</Label>
            <span class="font-mono text-xs text-muted-foreground">{{
              kindCounts.get(k.value)
            }}</span>
          </div>
        </fieldset>

        <fieldset v-if="makers.length > 1" class="space-y-2">
          <legend :class="[eyebrow, 'mb-2']">Manufacturer</legend>
          <div class="max-h-64 space-y-2 overflow-y-auto pr-1" tabindex="-1">
            <div
              v-for="(m, i) in makers"
              :key="m"
              class="flex items-center gap-2"
            >
              <Checkbox
                :id="`maker-${i}`"
                :model-value="filters.makers.includes(m)"
                @update:model-value="toggle(filters.makers, m)"
              />
              <Label :for="`maker-${i}`" class="flex-1 font-normal">{{
                m
              }}</Label>
              <span class="font-mono text-xs text-muted-foreground">{{
                makerCounts.get(m)
              }}</span>
            </div>
          </div>
        </fieldset>

        <fieldset class="space-y-2">
          <legend :class="[eyebrow, 'mb-2']">Options</legend>
          <div class="flex items-center gap-2">
            <Checkbox id="opt-floats" v-model="filters.floats" />
            <Label for="opt-floats" class="font-normal"
              >Floats or amphibian available</Label
            >
          </div>
          <div class="flex items-center gap-2">
            <Checkbox id="opt-budget" v-model="filters.inBudget" />
            <Label for="opt-budget" class="font-normal"
              >Within
              {{ buyer === 'admin' ? 'the airline' : 'my' }} balance</Label
            >
          </div>
        </fieldset>

        <div v-if="topPrice > 0" class="space-y-2">
          <div class="flex items-baseline justify-between">
            <span :class="eyebrow">Max price</span>
            <span class="font-mono text-xs">{{
              filters.maxPrice === null ? 'Any' : money(filters.maxPrice)
            }}</span>
          </div>
          <Slider
            v-model="priceModel"
            :min="0"
            :max="topPrice"
            :step="priceStep"
            label="Max price"
            :value-text="
              filters.maxPrice === null ? 'Any price' : money(filters.maxPrice)
            "
          />
        </div>

        <Button variant="outline" class="w-full" @click="clear">
          Clear filters
        </Button>
      </aside>

      <!-- Types -->
      <section aria-labelledby="results">
        <p id="results" class="mb-3 text-sm text-foreground-2">
          {{ count(shown.length) }} aircraft
          {{ shown.length === 1 ? 'type' : 'types' }}
          <template v-if="filters.show !== 'new'">
            · {{ usedCount }} sold used</template
          >
        </p>
        <ul
          v-if="shown.length"
          class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
          <li v-for="t in shown" :key="t.id">
            <Link
              :href="typePage({ fleet: t.id, buyer })"
              prefetch="hover"
              class="flex h-full flex-col rounded-2xl border bg-card p-4 shadow-card transition-shadow outline-none hover:shadow-card-hover focus-visible:ring-3 focus-visible:ring-ring/50"
            >
              <span class="flex items-start justify-between gap-2">
                <span class="min-w-0">
                  <span class="block leading-tight font-bold">{{
                    t.name
                  }}</span>
                  <span class="block text-xs text-muted-foreground"
                    >{{ t.manufacturer }} ·
                    <span class="font-mono">{{ t.type }}</span></span
                  >
                </span>
                <Badge
                  class="shrink-0 border-transparent bg-sunken text-foreground-2"
                  >{{ kindLabel(t.aircraftType) }}</Badge
                >
              </span>
              <AircraftImage :src="t.imageUrl" class="mt-3 h-28" />
              <span
                class="mt-3 border-b pb-3 font-mono text-xs text-foreground-2"
              >
                {{ lb(t.payload) }} · {{ count(t.seats) }}
                {{ t.seats === 1 ? 'seat' : 'seats' }} ·
                {{ kt(t.cruise) }}
              </span>
              <span class="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                <span class="text-sm text-foreground-2">New</span>
                <span class="text-right font-mono text-sm font-semibold">{{
                  t.newPrice === null ? 'Not built' : money(t.newPrice)
                }}</span>
                <span class="text-sm text-foreground-2">Used from</span>
                <span
                  :class="[
                    'text-right font-mono text-sm font-semibold',
                    t.usedFrom !== null ? 'text-good' : 'text-muted-foreground',
                  ]"
                  >{{ t.usedFrom === null ? '—' : money(t.usedFrom) }}</span
                >
              </span>
              <span class="mt-auto flex flex-wrap gap-1.5 pt-3">
                <Badge
                  v-if="t.hasFloats"
                  class="border-transparent bg-info-soft text-info"
                  >Floats available</Badge
                >
                <Badge
                  v-if="(lowestPrice(t, filters.show) ?? Infinity) <= balance"
                  class="border-transparent bg-good-soft text-good"
                  >In your budget</Badge
                >
              </span>
            </Link>
          </li>
        </ul>
        <div
          v-else
          class="rounded-2xl border bg-card p-6 text-sm text-muted-foreground shadow-card"
        >
          No aircraft match these filters.
          <button
            type="button"
            class="font-semibold text-primary-text underline-offset-4 hover:underline"
            @click="clear"
          >
            Clear filters
          </button>
        </div>
      </section>
    </div>
  </div>
</template>

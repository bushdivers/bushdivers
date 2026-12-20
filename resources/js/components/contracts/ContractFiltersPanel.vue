<script setup lang="ts">
import { computed } from 'vue'

import { Slider } from '@/components/ui/slider'
import { lb, nm } from '@/lib/format'

import {
  type ContractFilters,
  type ContractSort,
  activeFilterCount,
  defaultFilters,
  distanceRange,
  loadRange,
} from './contract'

/**
 * Limits and order for the contract list. The top of each slider means
 * "any". The distance limit is drawn on the map as a range ring.
 */
const filters = defineModel<ContractFilters>({ required: true })

const sorts: { value: ContractSort; label: string }[] = [
  { value: 'distance', label: 'Nearest' },
  { value: 'pay', label: 'Best pay' },
  { value: 'payPerNm', label: 'Pay per nm' },
  { value: 'expiry', label: 'Expiring soon' },
]

/** Slider value for a limit, and the limit for a slider value. */
const sliderValue = (limit: number | null, max: number) => [limit ?? max]
const limitFrom = (value: number[] | undefined, max: number) => {
  const v = value?.[0] ?? max
  return v >= max ? null : v
}

const distance = computed({
  get: () => sliderValue(filters.value.maxDistance, distanceRange.max),
  set: (value) => {
    filters.value = {
      ...filters.value,
      maxDistance: limitFrom(value, distanceRange.max),
    }
  },
})

const load = computed({
  get: () => sliderValue(filters.value.maxLoad, loadRange.max),
  set: (value) => {
    filters.value = {
      ...filters.value,
      maxLoad: limitFrom(value, loadRange.max),
    }
  },
})

const distanceText = computed(() =>
  filters.value.maxDistance === null ? 'Any' : nm(filters.value.maxDistance)
)
const loadText = computed(() =>
  filters.value.maxLoad === null ? 'Any' : lb(filters.value.maxLoad)
)

const changed = computed(
  () =>
    activeFilterCount(filters.value) > 0 || filters.value.sort !== 'distance'
)
</script>

<template>
  <section aria-labelledby="filters-heading" class="space-y-4">
    <header class="flex items-center justify-between gap-3">
      <h2 id="filters-heading" class="text-sm font-bold">Filters</h2>
      <button
        v-if="changed"
        type="button"
        class="cursor-pointer rounded text-sm font-semibold text-primary-text outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
        @click="filters = { ...defaultFilters }"
      >
        Reset
      </button>
    </header>

    <!-- The slider thumbs carry the name and value for screen readers. -->
    <div class="space-y-2">
      <div
        class="flex items-baseline justify-between gap-3 text-sm"
        aria-hidden="true"
      >
        <span>Max distance</span>
        <span class="font-mono font-semibold">{{ distanceText }}</span>
      </div>
      <Slider
        v-model="distance"
        :min="distanceRange.min"
        :max="distanceRange.max"
        :step="distanceRange.step"
        label="Max distance"
        :value-text="distanceText"
      />
    </div>

    <div class="space-y-2">
      <div
        class="flex items-baseline justify-between gap-3 text-sm"
        aria-hidden="true"
      >
        <span>Max load</span>
        <span class="font-mono font-semibold">{{ loadText }}</span>
      </div>
      <Slider
        v-model="load"
        :min="loadRange.min"
        :max="loadRange.max"
        :step="loadRange.step"
        label="Max load"
        :value-text="loadText"
      />
      <p class="text-xs text-muted-foreground">
        Passengers count as 170 lb each.
      </p>
    </div>

    <fieldset class="space-y-2">
      <legend class="text-sm">Sort by</legend>
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="sort in sorts"
          :key="sort.value"
          type="button"
          :aria-pressed="filters.sort === sort.value"
          :class="[
            'cursor-pointer rounded-full border px-3 py-1 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
            filters.sort === sort.value
              ? 'border-primary bg-primary-soft font-semibold text-primary-text'
              : 'bg-surface text-foreground-2 hover:bg-sunken',
          ]"
          @click="filters = { ...filters, sort: sort.value }"
        >
          {{ sort.label }}
        </button>
      </div>
    </fieldset>
  </section>
</template>

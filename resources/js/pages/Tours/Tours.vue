<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Search } from '@lucide/vue'
import { computed, reactive } from 'vue'

import SegmentedControl from '@/components/SegmentedControl.vue'
import TourCard from '@/components/tours/TourCard.vue'
import {
  DIFFICULTIES,
  type Joined,
  type TourSummary,
  emptyFilters,
  filterTours,
} from '@/components/tours/tours'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

/**
 * Every published tour as a card, with the pilot's progress on those they
 * have joined. Joined / not joined, region, difficulty and search filter
 * on the page: the list is short.
 */
const props = defineProps<{ tours: TourSummary[] }>()

const filters = reactive(emptyFilters())
const shown = computed(() => filterTours(props.tours, filters))

const joinedCount = computed(() => props.tours.filter((t) => t.mine).length)
const joinedOptions = computed<
  { value: Joined; label: string; count: number }[]
>(() => [
  { value: 'all', label: 'All', count: props.tours.length },
  { value: 'joined', label: 'Joined', count: joinedCount.value },
  {
    value: 'not-joined',
    label: 'Not joined',
    count: props.tours.length - joinedCount.value,
  },
])

const regions = computed(() =>
  [
    ...new Set(props.tours.map((t) => t.region).filter((r) => r !== null)),
  ].sort()
)
const difficulties = computed(() =>
  DIFFICULTIES.filter((d) => props.tours.some((t) => t.difficulty === d))
)

const chip = (on: boolean) => [
  'rounded-full',
  on &&
    'border-primary bg-primary-soft text-primary-text hover:bg-primary-soft',
]
const clear = () => Object.assign(filters, emptyFilters())
</script>

<template>
  <Head title="Tours" />

  <div class="space-y-4">
    <header class="flex flex-wrap items-center gap-x-4 gap-y-3">
      <h1 class="text-[22px] font-bold">Tours</h1>
      <SegmentedControl
        v-if="tours.length"
        v-model="filters.joined"
        label="Joined or not"
        :options="joinedOptions"
      />
      <div v-if="tours.length" class="relative w-full sm:ml-auto sm:w-72">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <Input
          v-model="filters.search"
          type="search"
          placeholder="Tour, region or airport"
          aria-label="Search tours"
          class="pl-9"
        />
      </div>
    </header>

    <div
      v-if="regions.length || difficulties.length"
      class="flex flex-wrap gap-2"
    >
      <div
        v-if="regions.length"
        role="group"
        aria-label="Region"
        class="flex flex-wrap gap-2"
      >
        <Button
          variant="outline"
          size="sm"
          :aria-pressed="filters.region === null"
          :class="chip(filters.region === null)"
          @click="filters.region = null"
        >
          All regions
        </Button>
        <Button
          v-for="r in regions"
          :key="r"
          variant="outline"
          size="sm"
          :aria-pressed="filters.region === r"
          :class="chip(filters.region === r)"
          @click="filters.region = filters.region === r ? null : r"
        >
          {{ r }}
        </Button>
      </div>
      <div
        v-if="difficulties.length"
        role="group"
        aria-label="Difficulty"
        class="flex flex-wrap gap-2"
      >
        <Button
          v-for="d in difficulties"
          :key="d"
          variant="outline"
          size="sm"
          :aria-pressed="filters.difficulty === d"
          :class="chip(filters.difficulty === d)"
          @click="filters.difficulty = filters.difficulty === d ? null : d"
        >
          {{ d }}
        </Button>
      </div>
    </div>

    <ul v-if="shown.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <li v-for="t in shown" :key="t.id">
        <TourCard :tour="t" />
      </li>
    </ul>
    <div
      v-else
      class="rounded-2xl border bg-card p-6 text-sm text-muted-foreground shadow-card"
    >
      <template v-if="tours.length">
        No tours match these filters.
        <button
          type="button"
          class="font-semibold text-primary-text underline-offset-4 hover:underline"
          @click="clear"
        >
          Clear filters
        </button>
      </template>
      <template v-else>There are no tours yet. Check back soon.</template>
    </div>
  </div>
</template>

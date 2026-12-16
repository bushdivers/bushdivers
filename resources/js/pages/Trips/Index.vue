<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ArrowRight, Plus, Route } from '@lucide/vue'

import type { TripStatus } from '@/components/trips/trip'
import TripActionsMenu from '@/components/trips/TripActionsMenu.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { daysAgo } from '@/lib/format'
import { create, load, show } from '@/routes/trips'

/** The pilot's trips: the one being flown, drafts, then completed ones. */
defineProps<{
  trips: {
    id: number
    name: string
    status: TripStatus
    route: string[]
    contracts: number
    updated_at: string
  }[]
}>()

const status: Record<TripStatus, { label: string; class: string }> = {
  active: { label: 'Flying', class: 'bg-info text-white dark:text-background' },
  planned: { label: 'Planned', class: 'bg-info-soft text-info' },
  draft: { label: 'Draft', class: 'bg-sunken text-foreground-2' },
  completed: { label: 'Completed', class: 'bg-good-soft text-good' },
}
</script>

<template>
  <Head title="Plan a trip" />

  <div class="space-y-3">
    <header class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-[22px] font-bold">Plan a trip</h1>
        <p class="text-sm text-foreground-2">
          Stack contracts into a multi-leg route for one aircraft, then fly it a
          leg at a time.
        </p>
      </div>
      <Button as-child size="lg">
        <Link :href="create()"><Plus aria-hidden="true" /> New trip</Link>
      </Button>
    </header>

    <div
      v-if="trips.length === 0"
      class="flex flex-col items-center rounded-2xl border bg-card px-6 py-12 text-center shadow-card"
    >
      <span
        class="flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary-text"
      >
        <Route class="size-5" aria-hidden="true" />
      </span>
      <p class="mt-3 font-semibold">No trips yet</p>
      <p class="mt-1 max-w-sm text-sm text-muted-foreground">
        Pick an aircraft, then add contracts along the way. Each leg shows
        what's on board, fuel and weight before you dispatch it.
      </p>
    </div>

    <ul
      v-else
      class="divide-y overflow-hidden rounded-2xl border bg-card shadow-card"
    >
      <li
        v-for="trip in trips"
        :key="trip.id"
        class="flex items-center pr-2 transition-colors hover:bg-sunken/60"
      >
        <Link
          :href="trip.status === 'draft' ? load(trip.id) : show(trip.id)"
          prefetch="hover"
          class="flex min-w-0 flex-1 items-center gap-4 px-4 py-3 outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
        >
          <div class="min-w-0 flex-1">
            <p class="flex items-center gap-2">
              <span class="truncate font-semibold">{{ trip.name }}</span>
              <Badge
                :class="['border-transparent', status[trip.status].class]"
                >{{ status[trip.status].label }}</Badge
              >
            </p>
            <p class="truncate font-mono text-xs text-foreground-2">
              {{ trip.route.join(' → ') }}
            </p>
          </div>
          <span class="hidden text-xs text-muted-foreground sm:block"
            >{{ trip.contracts }}
            {{ trip.contracts === 1 ? 'contract' : 'contracts' }} · changed
            {{ daysAgo(trip.updated_at) }}</span
          >
          <ArrowRight class="size-4 text-muted-foreground" aria-hidden="true" />
        </Link>
        <TripActionsMenu :trip="trip" />
      </li>
    </ul>
  </div>
</template>

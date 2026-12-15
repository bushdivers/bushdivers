<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ChevronLeft, Plane, X } from '@lucide/vue'

import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { count, dayDate, hhmm, money, nm } from '@/lib/format'
import { detail } from '@/routes/logbook'

import { type LogbookRow, bandBadge } from './logbook'

/**
 * The flight picked on the logbook map, in brief, with a way through to
 * its full page.
 */
defineProps<{ flight: LogbookRow }>()
defineEmits<{ close: [] }>()
</script>

<template>
  <section aria-labelledby="summary-title" class="space-y-4 p-4">
    <div class="flex items-start justify-between gap-2">
      <button
        type="button"
        class="-ml-1 inline-flex items-center gap-1 rounded-md text-sm font-semibold text-primary-text outline-none focus-visible:ring-3 focus-visible:ring-ring/50 md:hidden"
        @click="$emit('close')"
      >
        <ChevronLeft class="size-4" aria-hidden="true" /> All flights
      </button>
      <p class="hidden text-sm text-foreground-2 md:block">
        {{ dayDate(flight.submittedAt) }}
        <span v-if="flight.inReview" class="font-semibold text-warn"
          >· In review</span
        >
      </p>
      <Button
        variant="ghost"
        size="icon"
        class="-mt-1 -mr-1 hidden size-8 md:inline-flex"
        aria-label="Close"
        @click="$emit('close')"
      >
        <X class="size-4" aria-hidden="true" />
      </Button>
    </div>

    <div>
      <h2 id="summary-title" class="sr-only">
        {{ flight.departure.icao }} to {{ flight.arrival.icao }}
      </h2>
      <div
        class="flex items-center justify-between gap-2 font-mono text-2xl font-semibold"
        aria-hidden="true"
      >
        <span>{{ flight.departure.icao }}</span>
        <Plane class="size-4 rotate-45 text-primary" />
        <span>{{ flight.arrival.icao }}</span>
      </div>
      <div
        class="mt-1 flex justify-between gap-3 text-xs text-muted-foreground"
      >
        <span>{{ flight.departure.name }}</span>
        <span class="text-right">{{ flight.arrival.name }}</span>
      </div>
      <p class="mt-1 text-sm text-foreground-2 md:hidden">
        {{ dayDate(flight.submittedAt) }}
        <span v-if="flight.inReview" class="font-semibold text-warn"
          >· In review</span
        >
      </p>
    </div>

    <div class="flex flex-wrap gap-1.5">
      <Badge v-if="flight.aircraft" variant="outline" class="font-mono">
        {{ flight.aircraft.registration }}
        <template v-if="flight.aircraft.type">
          · {{ flight.aircraft.type }}</template
        >
      </Badge>
      <Badge
        v-if="flight.tour"
        class="max-w-full border-transparent bg-primary-soft text-primary-text"
      >
        <span class="truncate">Tour · {{ flight.tour }}</span>
      </Badge>
    </div>

    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-y py-3">
      <div>
        <dt class="text-xs text-muted-foreground">Block</dt>
        <dd class="font-mono text-lg font-semibold">
          {{ hhmm(flight.flightTime) }}
        </dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">Distance</dt>
        <dd class="font-mono text-lg font-semibold">
          {{ nm(flight.distance) }}
        </dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">Points</dt>
        <dd class="font-mono text-lg font-semibold">
          {{ count(flight.score) }}
        </dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">Your pay</dt>
        <dd
          :class="[
            'font-mono text-lg font-semibold',
            flight.pay > 0 && 'text-good',
          ]"
        >
          {{ money(flight.pay) }}
        </dd>
      </div>
    </dl>

    <p class="flex items-center justify-between gap-2 text-sm">
      <span
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
        >Landing</span
      >
      <Badge
        v-if="flight.landingBand && flight.landingRate !== null"
        :class="['border-transparent', bandBadge(flight.landingBand)]"
      >
        {{ flight.landingBand }} · {{ count(flight.landingRate) }} fpm
      </Badge>
      <span v-else class="text-muted-foreground">Not recorded</span>
    </p>

    <Button as-child class="w-full">
      <Link :href="detail(flight.id)" prefetch="hover">Full details</Link>
    </Button>
  </section>
</template>

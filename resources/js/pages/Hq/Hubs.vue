<script setup lang="ts">
import { Deferred, Head, Link } from '@inertiajs/vue3'

import HqHeader from '@/components/hq/HqHeader.vue'
import {
  type HqCounts,
  type Hub,
  type HubWeather,
  wind,
} from '@/components/hq/hq'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ft } from '@/lib/format'
import { airport } from '@/routes'
import { fleet } from '@/routes/hq'

/**
 * Each hub: where it is, the weather, the fleet based there and what's on
 * the ground, open contracts, runway and fuel, with links to find work
 * there and see its aircraft.
 */
defineProps<{
  counts: HqCounts
  hubs: Hub[]
  /** Deferred: the latest report at each hub, by ICAO. */
  weather?: Record<string, HubWeather | null>
}>()

const fuel = (hub: Hub) =>
  [hub.avgas && '100LL', hub.jetFuel && 'Jet A'].filter(Boolean).join(' · ') ||
  'None'

const tile = 'flex flex-col-reverse rounded-xl border bg-surface-2 px-3 py-2'
</script>

<template>
  <Head title="Hubs · Bush Divers HQ" />

  <div class="space-y-5">
    <HqHeader :counts="counts" current="hubs" />

    <div
      v-if="hubs.length === 0"
      class="rounded-2xl border bg-card p-8 text-center shadow-card"
    >
      <p class="font-semibold">No hubs yet</p>
    </div>

    <ul class="grid gap-4 lg:grid-cols-2">
      <li
        v-for="hub in hubs"
        :key="hub.icao"
        class="rounded-2xl border bg-card p-5 shadow-card"
      >
        <article :aria-labelledby="`hub-${hub.icao}`">
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
              <h2
                :id="`hub-${hub.icao}`"
                class="font-mono text-2xl font-semibold"
              >
                {{ hub.icao }}
              </h2>
              <p class="truncate font-semibold">{{ hub.name }}</p>
              <p class="truncate text-sm text-muted-foreground">
                {{ [hub.location, hub.country].filter(Boolean).join(', ') }}
              </p>
            </div>
            <Deferred data="weather">
              <template #fallback>
                <div
                  class="h-9 w-24 animate-pulse rounded-lg bg-sunken"
                  aria-label="Loading weather"
                />
              </template>
              <p
                v-if="weather?.[hub.icao]"
                class="shrink-0 text-right font-mono text-sm"
              >
                <span v-if="weather[hub.icao]!.tempC !== null"
                  >{{ Math.round(weather[hub.icao]!.tempC!) }}°C</span
                >
                <template v-if="wind(weather[hub.icao]!)">
                  · {{ wind(weather[hub.icao]!) }}</template
                >
                <span
                  v-if="weather[hub.icao]!.flightCategory"
                  class="block text-xs text-muted-foreground"
                  >{{ weather[hub.icao]!.flightCategory }}</span
                >
              </p>
              <p v-else class="shrink-0 text-xs text-muted-foreground">
                No weather report
              </p>
            </Deferred>
          </div>

          <dl class="mt-4 grid grid-cols-3 gap-2">
            <div :class="tile">
              <dt class="text-xs text-muted-foreground">aircraft based</dt>
              <dd class="font-mono text-lg font-semibold">
                {{ hub.aircraft }}
              </dd>
            </div>
            <div :class="tile">
              <dt class="text-xs text-muted-foreground">on the ground now</dt>
              <dd class="font-mono text-lg font-semibold">
                {{ hub.onGround }}
              </dd>
            </div>
            <div :class="tile">
              <dt class="text-xs text-muted-foreground">open contracts</dt>
              <dd class="font-mono text-lg font-semibold">
                {{ hub.openContracts }}
              </dd>
            </div>
          </dl>

          <dl class="mt-3 divide-y text-sm">
            <div class="flex justify-between gap-4 py-2">
              <dt class="text-foreground-2">Longest runway</dt>
              <dd class="font-mono font-semibold">
                <template v-if="hub.runway.length">
                  {{ ft(hub.runway.length) }}
                  <template v-if="hub.runway.surface">
                    · {{ hub.runway.surface.toLowerCase() }}</template
                  >
                </template>
                <template v-else>—</template>
              </dd>
            </div>
            <div class="flex justify-between gap-4 py-2">
              <dt class="text-foreground-2">Fuel</dt>
              <dd class="font-mono font-semibold">{{ fuel(hub) }}</dd>
            </div>
          </dl>

          <div
            v-if="hub.types.length"
            class="mt-2 flex flex-wrap items-center gap-1.5 text-sm"
          >
            <span class="text-foreground-2">Based here:</span>
            <Badge
              v-for="t in hub.types"
              :key="t"
              class="border-transparent bg-sunken text-foreground-2"
            >
              {{ t }}
            </Badge>
          </div>

          <div class="mt-4 flex flex-wrap gap-2">
            <Button as-child variant="outline">
              <Link :href="airport(hub.icao)" prefetch="click">
                Find contracts from
                <span class="font-mono">{{ hub.icao }}</span>
              </Link>
            </Button>
            <Button v-if="hub.aircraft" as-child variant="ghost">
              <Link
                :href="fleet({ query: { hub: hub.icao } })"
                prefetch="hover"
              >
                Aircraft here
              </Link>
            </Button>
          </div>
        </article>
      </li>
    </ul>
  </div>
</template>

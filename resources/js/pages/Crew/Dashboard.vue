<script setup lang="ts">
import { airport, dispatch, logbook } from '@/routes'
import aircraftRoutes from '@/routes/aircraft'
import { Route, Search, Send } from '@lucide/vue'
import { Deferred, Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import ActionCard from '@/components/ActionCard.vue'
import AirportLink from '@/components/airport/AirportLink.vue'
import ListCard from '@/components/ListCard.vue'
import NextLegCard, { type NextLeg } from '@/components/home/NextLegCard.vue'
import { type Trip, chartStops, legPlans } from '@/components/trips/trip'
import trips from '@/routes/trips'
import { daysAgo, money } from '@/lib/format'

interface NearbyAircraft {
  id: number
  registration: string
  type: string | null
  source: 'fleet' | 'owned' | 'rental'
  rentalCostPerHour: number | null
}

interface RecentFlight {
  id: string
  departure: string | null
  arrival: string | null
  submittedAt: string | null
  pilotTotal: number
}

interface Weather {
  station: string | null
  flightCategory: string | null
  windDegrees: number | null
  windKts: number | null
  gustKts: number | null
}

const props = defineProps<{
  nearbyAircraft: NearbyAircraft[]
  nearbyAircraftTotal: number
  recentFlights: RecentFlight[]
  weather?: Weather | null
  /** The trip being flown, if any. */
  trip: Trip | null
}>()

const page = usePage()
const user = computed(() => page.props.auth.user!)

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Good morning'
  if (hour < 18) return 'Good afternoon'
  return 'Good evening'
})

function windText(w: Weather): string | null {
  if (w.windKts === null) return null
  if (w.windKts === 0) return 'wind calm'
  const direction =
    w.windDegrees === null ? 'VRB' : String(w.windDegrees).padStart(3, '0')
  const gust = w.gustKts ? `G${w.gustKts}` : ''
  return `wind ${direction}/${w.windKts}${gust}`
}

const sourceBadge = {
  fleet: { label: 'Fleet', class: 'bg-info-soft text-info' },
  rental: { label: 'Rental', class: 'bg-warn-soft text-warn' },
  owned: { label: 'Owned', class: 'bg-primary-soft text-primary-text' },
}

// The trip being flown leads Home with its next leg, worked out as on the
// trip's own pages.
const nextLeg = computed<NextLeg | null>(() => {
  const trip = props.trip
  if (!trip) return null
  const plans = legPlans(trip)
  const p = plans.find((plan) => !plan.flown)
  if (!p) return null
  return {
    tripId: trip.id,
    atStart: Number(user.value.current_airport_id) === p.from.id,
    legNumber: p.leg.index + 1,
    legCount: plans.length,
    tripName: trip.name,
    from: { icao: p.from.identifier, name: p.from.name },
    to: { icao: p.to.identifier, name: p.to.name },
    aircraft: {
      registration: trip.aircraft?.registration ?? '',
      type: trip.aircraft?.fleet.name ?? '',
    },
    cargoLb: p.load.weight,
    fuelGal: p.fuel?.minimum ?? 0,
    eteMinutes: p.fuel?.eteMinutes ?? 0,
    pay: p.pay,
    stops: chartStops(trip.stops),
  }
})
</script>

<template>
  <Head title="Home" />

  <div class="space-y-5">
    <div class="space-y-3">
      <header>
        <p class="text-sm text-foreground-2">
          {{ greeting }}, Captain
          <template v-if="user.location">
            · <AirportLink :airport="user.location" />
            {{ user.location.name }}
          </template>
          <Deferred data="weather">
            <template #fallback />
            <template v-if="weather">
              <template v-if="weather.flightCategory">
                · {{ weather.flightCategory }}</template
              ><template v-if="windText(weather)">
                ·
                <span class="font-mono">{{ windText(weather) }}</span></template
              >
            </template>
          </Deferred>
        </p>
        <h1 class="mt-0.5 text-[22px] leading-tight font-bold tracking-tight">
          What do you want to do?
        </h1>
      </header>

      <NextLegCard v-if="nextLeg" :leg="nextLeg" />
    </div>

    <section aria-labelledby="actions-title" class="space-y-3">
      <div class="grid gap-3 md:grid-cols-3">
        <ActionCard
          title="Quick dispatch"
          description="A one-off leg from here. Aircraft, cargo, go."
          :icon="Send"
          tone="accent"
          :href="dispatch.url()"
          prefetch="click"
        />
        <ActionCard
          title="Find contracts"
          description="Browse the jobs waiting at your airport."
          :icon="Search"
          tone="info"
          :href="airport.url(user.location?.identifier)"
          prefetch="click"
        />
        <ActionCard
          title="Plan a new trip"
          description="Chain contracts and fill every leg."
          :icon="Route"
          tone="good"
          :href="trips.create.url()"
          prefetch="hover"
        />
      </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
      <ListCard
        title="Aircraft near you"
        link-label="My aircraft"
        :link-href="aircraftRoutes.mine.url()"
        link-prefetch="hover"
        :is-empty="nearbyAircraft.length === 0"
      >
        <li
          v-for="aircraft in nearbyAircraft"
          :key="`${aircraft.source}-${aircraft.id}`"
          class="flex h-[42px] items-center gap-4 px-4 text-sm"
        >
          <span class="w-[72px] shrink-0 font-mono font-semibold">
            {{ aircraft.registration }}
          </span>
          <span class="min-w-0 flex-1 truncate text-foreground-2">
            {{ aircraft.type }}
            <template v-if="aircraft.rentalCostPerHour !== null">
              ·
              <span class="font-mono"
                >{{ money(aircraft.rentalCostPerHour) }}/hr</span
              >
            </template>
          </span>
          <span
            :class="[
              'rounded-full px-2.5 py-0.5 text-xs font-semibold',
              sourceBadge[aircraft.source].class,
            ]"
          >
            {{ sourceBadge[aircraft.source].label }}
          </span>
        </li>
        <li
          v-if="nearbyAircraftTotal > nearbyAircraft.length"
          class="flex h-[42px] items-center px-4 text-sm text-muted-foreground"
        >
          <Link
            :href="dispatch()"
            prefetch="click"
            class="font-semibold text-primary-text underline-offset-4 hover:underline"
          >
            +{{ nearbyAircraftTotal - nearbyAircraft.length }} more
          </Link>
          <span class="ml-1"
            >at
            <span class="font-mono">{{ user.location?.identifier }}</span></span
          >
        </li>
        <template #empty>
          No aircraft available at
          <span class="font-mono">{{
            user.location?.identifier ?? 'your airport'
          }}</span>
          right now.
        </template>
      </ListCard>

      <ListCard
        title="Recent flights"
        link-label="Logbook"
        :link-href="logbook.url()"
        link-prefetch="hover"
        :is-empty="recentFlights.length === 0"
      >
        <li
          v-for="flight in recentFlights"
          :key="flight.id"
          class="flex h-[42px] items-center gap-4 px-4 text-sm"
        >
          <span class="flex-1 font-mono font-semibold">
            {{ flight.departure }} <span aria-label="to">→</span>
            {{ flight.arrival }}
          </span>
          <span class="text-sm text-muted-foreground first-letter:uppercase">
            {{ flight.submittedAt ? daysAgo(flight.submittedAt) : '' }}
          </span>
          <span
            :class="[
              'w-20 text-right font-mono font-semibold',
              flight.pilotTotal < 0 ? 'text-danger' : 'text-good',
            ]"
          >
            {{ money(flight.pilotTotal) }}
          </span>
        </li>
        <template #empty
          >No flights yet. Your first one will show up here.</template
        >
      </ListCard>
    </div>
  </div>
</template>

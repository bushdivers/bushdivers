<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'

import LegsBar from '@/components/tours/LegsBar.vue'
import TourProgressCard from '@/components/tours/TourProgressCard.vue'
import TourRouteMap from '@/components/tours/TourRouteMap.vue'
import {
  type LegState,
  type MyTour,
  type TourPilot,
  type TourStop,
  type TourSummary,
  difficultyClass,
  legState,
} from '@/components/tours/tours'
import { Badge } from '@/components/ui/badge'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { count, ft, nm, shortDate } from '@/lib/format'
import { tours } from '@/routes'
import { used as typePage } from '@/routes/marketplace/list'

/**
 * One tour: the route on a map, what it's about and its rules, then its
 * legs, eligible aircraft and pilots in tabs. On the right, the pilot's
 * progress (or Join) and the tour's figures.
 */
const props = defineProps<{
  tour: TourSummary & {
    shortestStrip: { icao: string; length: number } | null
    highestAirport: { icao: string; altitude: number } | null
  }
  stops: TourStop[]
  aircraft: { id: number; type: string; name: string; manufacturer: string }[]
  pilots: TourPilot[]
  mine: MyTour | null
}>()

const tab = ref('legs')
const done = props.mine?.done ?? null
const stateOf = (n: number): LegState => legState(n, done)
const stateLabel: Record<LegState, string> = {
  flown: 'Flown',
  next: 'Next',
  'to-fly': '',
}

const initials = (p: TourPilot) =>
  (p.name || p.pilotId)
    .split(' ')
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const th =
  'px-4 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="tour.title" />

  <div class="space-y-3">
    <Link
      :href="tours()"
      class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
      >← All tours</Link
    >

    <header>
      <p v-if="tour.region" :class="eyebrow">{{ tour.region }}</p>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <h1 class="text-[22px] font-bold">{{ tour.title }}</h1>
        <Badge
          v-if="tour.difficulty"
          :class="['border-transparent', difficultyClass[tour.difficulty]]"
          >{{ tour.difficulty }}</Badge
        >
        <Badge
          v-for="tag in tour.tags"
          :key="tag"
          class="border-transparent bg-sunken text-foreground-2"
          >{{ tag }}</Badge
        >
        <p class="font-mono text-sm text-foreground-2">
          {{ count(tour.legs) }} legs · {{ nm(tour.distance) }} ·
          {{ count(tour.pilots) }} pilots
        </p>
      </div>
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
      <div class="min-w-0 space-y-4">
        <!-- Route -->
        <section
          aria-labelledby="route"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 id="route" :class="eyebrow">Route</h2>
            <ul class="flex gap-4 text-xs text-foreground-2" aria-label="Key">
              <li class="flex items-center gap-1.5">
                <span class="h-0.5 w-5 rounded bg-primary" />Flown
              </li>
              <li class="flex items-center gap-1.5">
                <span class="h-0.5 w-5 rounded bg-info" />Next leg
              </li>
              <li class="flex items-center gap-1.5">
                <span class="w-5 border-t-2 border-dashed border-chart-ink" />To
                fly
              </li>
            </ul>
          </div>
          <div class="h-80 overflow-hidden rounded-xl md:h-[26rem]">
            <TourRouteMap :stops="stops" :done="done" />
          </div>
        </section>

        <!-- About -->
        <section
          aria-labelledby="about"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="about" :class="eyebrow">About</h2>
          <p class="mt-2 text-sm whitespace-pre-line">{{ tour.description }}</p>
          <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-foreground-2">
            <li>
              Fly the legs in order. A leg counts when you land at its
              checkpoint, however many flights it takes to get there.
            </li>
            <li>
              Use an eligible aircraft you own or rent. Fleet aircraft can't fly
              tours.
            </li>
            <li>
              Pick <strong>Tour</strong> on Dispatch, or the flight won't count.
            </li>
            <li>
              Watch your fuel: plan where to carry it, or you might get
              stranded.
            </li>
          </ul>
        </section>

        <Tabs v-model="tab">
          <TabsList aria-label="Tour details">
            <TabsTrigger value="legs"
              >Legs
              <span class="font-mono text-xs">{{
                tour.legs
              }}</span></TabsTrigger
            >
            <TabsTrigger value="aircraft"
              >Eligible aircraft
              <span class="font-mono text-xs">{{
                aircraft.length
              }}</span></TabsTrigger
            >
            <TabsTrigger value="pilots"
              >Pilots
              <span class="font-mono text-xs">{{
                pilots.length
              }}</span></TabsTrigger
            >
          </TabsList>

          <!-- Legs -->
          <TabsContent value="legs">
            <div class="overflow-hidden rounded-2xl border bg-card shadow-card">
              <table class="w-full text-sm">
                <thead class="border-b">
                  <tr>
                    <th :class="[th, 'w-12']">#</th>
                    <th :class="th">Leg</th>
                    <th :class="[th, 'text-right']">Distance</th>
                    <th :class="[th, 'hidden sm:table-cell']">Runway</th>
                    <th :class="[th, 'hidden text-right md:table-cell']">
                      Elevation
                    </th>
                    <th :class="[th, 'w-24']">
                      <span class="sr-only">Status</span>
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr
                    v-for="(s, i) in stops.slice(1)"
                    :key="i"
                    :class="stateOf(i + 1) === 'next' && 'bg-info-soft'"
                  >
                    <td class="px-4 py-2.5 font-mono text-muted-foreground">
                      {{ i + 1 }}
                    </td>
                    <td class="px-4 py-2.5">
                      <span class="font-mono font-semibold"
                        >{{ stops[i]!.icao }} → {{ s.icao }}</span
                      >
                      <span
                        class="block truncate text-xs text-muted-foreground"
                        >{{ s.name }}</span
                      >
                    </td>
                    <td class="px-4 py-2.5 text-right font-mono">
                      {{ nm(s.distance) }}
                    </td>
                    <td class="hidden px-4 py-2.5 sm:table-cell">
                      <template v-if="s.runway">
                        <span class="font-mono">{{ ft(s.runway) }}</span>
                        <span class="ml-1.5 text-xs text-muted-foreground">{{
                          s.surface
                        }}</span>
                      </template>
                      <span v-else class="text-muted-foreground">—</span>
                    </td>
                    <td
                      class="hidden px-4 py-2.5 text-right font-mono md:table-cell"
                    >
                      {{ ft(s.altitude) }}
                    </td>
                    <td class="px-4 py-2.5">
                      <Badge
                        v-if="stateOf(i + 1) !== 'to-fly'"
                        :class="[
                          'border-transparent',
                          stateOf(i + 1) === 'flown'
                            ? 'bg-good-soft text-good'
                            : 'bg-info text-white dark:text-background',
                        ]"
                        >{{ stateLabel[stateOf(i + 1)] }}</Badge
                      >
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </TabsContent>

          <!-- Eligible aircraft -->
          <TabsContent value="aircraft">
            <ul
              v-if="aircraft.length"
              class="divide-y overflow-hidden rounded-2xl border bg-card shadow-card"
            >
              <li
                v-for="a in aircraft"
                :key="a.id"
                class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
              >
                <span class="min-w-0">
                  <span class="font-semibold">{{ a.name }}</span>
                  <span class="text-muted-foreground">
                    · {{ a.manufacturer }}</span
                  >
                </span>
                <span class="flex shrink-0 items-center gap-4">
                  <span class="font-mono text-xs text-foreground-2">{{
                    a.type
                  }}</span>
                  <Link
                    :href="typePage({ fleet: a.id, buyer: 'user' })"
                    class="text-xs font-semibold text-primary-text underline-offset-4 hover:underline"
                    >Buy</Link
                  >
                </span>
              </li>
            </ul>
            <p
              v-else
              class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
            >
              No aircraft have been set for this tour yet.
            </p>
          </TabsContent>

          <!-- Pilots -->
          <TabsContent value="pilots">
            <div
              v-if="pilots.length"
              class="overflow-hidden rounded-2xl border bg-card shadow-card"
            >
              <table class="w-full text-sm">
                <thead class="border-b">
                  <tr>
                    <th :class="[th, 'w-12']">#</th>
                    <th :class="th">Pilot</th>
                    <th :class="[th, 'hidden sm:table-cell']">Progress</th>
                    <th :class="[th, 'hidden md:table-cell']">Last leg</th>
                    <th :class="[th, 'w-28']">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr
                    v-for="p in pilots"
                    :key="p.pilotId"
                    :class="p.isMe && 'bg-primary-soft'"
                    :aria-current="p.isMe ? 'true' : undefined"
                  >
                    <td class="px-4 py-2.5 font-mono text-muted-foreground">
                      {{ p.rank }}
                    </td>
                    <td class="px-4 py-2.5">
                      <span class="flex items-center gap-2.5">
                        <span
                          class="grid size-7 shrink-0 place-items-center rounded-full bg-sunken text-[10px] font-bold text-foreground-2"
                          aria-hidden="true"
                          >{{ initials(p) }}</span
                        >
                        <span class="min-w-0">
                          <span class="block font-mono font-semibold">{{
                            p.pilotId
                          }}</span>
                          <span
                            class="block truncate text-xs text-muted-foreground"
                            >{{ p.isMe ? 'You' : p.name }}</span
                          >
                        </span>
                      </span>
                    </td>
                    <td class="hidden px-4 py-2.5 sm:table-cell">
                      <span class="flex items-center gap-3">
                        <LegsBar
                          class="w-40 max-w-full"
                          :done="p.done"
                          :legs="tour.legs"
                          :label="`${p.pilotId}'s progress`"
                        />
                        <span class="font-mono text-xs"
                          >{{ p.done }}/{{ tour.legs }}</span
                        >
                      </span>
                    </td>
                    <td
                      class="hidden px-4 py-2.5 font-mono text-xs md:table-cell"
                    >
                      {{ shortDate(p.lastLeg) }}
                    </td>
                    <td class="px-4 py-2.5">
                      <Badge
                        :class="[
                          'border-transparent',
                          p.completed
                            ? 'bg-good-soft text-good'
                            : 'bg-sunken text-foreground-2',
                        ]"
                        >{{
                          p.completed
                            ? 'Completed'
                            : p.done > 0
                              ? 'Flying'
                              : 'Not started'
                        }}</Badge
                      >
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p
              v-else
              class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
            >
              Nobody has joined yet. Be the first.
            </p>
          </TabsContent>
        </Tabs>
      </div>

      <!-- Right column -->
      <aside class="space-y-4 lg:sticky lg:top-16">
        <TourProgressCard
          :tour-id="tour.id"
          :stops="stops"
          :mine="mine"
          :pilots="tour.pilots"
        />

        <section
          aria-labelledby="at-a-glance"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="at-a-glance" :class="eyebrow">At a glance</h2>
          <dl class="mt-2 divide-y text-sm">
            <div class="flex justify-between gap-3 py-2">
              <dt class="text-foreground-2">Legs</dt>
              <dd class="font-mono">{{ count(tour.legs) }}</dd>
            </div>
            <div class="flex justify-between gap-3 py-2">
              <dt class="text-foreground-2">Distance</dt>
              <dd class="font-mono">{{ nm(tour.distance) }}</dd>
            </div>
            <div class="flex justify-between gap-3 py-2">
              <dt class="text-foreground-2">Starts at</dt>
              <dd class="font-mono">{{ stops[0]?.icao ?? '—' }}</dd>
            </div>
            <div
              v-if="tour.shortestStrip"
              class="flex justify-between gap-3 py-2"
            >
              <dt class="text-foreground-2">Shortest strip</dt>
              <dd class="font-mono">
                {{ ft(tour.shortestStrip.length) }} at
                {{ tour.shortestStrip.icao }}
              </dd>
            </div>
            <div
              v-if="tour.highestAirport"
              class="flex justify-between gap-3 py-2"
            >
              <dt class="text-foreground-2">Highest airport</dt>
              <dd class="font-mono">
                {{ tour.highestAirport.icao }}
                {{ ft(tour.highestAirport.altitude) }}
              </dd>
            </div>
            <div class="flex justify-between gap-3 py-2">
              <dt class="text-foreground-2">Completed by</dt>
              <dd class="font-mono">
                {{ count(tour.completedBy) }} of {{ count(tour.pilots) }} pilots
              </dd>
            </div>
          </dl>
        </section>
      </aside>
    </div>
  </div>
</template>

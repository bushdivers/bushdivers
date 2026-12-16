<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import DOMPurify from 'dompurify'
import { computed, ref } from 'vue'

import SectionalChart from '@/components/SectionalChart.vue'
import AirportLink from '@/components/airport/AirportLink.vue'
import MissionProgressCard from '@/components/community/MissionProgressCard.vue'
import MissionRouteMap from '@/components/community/MissionRouteMap.vue'
import {
  type Contributor,
  type Ferry,
  type LastMission,
  type Mission,
  type MissionJob,
  deliveredQty,
  initials,
} from '@/components/community/community'
import LegsBar from '@/components/tours/LegsBar.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { count, lb, nm, shortDate } from '@/lib/format'
import { airport, dispatch, jumpseat } from '@/routes'

/**
 * The live community mission: its jobs on a map, what it's about and its
 * rules, then jobs, ferry flights (hub missions) and contributors in tabs,
 * with the mission's progress on the right. Read-only, so it's prefetched
 * from the sidebar. With no live mission, the last one completed.
 */
const props = defineProps<{
  mission: Mission | null
  jobs?: MissionJob[]
  ferries?: Ferry[]
  contributors?: Contributor[]
  lastMission: LastMission | null
}>()

const jobs = computed(() => props.jobs ?? [])
const ferries = computed(() => props.ferries ?? [])
const contributors = computed(() => props.contributors ?? [])

const tab = ref('jobs')
const description = computed(() =>
  DOMPurify.sanitize(props.mission?.description ?? '')
)
const distance = computed(() =>
  jobs.value.reduce((sum, j) => sum + (j.distance ?? 0), 0)
)

const page = usePage()
const here = computed(() => page.props.auth.user?.location?.identifier ?? null)

const amount = (kind: MissionJob['kind'], qty: number) =>
  kind === 'cargo' ? lb(qty) : `${count(qty)} pax`

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const th =
  'px-4 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-4 py-2.5'
const link =
  'text-xs font-semibold text-primary-text underline-offset-4 hover:underline'
</script>

<template>
  <Head title="Community jobs" />

  <!-- No live mission -->
  <div v-if="!mission" class="space-y-3">
    <h1 class="text-[22px] font-bold">Community jobs</h1>
    <section
      class="relative overflow-hidden rounded-2xl border bg-card shadow-card"
      aria-labelledby="no-mission"
    >
      <div
        class="pointer-events-none absolute inset-y-0 right-0 w-2/3 opacity-60"
      >
        <SectionalChart />
        <div
          class="absolute inset-0 bg-linear-to-r from-card to-transparent"
          aria-hidden="true"
        />
      </div>
      <div class="relative max-w-xl space-y-4 p-6">
        <div>
          <h2 id="no-mission" class="text-lg font-bold">
            No community mission running right now
          </h2>
          <p class="mt-1 text-sm text-foreground-2">
            Missions are jobs the whole community flies together, like supplying
            a new hub. Check back soon.
          </p>
        </div>

        <div v-if="lastMission" class="rounded-xl border bg-surface-2 p-3">
          <p
            class="text-[11px] font-semibold tracking-wider text-good uppercase"
          >
            Last mission · completed
            {{ shortDate(lastMission.completedAt) }}
          </p>
          <p class="mt-1 font-semibold">{{ lastMission.name }}</p>
          <p class="mt-0.5 text-xs text-foreground-2">
            <template v-if="lastMission.hub"
              >Opened the <AirportLink :airport="lastMission.hub" /> hub ·
            </template>
            <span class="font-mono">{{ count(lastMission.jobs) }}</span>
            jobs ·
            <span class="font-mono">{{ count(lastMission.pilots) }}</span>
            {{ lastMission.pilots === 1 ? 'pilot' : 'pilots' }}
          </p>
        </div>

        <Button variant="outline" as-child>
          <Link :href="airport(here ?? undefined)">Find contracts</Link>
        </Button>
      </div>
    </section>
  </div>

  <!-- Live mission -->
  <div v-else class="space-y-3">
    <header>
      <p :class="eyebrow">
        <template v-if="mission.hub"
          >Hub mission · <AirportLink :airport="mission.hub"
        /></template>
        <template v-else>Community mission</template>
      </p>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <h1 class="text-[22px] font-bold">{{ mission.name }}</h1>
        <Badge class="border-transparent bg-info-soft text-info">Live</Badge>
        <p class="font-mono text-sm text-foreground-2">
          {{ count(jobs.length) }} jobs · {{ nm(distance) }} ·
          {{ count(contributors.length) }}
          {{ contributors.length === 1 ? 'pilot' : 'pilots' }}
        </p>
      </div>
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
      <div class="min-w-0 space-y-4">
        <!-- Map -->
        <section
          aria-labelledby="mission-map"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 id="mission-map" :class="eyebrow">Jobs on the map</h2>
            <ul class="flex gap-4 text-xs text-foreground-2" aria-label="Key">
              <li class="flex items-center gap-1.5">
                <span class="h-0.5 w-5 rounded bg-good" />Done
              </li>
              <li class="flex items-center gap-1.5">
                <span class="w-5 border-t-2 border-dashed border-chart-ink" />
                Open
              </li>
              <li v-if="mission.hub" class="flex items-center gap-1.5">
                <span
                  class="size-2.5 rounded-full bg-primary ring-2 ring-card"
                />New hub
              </li>
            </ul>
          </div>
          <div class="h-80 overflow-hidden rounded-xl md:h-[26rem]">
            <MissionRouteMap :jobs="jobs" :hub="mission.hub" />
          </div>
        </section>

        <!-- About -->
        <section
          aria-labelledby="about"
          class="rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="about" :class="eyebrow">About</h2>
          <!-- eslint-disable vue/no-v-html -- sanitised with DOMPurify -->
          <div
            v-if="description"
            class="mt-2 max-h-60 overflow-y-auto text-sm [&_a]:text-primary-text [&_a]:underline [&_p]:mb-2"
            v-html="description"
          />
          <!-- eslint-enable vue/no-v-html -->
          <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-foreground-2">
            <li>
              <template v-if="mission.allowPrivate">
                Fly it in a fleet, owned or rented aircraft.
              </template>
              <template v-else>
                <strong>Fleet aircraft only.</strong> Owned and rented aircraft
                don't count for this mission.
              </template>
            </li>
            <li>
              Each job is a shared contract at its departure airport. Pick it up
              on Dispatch; carry as much as fits and leave the rest for others.
            </li>
            <li>
              When staff complete the mission, every pilot who delivered gets a
              bonus on top of the contract pay.
            </li>
          </ul>
        </section>

        <Tabs v-model="tab">
          <TabsList aria-label="Mission details">
            <TabsTrigger value="jobs"
              >Jobs
              <span class="font-mono text-xs">{{
                jobs.length
              }}</span></TabsTrigger
            >
            <TabsTrigger v-if="mission.hub" value="ferries"
              >Ferry flights
              <span class="font-mono text-xs">{{
                ferries.length
              }}</span></TabsTrigger
            >
            <TabsTrigger value="pilots"
              >Contributors
              <span class="font-mono text-xs">{{
                contributors.length
              }}</span></TabsTrigger
            >
          </TabsList>

          <!-- Jobs -->
          <TabsContent value="jobs">
            <div
              v-if="jobs.length"
              class="overflow-x-auto rounded-2xl border bg-card shadow-card"
            >
              <table class="w-full text-sm">
                <thead class="border-b">
                  <tr>
                    <th :class="th">Route</th>
                    <th :class="th">Load</th>
                    <th :class="[th, 'hidden sm:table-cell']">Delivered</th>
                    <th :class="[th, 'hidden text-right md:table-cell']">
                      Distance
                    </th>
                    <th :class="[th, 'w-0']">
                      <span class="sr-only">Status</span>
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr v-for="j in jobs" :key="j.id">
                    <td :class="td">
                      <span class="font-mono font-semibold whitespace-nowrap"
                        ><AirportLink
                          v-if="j.from"
                          :airport="j.from"
                        /><template v-else>?</template>
                        →
                        <AirportLink v-if="j.to" :airport="j.to" /><template
                          v-else
                          >?</template
                        ></span
                      >
                      <span
                        class="block truncate text-xs text-muted-foreground"
                        >{{ j.to?.name }}</span
                      >
                    </td>
                    <td :class="td">
                      {{ j.cargo }}
                      <span
                        class="block font-mono text-xs text-muted-foreground"
                        >{{ amount(j.kind, j.qty) }}</span
                      >
                    </td>
                    <td :class="[td, 'hidden sm:table-cell']">
                      <span class="flex items-center gap-3">
                        <LegsBar
                          class="w-28"
                          :done="j.completed ? j.qty : deliveredQty(j)"
                          :legs="j.qty"
                          :label="`Delivered from ${j.from?.icao} to ${j.to?.icao}`"
                        />
                        <span class="font-mono text-xs whitespace-nowrap">{{
                          amount(j.kind, j.completed ? j.qty : deliveredQty(j))
                        }}</span>
                      </span>
                    </td>
                    <td
                      :class="[td, 'hidden text-right font-mono md:table-cell']"
                    >
                      {{ nm(j.distance) }}
                    </td>
                    <td :class="[td, 'text-right whitespace-nowrap']">
                      <Badge
                        v-if="j.completed"
                        class="border-transparent bg-good-soft text-good"
                        >Done</Badge
                      >
                      <Link
                        v-else-if="j.from"
                        :href="airport(j.from.icao)"
                        :class="link"
                        >Find at {{ j.from.icao }}</Link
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
              No jobs on this mission yet.
            </p>
          </TabsContent>

          <!-- Ferry flights -->
          <TabsContent v-if="mission.hub" value="ferries">
            <p class="mb-2 text-sm text-foreground-2">
              Company aircraft moving to the new hub. Staff assign each one to a
              pilot.
            </p>
            <div
              v-if="ferries.length"
              class="overflow-x-auto rounded-2xl border bg-card shadow-card"
            >
              <table class="w-full text-sm">
                <thead class="border-b">
                  <tr>
                    <th :class="th">Aircraft</th>
                    <th :class="th">Now at</th>
                    <th :class="[th, 'hidden text-right sm:table-cell']">
                      To hub
                    </th>
                    <th :class="th">Pilot</th>
                    <th :class="[th, 'w-0']">
                      <span class="sr-only">Actions</span>
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr
                    v-for="f in ferries"
                    :key="f.id"
                    :class="f.isMe && 'bg-primary-soft'"
                    :aria-current="f.isMe ? 'true' : undefined"
                  >
                    <td :class="td">
                      <span class="font-mono font-semibold">{{
                        f.registration
                      }}</span>
                      <span class="block truncate text-xs text-muted-foreground"
                        >{{ f.type }} · {{ f.name }}</span
                      >
                    </td>
                    <td :class="td">
                      <template v-if="f.location">
                        <AirportLink :airport="f.location" />
                        <span
                          class="block truncate text-xs text-muted-foreground"
                          >{{ f.location.name }}</span
                        >
                      </template>
                      <span v-else class="text-muted-foreground">—</span>
                    </td>
                    <td
                      :class="[td, 'hidden text-right font-mono sm:table-cell']"
                    >
                      {{ nm(f.distance) }}
                    </td>
                    <td :class="td">
                      <template v-if="f.pilot">
                        <span class="font-mono">{{ f.pilot.pilotId }}</span>
                        <span
                          class="block truncate text-xs text-muted-foreground"
                          >{{ f.isMe ? 'You' : f.pilot.name }}</span
                        >
                      </template>
                      <Badge
                        v-else
                        class="border-transparent bg-sunken text-foreground-2"
                        >Unassigned</Badge
                      >
                    </td>
                    <td :class="[td, 'text-right whitespace-nowrap']">
                      <template v-if="f.isMe">
                        <Button
                          v-if="f.location?.icao === here"
                          size="sm"
                          as-child
                        >
                          <Link
                            :href="
                              dispatch({ query: { aircraft: f.registration } })
                            "
                            >Dispatch</Link
                          >
                        </Button>
                        <Link v-else :href="jumpseat()" :class="link"
                          >Jumpseat to {{ f.location?.icao }}</Link
                        >
                      </template>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p
              v-else
              class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
            >
              Every aircraft is at the hub. No ferries left to fly.
            </p>
          </TabsContent>

          <!-- Contributors -->
          <TabsContent value="pilots">
            <div
              v-if="contributors.length"
              class="overflow-x-auto rounded-2xl border bg-card shadow-card"
            >
              <table class="w-full text-sm">
                <thead class="border-b">
                  <tr>
                    <th :class="[th, 'w-12']">#</th>
                    <th :class="th">Pilot</th>
                    <th :class="[th, 'text-right']">Delivered</th>
                    <th :class="[th, 'hidden text-right sm:table-cell']">
                      Flights
                    </th>
                    <th :class="[th, 'hidden md:table-cell']">Last delivery</th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr
                    v-for="c in contributors"
                    :key="c.pilotId"
                    :class="c.isMe && 'bg-primary-soft'"
                    :aria-current="c.isMe ? 'true' : undefined"
                  >
                    <td :class="[td, 'font-mono text-muted-foreground']">
                      {{ c.rank }}
                    </td>
                    <td :class="td">
                      <span class="flex items-center gap-2.5">
                        <span
                          class="grid size-7 shrink-0 place-items-center rounded-full bg-sunken text-[10px] font-bold text-foreground-2"
                          aria-hidden="true"
                          >{{ initials(c.name || c.pilotId) }}</span
                        >
                        <span class="min-w-0">
                          <span class="block font-mono font-semibold">{{
                            c.pilotId
                          }}</span>
                          <span
                            class="block truncate text-xs text-muted-foreground"
                            >{{ c.isMe ? 'You' : c.name }}</span
                          >
                        </span>
                      </span>
                    </td>
                    <td :class="[td, 'text-right font-mono whitespace-nowrap']">
                      <span v-if="c.cargo" class="block">{{
                        lb(c.cargo)
                      }}</span>
                      <span v-if="c.pax" class="block"
                        >{{ count(c.pax) }} pax</span
                      >
                    </td>
                    <td
                      :class="[td, 'hidden text-right font-mono sm:table-cell']"
                    >
                      {{ count(c.flights) }}
                    </td>
                    <td :class="[td, 'hidden font-mono text-xs md:table-cell']">
                      {{ shortDate(c.lastDelivery) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p
              v-else
              class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
            >
              No deliveries yet. Be the first.
            </p>
          </TabsContent>
        </Tabs>
      </div>

      <!-- Right column -->
      <aside class="space-y-4 lg:sticky lg:top-16">
        <MissionProgressCard :jobs="jobs" :hub="mission.hub" />
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import { conditionTone, toneBar } from '@/components/aircraft/aircraft'
import HqHeader from '@/components/hq/HqHeader.vue'
import {
  type CompanyAircraft,
  type FleetFilter,
  type HqCounts,
  filterCounts,
  matchesFilter,
  statuses,
  toneBadge,
} from '@/components/hq/hq'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { hours, lb } from '@/lib/format'
import { aircraft as aircraftPage, dispatch } from '@/routes'

/**
 * Every company aircraft: where it is, what it's doing, its airframe hours,
 * next 100-hour check and condition. Filter by status and hub (`?hub=AYPY`
 * picks a hub, from the Hubs tab). Fly shows on aircraft the pilot can take
 * from where they are.
 */
const props = defineProps<{ counts: HqCounts; aircraft: CompanyAircraft[] }>()

const hubs = computed(() =>
  [
    ...new Set(props.aircraft.map((a) => a.hub).filter((h) => h !== null)),
  ].sort()
)

const asked = new URLSearchParams(usePage().url.split('?')[1] ?? '').get('hub')
const hub = ref<string | null>(
  asked && hubs.value.includes(asked) ? asked : null
)
const status = ref<FleetFilter>('all')

const inHub = computed(() =>
  props.aircraft.filter((a) => hub.value === null || a.hub === hub.value)
)
const tally = computed(() => filterCounts(inHub.value))
const shown = computed(() =>
  inHub.value.filter((a) => matchesFilter(a, status.value))
)

const options = computed(() => [
  { value: 'all' as const, label: 'All', count: tally.value.all },
  {
    value: 'available' as const,
    label: 'Available',
    count: tally.value.available,
  },
  { value: 'inUse' as const, label: 'In use', count: tally.value.inUse },
  {
    value: 'maintenance' as const,
    label: 'Maintenance',
    count: tally.value.maintenance,
  },
])

/** Under 10 hours to the check reads as warn; due as danger. */
const checkClass = (mins: number | null) =>
  mins === null ? '' : mins <= 0 ? 'text-danger' : mins < 600 ? 'text-warn' : ''

const chip = (on: boolean) => [
  'rounded-full',
  on &&
    'border-primary bg-primary-soft text-primary-text hover:bg-primary-soft',
]
const th =
  'px-4 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head title="Fleet · Bush Divers HQ" />

  <div class="space-y-5">
    <HqHeader :counts="counts" current="fleet" />

    <div class="flex flex-wrap items-center gap-3">
      <SegmentedControl v-model="status" label="Status" :options="options" />
      <div role="group" aria-label="Hub" class="flex flex-wrap gap-2">
        <Button
          variant="outline"
          size="sm"
          :aria-pressed="hub === null"
          :class="chip(hub === null)"
          @click="hub = null"
        >
          All hubs
        </Button>
        <Button
          v-for="h in hubs"
          :key="h"
          variant="outline"
          size="sm"
          :aria-pressed="hub === h"
          :class="[chip(hub === h), 'font-mono']"
          @click="hub = hub === h ? null : h"
        >
          {{ h }}
        </Button>
      </div>
      <p class="ml-auto text-sm text-muted-foreground" role="status">
        <span class="font-semibold text-foreground">{{ shown.length }}</span>
        aircraft shown
      </p>
    </div>

    <div
      v-if="shown.length === 0"
      class="rounded-2xl border bg-card p-8 text-center shadow-card"
    >
      <p class="font-semibold">No aircraft match</p>
      <p class="mt-1 text-sm text-muted-foreground">
        Try another status or hub.
      </p>
    </div>

    <div v-else class="overflow-hidden rounded-2xl border bg-card shadow-card">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Aircraft</th>
            <th :class="[th, 'hidden md:table-cell']">Hub</th>
            <th :class="th">Where now</th>
            <th :class="th">Status</th>
            <th :class="[th, 'hidden text-right xl:table-cell']">Airframe</th>
            <th :class="[th, 'hidden text-right lg:table-cell']">Next check</th>
            <th :class="[th, 'hidden lg:table-cell']">Condition</th>
            <th :class="th"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-for="a in shown" :key="a.id">
            <td class="px-4 py-3">
              <Link
                :href="aircraftPage(a.id)"
                prefetch="hover"
                class="font-mono font-semibold underline-offset-2 hover:underline focus-visible:rounded-sm focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
              >
                {{ a.registration }}
              </Link>
              <p class="text-xs text-muted-foreground">
                {{ a.name }} · {{ a.seats }} seats · {{ lb(a.payload) }}
              </p>
            </td>
            <td class="hidden px-4 py-3 font-mono md:table-cell">
              {{ a.hub ?? '—' }}
            </td>
            <td class="px-4 py-3 whitespace-nowrap">
              <template v-if="a.flight">
                <span class="font-mono font-semibold"
                  >{{ a.flight.from ?? '—' }} → {{ a.flight.to ?? '—' }}</span
                >
                <span class="ml-1 text-muted-foreground">
                  {{ a.status === 'flying' ? 'en route' : 'filed' }}</span
                >
              </template>
              <template v-else>
                <span class="font-mono font-semibold">{{
                  a.location ?? '—'
                }}</span>
                <span class="ml-1 text-muted-foreground">
                  {{ a.atHub ? 'at hub' : 'away from hub' }}</span
                >
              </template>
            </td>
            <td class="px-4 py-3">
              <Badge
                :class="[
                  'border-transparent',
                  toneBadge[statuses[a.status].tone],
                ]"
              >
                {{ statuses[a.status].label }}
              </Badge>
              <p
                v-if="a.maintenanceReason"
                class="mt-0.5 text-xs text-muted-foreground"
              >
                {{ a.maintenanceReason }}
              </p>
              <p
                v-else-if="a.flight"
                class="mt-0.5 truncate text-xs text-muted-foreground"
              >
                <span class="font-mono">{{ a.flight.pilotId }}</span>
                {{ a.flight.pilot }}
              </p>
            </td>
            <td
              class="hidden px-4 py-3 text-right font-mono whitespace-nowrap xl:table-cell"
            >
              {{ hours(a.airframeMins) }}
            </td>
            <td
              :class="[
                'hidden px-4 py-3 text-right font-mono whitespace-nowrap lg:table-cell',
                checkClass(a.nextCheckMins),
              ]"
            >
              <template v-if="a.nextCheckMins === null">—</template>
              <template v-else-if="a.nextCheckMins <= 0">Due</template>
              <template v-else>{{ hours(a.nextCheckMins) }}</template>
            </td>
            <td class="hidden px-4 py-3 lg:table-cell">
              <div class="flex items-center gap-2">
                <div
                  class="h-1.5 w-16 overflow-hidden rounded-full bg-sunken"
                  aria-hidden="true"
                >
                  <div
                    :class="[
                      'h-full rounded-full',
                      toneBar[conditionTone(a.condition)],
                    ]"
                    :style="{ width: `${Math.round(a.condition)}%` }"
                  />
                </div>
                <span class="font-mono text-xs"
                  >{{ Math.round(a.condition) }}%</span
                >
              </div>
            </td>
            <td class="px-4 py-3 text-right">
              <Button v-if="a.canFly" as-child variant="outline" size="sm">
                <Link :href="dispatch({ query: { aircraft: a.registration } })">
                  Fly<span class="sr-only"> {{ a.registration }}</span>
                </Link>
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

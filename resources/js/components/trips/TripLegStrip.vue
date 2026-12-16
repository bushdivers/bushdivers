<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { X } from '@lucide/vue'
import { computed } from 'vue'

import { loadOf } from '@/components/dispatch/dispatch'
import LoadBar from '@/components/LoadBar.vue'
import { lb, nm } from '@/lib/format'
import { destroy as removeStop } from '@/routes/trips/stops'

import type { LegPlan, Trip, TripContract } from './trip'
import { planningVariant } from './trip'

/**
 * The trip as a row of stops and legs. Each leg shows the weight on board
 * against the payload (cargo riding through lighter than cargo loaded at
 * its start) and what's still free. Picking a leg sets `selected`.
 */
const props = defineProps<{ trip: Trip; plans: LegPlan[] }>()
const selected = defineModel<number | null>('selected', { required: true })

const variant = computed(() => planningVariant(props.trip))
const byId = computed(() => new Map(props.trip.contracts.map((c) => [c.id, c])))
const weight = (ids: number[]) =>
  loadOf(
    ids.map((id) => byId.value.get(id)).filter((c): c is TripContract => !!c)
  ).weight

function parts(p: LegPlan) {
  const boarding = weight(p.leg.board)
  return [
    {
      label: 'Riding through',
      value: p.load.weight - boarding,
      class: 'bg-primary/45',
    },
    { label: 'Loaded here', value: boarding, class: 'bg-primary' },
  ]
}

function freeText(p: LegPlan) {
  if (p.flown) return { text: 'Flown', class: 'text-muted-foreground' }
  if (p.problems.length) return { text: p.problems[0], class: 'text-danger' }
  if (p.load.weight === 0 && p.load.pax === 0)
    return { text: 'Empty', class: 'text-warn' }
  if (!variant.value) return { text: '', class: '' }
  return { text: `${lb(p.freeWeight)} free`, class: 'text-good' }
}

// The start and stops already reached can't be removed.
const removable = (index: number) => index > props.trip.reached

function remove(stopId: number) {
  router.delete(removeStop.url({ trip: props.trip.id, stop: stopId }), {
    preserveScroll: true,
  })
}
</script>

<template>
  <div class="-mx-1 overflow-x-auto px-1 pb-1">
    <ol class="flex min-w-max items-center gap-2" aria-label="Legs">
      <template v-for="(stop, i) in trip.stops" :key="stop.id">
        <li class="flex items-center gap-1 px-1">
          <span class="font-mono text-sm font-semibold">{{
            stop.airport.identifier
          }}</span>
          <button
            v-if="removable(i)"
            type="button"
            class="rounded p-0.5 text-muted-foreground outline-none hover:bg-sunken hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50"
            :aria-label="`Remove stop ${stop.airport.identifier}`"
            @click="remove(stop.id)"
          >
            <X class="size-3.5" aria-hidden="true" />
          </button>
        </li>
        <li v-if="plans[i]">
          <button
            type="button"
            :aria-pressed="selected === i"
            :class="[
              'w-52 rounded-2xl border bg-card p-3 text-left shadow-card transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
              selected === i
                ? 'border-primary ring-1 ring-primary'
                : 'hover:border-border-strong',
              plans[i].flown ? 'opacity-60' : '',
            ]"
            @click="selected = i"
          >
            <span class="flex items-baseline justify-between text-sm">
              <span class="font-semibold">Leg {{ i + 1 }}</span>
              <span class="font-mono text-xs text-muted-foreground">{{
                nm(plans[i].leg.distance)
              }}</span>
            </span>
            <span class="mt-2 block">
              <LoadBar
                :parts="parts(plans[i])"
                :max="variant?.cargo_capacity ?? plans[i].load.weight"
                :label="`Leg ${i + 1} load`"
              />
            </span>
            <span
              class="mt-2 flex items-baseline justify-between gap-2 text-xs"
            >
              <span class="font-mono">{{ lb(plans[i].load.weight) }}</span>
              <span
                :class="['truncate font-medium', freeText(plans[i]).class]"
                >{{ freeText(plans[i]).text }}</span
              >
            </span>
          </button>
        </li>
      </template>
    </ol>
  </div>
</template>

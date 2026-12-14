<script setup lang="ts">
import { ChevronLeft, LocateFixed, Plane } from '@lucide/vue'
import { computed } from 'vue'

import { Badge } from '@/components/ui/badge'
import { count, deg, elapsed, fpm, ft, kt, lb, nm, zulu } from '@/lib/format'

import {
  type LiveFlight,
  groupToken,
  isAirborne,
  phaseSteps,
  phases,
} from './liveFlight'

const props = defineProps<{
  flight: LiveFlight
  following: boolean
  now: Date
}>()
defineEmits<{ back: []; toggleFollow: [] }>()

const initials = computed(() =>
  props.flight.pilot
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('')
)

const colour = computed(
  () => `var(${groupToken[phases[props.flight.phase].group]})`
)

// Index of the current step; -1 before boarding (dispatched).
const stepIndex = computed(() => phaseSteps.indexOf(props.flight.phase))

const stats = computed(() => {
  const f = props.flight
  const flying = isAirborne(f.phase)
  return [
    { label: 'Altitude', value: ft(f.altitudeFt) },
    { label: 'GS', value: kt(f.groundSpeedKts) },
    { label: 'V/S', value: flying ? fpm(f.verticalSpeedFpm) : '—' },
    { label: 'HDG', value: deg(f.position.heading) },
  ]
})

const carrying = computed(() => {
  const { weightLb, pax, items } = props.flight.cargo
  const parts = []
  if (weightLb > 0) parts.push(lb(weightLb))
  if (pax > 0) parts.push(`${count(pax)} pax`)
  const names = [...new Set(items.map((item) => item.name))].join(', ')
  return { total: parts.join(' · '), names }
})
</script>

<template>
  <section :aria-label="`Flight ${flight.callsign}`">
    <header
      class="flex items-center justify-between gap-3 border-b px-3 py-2.5"
    >
      <button
        type="button"
        class="flex items-center gap-1 rounded-md px-1.5 py-1 text-sm font-semibold text-primary-text outline-none hover:bg-sunken focus-visible:ring-3 focus-visible:ring-ring/50"
        @click="$emit('back')"
      >
        <ChevronLeft class="size-4" aria-hidden="true" />
        All flights
      </button>
      <button
        type="button"
        :aria-pressed="following"
        :class="[
          'flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-sm font-semibold outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
          following
            ? 'border-primary bg-primary-soft text-primary-text'
            : 'bg-surface text-foreground-2 hover:bg-sunken',
        ]"
        @click="$emit('toggleFollow')"
      >
        <LocateFixed class="size-4" aria-hidden="true" />
        Follow
      </button>
    </header>

    <div class="space-y-4 p-4">
      <!-- Pilot -->
      <div class="flex items-center gap-3">
        <span
          class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-soft text-xs font-bold text-primary-text"
          aria-hidden="true"
        >
          {{ initials }}
        </span>
        <div class="min-w-0">
          <p class="font-mono text-sm font-semibold">{{ flight.callsign }}</p>
          <p class="truncate text-sm text-muted-foreground">
            {{ flight.pilot }}
          </p>
        </div>
        <span class="ml-auto flex shrink-0 gap-1">
          <Badge
            v-if="flight.isTour"
            class="border-transparent bg-sunken text-foreground-2"
          >
            Tour
          </Badge>
          <Badge :class="['border-transparent', phases[flight.phase].badge]">
            {{ phases[flight.phase].label }}
          </Badge>
        </span>
      </div>

      <!-- Route -->
      <div>
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="font-mono text-[28px] leading-none font-semibold">
              {{ flight.departure.icao }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
              {{ flight.departure.name }}
            </p>
          </div>
          <Plane
            class="mt-1.5 size-5 shrink-0 rotate-45"
            :style="{ color: colour }"
            aria-hidden="true"
          />
          <div class="text-right">
            <p class="font-mono text-[28px] leading-none font-semibold">
              {{ flight.arrival.icao }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
              {{ flight.arrival.name }}
            </p>
          </div>
        </div>

        <div
          class="mt-3 h-1 overflow-hidden rounded-full bg-sunken"
          role="progressbar"
          :aria-valuenow="Math.round(flight.progress * 100)"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-label="Route progress"
        >
          <div
            class="h-full rounded-full"
            :style="{
              width: `${Math.round(flight.progress * 100)}%`,
              backgroundColor: colour,
            }"
          />
        </div>
        <p
          class="mt-1.5 flex justify-between gap-2 font-mono text-xs text-muted-foreground"
        >
          <span>{{ nm(flight.flownNm) }} flown</span>
          <span>
            {{ nm(flight.toGoNm) }} to go<template v-if="flight.etaAt">
              · ETA {{ zulu(flight.etaAt) }}</template
            >
          </span>
        </p>
      </div>

      <!-- Phase steps -->
      <ol class="grid grid-cols-5 gap-1" aria-label="Flight phase">
        <li
          v-for="(step, index) in phaseSteps"
          :key="step"
          :aria-current="index === stepIndex ? 'step' : undefined"
        >
          <span
            :class="[
              'block h-1 rounded-full',
              index < stepIndex
                ? 'bg-muted-foreground'
                : index === stepIndex
                  ? ''
                  : 'bg-sunken',
            ]"
            :style="
              index === stepIndex ? { backgroundColor: colour } : undefined
            "
          />
          <span
            :class="[
              'mt-1 block text-[11px]',
              index === stepIndex
                ? 'font-semibold text-foreground'
                : 'text-muted-foreground',
            ]"
          >
            {{ phases[step].label }}
          </span>
        </li>
      </ol>

      <!-- Instruments -->
      <dl class="grid grid-cols-4 gap-2">
        <div
          v-for="stat in stats"
          :key="stat.label"
          class="rounded-lg border bg-surface-2 px-2.5 py-2"
        >
          <dt class="text-[11px] text-muted-foreground">{{ stat.label }}</dt>
          <dd class="mt-0.5 font-mono text-sm font-semibold">
            {{ stat.value }}
          </dd>
        </div>
      </dl>

      <!-- Aircraft, times, cargo -->
      <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-t pt-3 text-sm">
        <div>
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Aircraft
          </dt>
          <dd class="mt-0.5 font-semibold">
            {{ flight.aircraft?.type ?? '—' }}
          </dd>
          <dd class="font-mono text-xs text-muted-foreground">
            {{ flight.aircraft?.registration }}
          </dd>
        </div>
        <div>
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Departed
          </dt>
          <template v-if="flight.departedAt">
            <dd class="mt-0.5 font-mono font-semibold">
              {{ zulu(flight.departedAt) }}
            </dd>
            <dd class="text-xs text-muted-foreground">
              {{ elapsed(flight.departedAt, now) }}
            </dd>
          </template>
          <dd v-else class="mt-0.5 text-muted-foreground">Not yet</dd>
        </div>
        <div v-if="flight.cargo.items.length" class="col-span-2">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Carrying
          </dt>
          <dd class="mt-0.5 font-semibold">
            {{ carrying.total }}
            <span class="font-normal text-foreground-2">
              · {{ carrying.names }}
            </span>
          </dd>
          <dd
            v-for="item in flight.cargo.items"
            :key="item.id"
            class="font-mono text-xs text-muted-foreground"
          >
            #{{ item.id }} · {{ item.from }} → {{ item.to }}
          </dd>
        </div>
        <div v-else class="col-span-2">
          <dt
            class="text-[11px] tracking-wider text-muted-foreground uppercase"
          >
            Carrying
          </dt>
          <dd class="mt-0.5 text-muted-foreground">Nothing (empty leg)</dd>
        </div>
      </dl>
    </div>
  </section>
</template>

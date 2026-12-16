<script setup lang="ts">
import { computed } from 'vue'

import { count, lb } from '@/lib/format'

import { type Mission, type MissionJob, missionProgress } from './community'

/**
 * The whole mission's progress: a ring with the share of jobs done, then
 * cargo and passengers delivered. A hub mission adds the hub below.
 */
const props = defineProps<{
  jobs: MissionJob[]
  hub: Mission['hub']
}>()

const p = computed(() => missionProgress(props.jobs))
const complete = computed(
  () => p.value.total > 0 && p.value.done === p.value.total
)

// Ring geometry: r = 26 in a 64 box.
const circumference = 2 * Math.PI * 26
</script>

<template>
  <section
    aria-labelledby="mission-progress"
    class="rounded-2xl border bg-card p-4 shadow-card"
  >
    <h2
      id="mission-progress"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      Mission progress
    </h2>

    <div class="mt-3 flex items-center gap-4">
      <svg viewBox="0 0 64 64" class="size-16 shrink-0" aria-hidden="true">
        <circle
          cx="32"
          cy="32"
          r="26"
          fill="none"
          stroke-width="6"
          class="text-sunken"
          stroke="currentColor"
        />
        <circle
          cx="32"
          cy="32"
          r="26"
          fill="none"
          stroke-width="6"
          stroke-linecap="round"
          :class="complete ? 'text-good' : 'text-primary'"
          stroke="currentColor"
          :stroke-dasharray="`${(p.pct / 100) * circumference} ${circumference}`"
          transform="rotate(-90 32 32)"
        />
        <text
          x="32"
          y="36"
          text-anchor="middle"
          class="fill-current font-mono text-[12px] font-bold text-foreground"
        >
          {{ p.pct }}%
        </text>
      </svg>
      <div class="min-w-0">
        <p class="font-mono text-xl font-bold">
          {{ p.done }} / {{ p.total }} jobs
        </p>
        <p class="text-xs text-foreground-2">
          {{
            complete ? 'All delivered: waiting for staff to close it' : 'done'
          }}
        </p>
      </div>
    </div>

    <dl class="mt-3 divide-y text-sm">
      <div v-if="p.cargo.total" class="flex justify-between gap-3 py-2">
        <dt class="text-foreground-2">Cargo delivered</dt>
        <dd class="font-mono">
          {{ lb(p.cargo.delivered) }}
          <span class="text-muted-foreground">/ {{ lb(p.cargo.total) }}</span>
        </dd>
      </div>
      <div v-if="p.pax.total" class="flex justify-between gap-3 py-2">
        <dt class="text-foreground-2">Passengers delivered</dt>
        <dd class="font-mono">
          {{ count(p.pax.delivered) }}
          <span class="text-muted-foreground">/ {{ count(p.pax.total) }}</span>
        </dd>
      </div>
    </dl>

    <div v-if="hub" class="mt-3 rounded-xl border bg-surface-2 p-3">
      <p
        class="text-[11px] font-semibold tracking-wider text-primary-text uppercase"
      >
        New hub
      </p>
      <p class="mt-1 flex items-center gap-2">
        <span class="font-mono text-2xl font-bold">{{ hub.icao }}</span>
        <img
          v-if="hub.flag"
          :src="hub.flag"
          :alt="hub.country ?? ''"
          class="h-4 rounded-sm"
        />
      </p>
      <p class="text-xs text-foreground-2">
        {{ hub.name
        }}<template v-if="hub.country"> · {{ hub.country }}</template>
      </p>
      <p class="mt-2 text-xs text-foreground-2">
        The hub opens, with avgas and jet fuel, when the mission completes.
      </p>
    </div>
  </section>
</template>

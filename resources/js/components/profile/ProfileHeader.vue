<script setup lang="ts">
import { computed } from 'vue'

import SectionalChart from '@/components/SectionalChart.vue'
import { count, hhmm, monthYear, nm } from '@/lib/format'

import { type PilotStats, initials } from './profile'

/**
 * The top of a pilot's profile: initials disc, name and pilot ID, rank, a
 * line of where they are and how long they've flown with us, their bio and
 * career stats. The edit page uses it as a live preview, without stats.
 */
const props = defineProps<{
  name: string
  pilotId: string
  rank: { name: string; image?: string } | null
  country?: string | null
  location?: string | null
  memberSince?: string | null
  bio?: string | null
  stats?: PilotStats
}>()

const meta = computed(() =>
  [
    props.country,
    props.location ? { label: 'now at', icao: props.location } : null,
    props.memberSince ? `member since ${monthYear(props.memberSince)}` : null,
  ].filter(Boolean)
)

const tiles = computed(() => {
  const s = props.stats
  if (!s) return []
  return [
    { label: 'Flights', value: count(s.flights) },
    { label: 'Flight hours', value: hhmm(s.minutes) },
    { label: 'Points', value: count(s.points) },
    { label: 'Distance', value: nm(s.distance) },
    {
      label: 'Avg landing',
      value: s.averageLanding === null ? '—' : `${count(s.averageLanding)} fpm`,
    },
  ]
})
</script>

<template>
  <section
    class="relative overflow-hidden rounded-2xl border bg-card shadow-card"
    aria-labelledby="pilot-name"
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

    <div class="relative space-y-5 p-6">
      <div class="flex flex-wrap items-start gap-5">
        <span
          class="grid size-24 shrink-0 place-items-center rounded-full bg-primary-soft text-3xl font-bold text-primary-text ring-2 ring-primary ring-offset-4 ring-offset-card"
          aria-hidden="true"
        >
          {{ initials(name) }}
        </span>

        <div class="min-w-0 flex-1 space-y-1.5">
          <div class="flex flex-wrap items-center gap-2">
            <h1 id="pilot-name" class="text-[28px] leading-tight font-bold">
              {{ name || 'Your name' }}
            </h1>
            <span
              class="rounded-md bg-sunken px-1.5 py-0.5 font-mono text-xs font-semibold text-foreground-2"
              >{{ pilotId }}</span
            >
          </div>
          <p
            v-if="rank"
            class="flex items-center gap-2 text-sm font-semibold text-primary-text"
          >
            <img
              v-if="rank.image"
              :src="rank.image"
              alt=""
              class="h-5 w-auto"
            />
            {{ rank.name }}
          </p>
          <p v-if="meta.length" class="text-sm text-muted-foreground">
            <template v-for="(m, i) in meta" :key="i">
              <span v-if="i > 0" aria-hidden="true"> · </span>
              <template v-if="typeof m === 'string'">{{ m }}</template>
              <template v-else-if="m"
                >{{ m.label }}
                <span class="font-mono font-semibold text-foreground-2">{{
                  m.icao
                }}</span></template
              >
            </template>
          </p>
          <p
            v-if="bio"
            class="max-w-[68ch] pt-1 text-[15px] whitespace-pre-line text-foreground-2"
          >
            {{ bio }}
          </p>
        </div>

        <slot name="action" />
      </div>

      <dl
        v-if="stats"
        class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5"
      >
        <!-- dt first for screen readers; the value shows above the label. -->
        <div
          v-for="t in tiles"
          :key="t.label"
          class="flex flex-col-reverse rounded-xl border bg-surface-2/90 px-4 py-3"
        >
          <dt class="text-xs text-muted-foreground">{{ t.label }}</dt>
          <dd class="font-mono text-xl font-semibold">{{ t.value }}</dd>
        </div>
      </dl>
    </div>
  </section>
</template>

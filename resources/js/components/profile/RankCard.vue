<script setup lang="ts">
import { Check } from '@lucide/vue'
import { computed } from 'vue'

import { count } from '@/lib/format'

import { type RankStep, rankProgress } from './profile'

/**
 * The pilot's rank, how far they are towards the next one (hours and points
 * are both needed) and the whole ladder.
 */
const props = defineProps<{
  ranks: RankStep[]
  rankId: number | null
  minutes: number
  points: number
}>()

const current = computed(() => props.ranks.find((r) => r.id === props.rankId))
const progress = computed(() =>
  rankProgress(props.ranks, props.rankId, props.minutes, props.points)
)
const bars = computed(() => {
  const p = progress.value
  if (!p) return []
  return [
    {
      label: 'Flight hours',
      current: `${count(p.hours.current)}`,
      target: `${count(p.hours.target)} h`,
      share: p.hours.current / Math.max(1, p.hours.target),
      left: p.hours.left ? `${count(p.hours.left)} h to go` : 'Done',
    },
    {
      label: 'Points',
      current: `${count(p.points.current)}`,
      target: `${count(p.points.target)} pts`,
      share: p.points.current / Math.max(1, p.points.target),
      left: p.points.left ? `${count(p.points.left)} pts to go` : 'Done',
    },
  ]
})

function state(rank: RankStep): 'done' | 'current' | 'next' {
  if (rank.id === props.rankId) return 'current'
  return rank.id < (props.rankId ?? 0) ? 'done' : 'next'
}
</script>

<template>
  <section
    class="rounded-2xl border bg-card p-4 shadow-card"
    aria-labelledby="rank-title"
  >
    <h2
      id="rank-title"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      Rank
    </h2>

    <div v-if="current" class="mt-3 flex items-center gap-3">
      <img :src="current.image" alt="" class="h-10 w-auto shrink-0" />
      <div class="min-w-0 flex-1">
        <p class="text-lg leading-tight font-bold">{{ current.name }}</p>
        <p v-if="progress" class="text-xs text-muted-foreground">
          next: <span class="font-semibold">{{ progress.next.name }}</span>
        </p>
        <p v-else class="text-xs font-semibold text-good">Top rank reached</p>
      </div>
      <p
        v-if="progress"
        class="font-mono text-2xl font-semibold text-primary-text"
        :aria-label="`${progress.percent}% of the way to ${progress.next.name}`"
      >
        {{ progress.percent }}%
      </p>
    </div>

    <div v-if="bars.length" class="mt-4 space-y-3">
      <div v-for="b in bars" :key="b.label">
        <div class="flex items-baseline justify-between text-sm">
          <span class="font-semibold">{{ b.label }}</span>
          <span class="font-mono text-xs"
            >{{ b.current }} / {{ b.target }}</span
          >
        </div>
        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-sunken">
          <div
            class="h-full rounded-full bg-primary"
            :style="{ width: `${Math.min(100, b.share * 100)}%` }"
          />
        </div>
        <p class="mt-1 text-xs text-muted-foreground">{{ b.left }}</p>
      </div>
    </div>

    <ol class="mt-4 space-y-1" aria-label="Ranks">
      <li
        v-for="r in ranks"
        :key="r.id"
        :aria-current="state(r) === 'current' ? 'step' : undefined"
        :class="[
          'flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm',
          state(r) === 'current' &&
            'bg-primary-soft font-semibold text-primary-text',
        ]"
      >
        <span
          v-if="state(r) === 'done'"
          class="grid size-5 shrink-0 place-items-center rounded-full bg-good text-card"
        >
          <Check class="size-3.5" stroke-width="3" aria-hidden="true" />
          <span class="sr-only">Reached:</span>
        </span>
        <span
          v-else-if="state(r) === 'current'"
          class="size-5 shrink-0 rounded-full border-[5px] border-primary bg-card"
          aria-hidden="true"
        />
        <span
          v-else
          class="size-5 shrink-0 rounded-full border-2 border-border-strong"
          aria-hidden="true"
        />
        <span class="flex-1">{{ r.name }}</span>
        <span class="font-mono text-xs text-muted-foreground">
          <template v-if="r.hours === 0 && r.points === 0">Start</template>
          <template v-else
            >{{ count(r.hours) }} h · {{ count(r.points) }} pts</template
          >
        </span>
      </li>
    </ol>
  </section>
</template>

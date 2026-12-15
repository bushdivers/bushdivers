<script setup lang="ts">
import { computed, ref } from 'vue'

import SegmentedControl from '@/components/SegmentedControl.vue'
import { count, shortDate } from '@/lib/format'

import { type Award, type AwardFilter, filterAwards } from './profile'

/**
 * The pilot's awards: earned (with the date when we have it), in progress
 * (with a bar) or all of them.
 */
const props = defineProps<{ awards: Award[] }>()

const earnedCount = computed(() => filterAwards(props.awards, 'earned').length)
const filter = ref<AwardFilter>(earnedCount.value ? 'earned' : 'progress')
const options = computed(() =>
  (
    [
      ['earned', 'Earned'],
      ['progress', 'In progress'],
      ['all', 'All'],
    ] as const
  ).map(([value, label]) => ({
    value,
    label,
    count: filterAwards(props.awards, value).length,
  }))
)
const shown = computed(() => filterAwards(props.awards, filter.value))
</script>

<template>
  <section
    class="rounded-2xl border bg-card p-4 shadow-card"
    aria-labelledby="awards-title"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2
        id="awards-title"
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
      >
        Awards and badges
      </h2>
      <SegmentedControl
        v-model="filter"
        label="Show awards"
        :options="options"
      />
    </div>

    <p
      v-if="!shown.length"
      class="mt-4 rounded-xl bg-surface-2 p-6 text-center text-sm text-muted-foreground"
    >
      {{
        filter === 'earned'
          ? 'No awards yet.'
          : 'Nothing in progress right now.'
      }}
    </p>

    <ul
      v-else
      class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4"
    >
      <li
        v-for="a in shown"
        :key="a.id"
        :class="[
          'flex flex-col items-center rounded-xl border bg-surface-2 px-3 py-4 text-center',
          !a.earned && 'border-dashed',
        ]"
      >
        <img
          :src="a.image"
          alt=""
          :class="[
            'size-16 object-contain',
            !a.earned && 'opacity-40 grayscale',
          ]"
        />
        <p class="mt-2 text-sm font-bold">{{ a.name }}</p>
        <p v-if="a.description" class="text-xs text-muted-foreground">
          {{ a.description }}
        </p>
        <p v-if="a.earned" class="mt-auto pt-2 font-mono text-xs text-good">
          {{ a.earnedAt ? `Earned ${shortDate(a.earnedAt)}` : 'Earned' }}
        </p>
        <div v-else-if="a.progress" class="mt-auto w-full pt-2">
          <div
            class="h-1.5 overflow-hidden rounded-full bg-sunken"
            role="progressbar"
            :aria-valuenow="a.progress.current"
            :aria-valuemax="a.progress.target"
            :aria-label="`${a.name} progress`"
          >
            <div
              class="h-full rounded-full bg-primary"
              :style="{
                width: `${(a.progress.current / Math.max(1, a.progress.target)) * 100}%`,
              }"
            />
          </div>
          <p class="mt-1 font-mono text-xs text-muted-foreground">
            {{ count(a.progress.current) }} / {{ count(a.progress.target) }}
          </p>
        </div>
        <p v-else class="mt-auto pt-2 text-xs text-muted-foreground">
          Not earned yet
        </p>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import { Badge } from '@/components/ui/badge'
import { count, nm } from '@/lib/format'
import { detail } from '@/routes/tour'

import LegsBar from './LegsBar.vue'
import TourBanner from './TourBanner.vue'
import { type TourSummary, difficultyClass } from './tours'

/**
 * One tour on the Tours list: coloured header, legs and distance, the
 * description, difficulty and tags, pilot counts and, once joined, the
 * pilot's progress. The whole card opens the tour (prefetched on hover:
 * the tour page only reads).
 */
defineProps<{ tour: TourSummary }>()
</script>

<template>
  <Link
    :href="detail(tour.id)"
    prefetch="hover"
    class="flex h-full flex-col overflow-hidden rounded-2xl border bg-card shadow-card transition-shadow outline-none hover:shadow-card-hover focus-visible:ring-3 focus-visible:ring-ring/50"
  >
    <TourBanner :id="tour.id" :region="tour.region" :title="tour.title" />
    <span class="flex flex-1 flex-col p-4">
      <span class="font-mono text-xs text-foreground-2">
        {{ count(tour.legs) }} {{ tour.legs === 1 ? 'leg' : 'legs' }} ·
        {{ nm(tour.distance) }}
      </span>
      <span class="mt-2 line-clamp-2 text-sm text-foreground-2">{{
        tour.description
      }}</span>
      <span
        v-if="tour.difficulty || tour.tags.length"
        class="mt-3 flex flex-wrap gap-1.5"
      >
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
      </span>
      <span class="mt-auto block pt-4">
        <span
          class="flex items-center justify-between gap-2 border-t pt-3 text-xs text-muted-foreground"
        >
          <span
            ><span class="font-mono text-foreground">{{
              count(tour.pilots)
            }}</span>
            {{ tour.pilots === 1 ? 'pilot' : 'pilots' }}</span
          >
          <span
            ><span class="font-mono text-foreground">{{
              count(tour.completedBy)
            }}</span>
            finished</span
          >
        </span>
        <span v-if="tour.mine" class="mt-3 block">
          <span class="mb-1.5 flex items-baseline justify-between text-xs">
            <span
              :class="[
                'font-semibold',
                tour.mine.completed ? 'text-good' : 'text-primary-text',
              ]"
              >{{ tour.mine.completed ? 'Completed' : 'Your progress' }}</span
            >
            <span class="font-mono font-semibold"
              >{{ tour.mine.done }} / {{ tour.legs }}</span
            >
          </span>
          <LegsBar
            :done="tour.mine.done"
            :legs="tour.legs"
            :label="`Your progress on ${tour.title}`"
          />
        </span>
      </span>
    </span>
  </Link>
</template>

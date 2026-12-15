<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import { Button } from '@/components/ui/button'
import { count, ft, nm, shortDate } from '@/lib/format'
import { dispatch } from '@/routes'
import { join } from '@/routes/tour'

import type { MyTour, TourStop } from './tours'

/**
 * The pilot's place on the tour: a ring with legs flown, their rank, and
 * the next leg with **Dispatch leg N** (the view's one accent button).
 * Before joining it explains the tour and offers **Join tour** instead.
 */
const props = defineProps<{
  tourId: number
  stops: TourStop[]
  mine: MyTour | null
  pilots: number
}>()

const legs = computed(() => props.stops.length - 1)
const pct = computed(() =>
  props.mine && legs.value > 0
    ? Math.round((props.mine.done / legs.value) * 100)
    : 0
)
const flown = computed(() =>
  props.stops
    .slice(1, (props.mine?.done ?? 0) + 1)
    .reduce((sum, s) => sum + (s.distance ?? 0), 0)
)
const next = computed(() => {
  const n = props.mine?.nextLeg
  if (!n) return null
  return { n, from: props.stops[n - 1]!, to: props.stops[n]! }
})

const page = usePage()
const here = computed(() => page.props.auth.user?.location?.identifier ?? null)
const elsewhere = computed(
  () =>
    next.value !== null &&
    here.value !== null &&
    here.value !== next.value.from.icao &&
    here.value !== next.value.to.icao
)

// Ring geometry: r = 26 in a 64 box.
const circumference = 2 * Math.PI * 26

const form = useForm({})
const joinTour = () =>
  form.post(join(props.tourId).url, { preserveScroll: true })
</script>

<template>
  <section
    aria-labelledby="your-progress"
    class="rounded-2xl border border-primary bg-card p-4 shadow-card"
  >
    <h2
      id="your-progress"
      class="text-[11px] font-semibold tracking-wider text-primary-text uppercase"
    >
      Your progress
    </h2>

    <template v-if="mine">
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
            :class="mine.nextLeg === null ? 'text-good' : 'text-primary'"
            stroke="currentColor"
            :stroke-dasharray="`${(pct / 100) * circumference} ${circumference}`"
            transform="rotate(-90 32 32)"
          />
          <text
            x="32"
            y="36"
            text-anchor="middle"
            class="fill-current font-mono text-[12px] font-bold text-foreground"
          >
            {{ pct }}%
          </text>
        </svg>
        <div class="min-w-0">
          <p class="font-mono text-xl font-bold">
            {{ mine.done }} / {{ legs }} legs
          </p>
          <p class="text-xs text-foreground-2">
            <span class="font-mono">{{ nm(flown) }}</span> flown · joined
            {{ shortDate(mine.joinedAt) }}
          </p>
          <p class="text-xs text-foreground-2">
            Ranked
            <span class="font-mono font-semibold text-foreground"
              >#{{ mine.rank }}</span
            >
            of {{ count(pilots) }}
          </p>
        </div>
      </div>

      <div v-if="next" class="mt-4 rounded-xl border bg-surface-2 p-3">
        <p class="text-[11px] font-semibold tracking-wider text-info uppercase">
          Next · Leg {{ next.n }}
        </p>
        <p class="mt-1 font-mono text-2xl font-bold">
          {{ next.from.icao }}
          <span class="text-primary-text" aria-label="to">→</span>
          {{ next.to.icao }}
        </p>
        <p class="mt-1 text-xs text-foreground-2">
          {{ next.to.name }} ·
          <span class="font-mono">{{ nm(next.to.distance) }}</span>
          <template v-if="next.to.runway">
            · {{ next.to.surface ?? 'Runway' }}
            <span class="font-mono">{{ ft(next.to.runway) }}</span></template
          >
        </p>
        <p v-if="elsewhere" class="mt-2 text-xs text-foreground-2">
          You're at <span class="font-mono">{{ here }}</span>. Any route counts:
          the leg is done when you land at
          <span class="font-mono">{{ next.to.icao }}</span>.
        </p>
      </div>

      <Button v-if="next" as-child class="mt-4 h-10 w-full text-[15px]">
        <Link :href="dispatch({ query: { tour: tourId } })"
          >Dispatch leg {{ next.n }}</Link
        >
      </Button>
      <p
        v-else
        class="mt-4 rounded-xl bg-good-soft p-3 text-sm font-semibold text-good"
      >
        Tour complete. Every leg flown.
      </p>
    </template>

    <template v-else>
      <p class="mt-2 text-sm text-foreground-2">
        Join to track your progress. Then pick <strong>Tour</strong> on Dispatch
        for each flight, so it counts.
      </p>
      <Button
        class="mt-4 h-10 w-full text-[15px]"
        :disabled="form.processing"
        @click="joinTour"
      >
        {{ form.processing ? 'Joining…' : 'Join tour' }}
      </Button>
    </template>
  </section>
</template>

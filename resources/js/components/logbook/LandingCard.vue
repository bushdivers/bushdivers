<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'

import { Badge } from '@/components/ui/badge'
import { fpm } from '@/lib/format'

import {
  type Landing,
  LANDING_SCALE_MAX,
  bandBadge,
  bankText,
  landingBands,
  pitchText,
  scalePosition,
} from './logbook'

/**
 * The touchdown: its band on a 0–1,000+ fpm scale, the vertical speed,
 * pitch and bank, and the written account of the approach and landing.
 */
const props = defineProps<{
  landing: Landing | null
  narrative: string[]
}>()

// Each band's share of the bar, from its lower to its upper limit.
const segments = landingBands.map((b, i) => ({
  ...b,
  width:
    ((b.below - (landingBands[i - 1]?.below ?? 0)) / LANDING_SCALE_MAX) * 100,
}))

const marker = computed(() =>
  props.landing ? scalePosition(props.landing.rate) : 0
)
</script>

<template>
  <section
    aria-labelledby="landing-title"
    class="space-y-4 rounded-2xl border bg-card p-4 shadow-card lg:p-5"
  >
    <div class="flex items-center justify-between gap-2">
      <h2
        id="landing-title"
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
      >
        Landing
      </h2>
      <Badge
        v-if="landing"
        :class="['border-transparent', bandBadge(landing.band)]"
      >
        {{ landing.band }} · {{ fpm(-landing.rate) }}
      </Badge>
    </div>

    <p v-if="!landing" class="text-sm text-muted-foreground">
      No landing was recorded: this flight was filed by hand.
    </p>

    <template v-else>
      <div>
        <div class="relative" aria-hidden="true">
          <div class="flex h-2 overflow-hidden rounded-full">
            <span
              v-for="s in segments"
              :key="s.band"
              :class="s.bar"
              :style="{ width: `${s.width}%` }"
            />
          </div>
          <span
            class="absolute -top-1 h-4 w-1 -translate-x-1/2 rounded-full bg-foreground ring-2 ring-card"
            :style="{ left: `${marker}%` }"
          />
        </div>
        <div
          class="relative mt-1.5 h-4 font-mono text-[11px] text-muted-foreground"
          aria-hidden="true"
        >
          <span class="absolute left-0">0</span>
          <span
            v-for="b in landingBands.slice(0, -1)"
            :key="b.band"
            class="absolute -translate-x-1/2"
            :style="{ left: `${scalePosition(b.below)}%` }"
            >{{ b.below }}</span
          >
          <span class="absolute right-0">1,000+ fpm</span>
        </div>
      </div>

      <dl class="grid gap-2 sm:grid-cols-3">
        <div class="rounded-xl border bg-surface-2 px-3 py-2">
          <dt class="text-xs text-muted-foreground">Vertical speed</dt>
          <dd class="font-mono text-lg font-semibold">
            {{ fpm(-landing.rate) }}
          </dd>
        </div>
        <div class="rounded-xl border bg-surface-2 px-3 py-2">
          <dt class="text-xs text-muted-foreground">Pitch</dt>
          <dd class="font-mono text-lg font-semibold">
            {{ pitchText(landing.pitch) }}
          </dd>
        </div>
        <div
          :class="[
            'rounded-xl border px-3 py-2',
            landing.unusualBank ? 'border-warn bg-warn-soft' : 'bg-surface-2',
          ]"
        >
          <dt
            :class="[
              'flex items-center gap-1 text-xs',
              landing.unusualBank
                ? 'font-semibold text-warn'
                : 'text-muted-foreground',
            ]"
          >
            Bank
            <template v-if="landing.unusualBank">
              <TriangleAlert class="size-3" aria-hidden="true" /> unusual
            </template>
          </dt>
          <dd class="font-mono text-lg font-semibold">
            {{ bankText(landing.bank) }}
          </dd>
        </div>
      </dl>
    </template>

    <p
      v-if="narrative.length"
      class="text-sm leading-relaxed text-foreground-2"
    >
      {{ narrative.join(' ') }}
    </p>
  </section>
</template>

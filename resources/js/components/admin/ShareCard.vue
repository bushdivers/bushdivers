<script setup lang="ts">
import type { Tone } from '@/components/aircraft/aircraft'
import { count } from '@/lib/format'

import type { Share } from './dashboard'

/**
 * A card splitting pilots between options (simulators, tracker versions):
 * one stacked bar, then each option with its pilots and share. Colours go
 * in order of `tones`; the labels carry the meaning, not the colour.
 */
defineProps<{
  title: string
  rows: Share[]
  tones: (Tone | 'accent')[]
}>()

const fill: Record<Tone | 'accent', string> = {
  accent: 'bg-primary',
  good: 'bg-good',
  warn: 'bg-warn',
  danger: 'bg-danger',
  info: 'bg-info',
  muted: 'bg-muted-foreground',
}
</script>

<template>
  <section class="rounded-2xl border bg-card p-4 shadow-card">
    <h2 class="text-[11px] font-semibold tracking-wider uppercase">
      {{ title }}
    </h2>
    <p v-if="rows.length === 0" class="mt-3 text-sm text-muted-foreground">
      No flights yet.
    </p>
    <template v-else>
      <div
        class="mt-3 flex h-2.5 gap-0.5 overflow-hidden rounded-full"
        aria-hidden="true"
      >
        <div
          v-for="(r, i) in rows"
          :key="r.label"
          :class="fill[tones[i] ?? 'muted']"
          :style="{ width: `${r.percent}%` }"
        />
      </div>
      <ul class="mt-2 divide-y">
        <li
          v-for="(r, i) in rows"
          :key="r.label"
          class="flex items-center gap-2 py-2 text-sm"
        >
          <span
            :class="['size-2.5 shrink-0 rounded-sm', fill[tones[i] ?? 'muted']]"
            aria-hidden="true"
          />
          <span class="min-w-0 flex-1 truncate">
            <slot name="label" :row="r" :index="i">{{ r.label }}</slot>
          </span>
          <span class="font-mono text-xs text-muted-foreground"
            >{{ count(r.pilots) }} pilots</span
          >
          <span class="w-10 text-right font-mono text-xs font-semibold"
            >{{ r.percent }}%</span
          >
        </li>
      </ul>
      <slot />
    </template>
  </section>
</template>

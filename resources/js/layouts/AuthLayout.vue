<script setup lang="ts">
import { home } from '@/routes'
import { Link } from '@inertiajs/vue3'

import SectionalChart, { type ChartStop } from '@/components/SectionalChart.vue'

defineProps<{ title: string; description?: string }>()

// Decorative route for the chart panel.
const stops: ChartStop[] = [
  { code: 'PATK', x: 720, y: 90, label: 'right' },
  { code: 'PAMC', x: 560, y: 70 },
  { code: 'PABE', x: 470, y: 170, label: 'left' },
  { code: 'PADL', x: 520, y: 290, label: 'below' },
  { code: 'PAIL', x: 650, y: 250, label: 'right' },
]
</script>

<template>
  <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
    <!-- Chart panel: a short banner on small screens, a full column on large. -->
    <aside class="relative h-44 overflow-hidden bg-chart-bg lg:h-auto">
      <SectionalChart
        :stops="stops"
        :current-leg="0"
        class="absolute inset-0"
      />
      <div
        class="absolute inset-0 bg-linear-to-r from-chart-bg via-chart-bg/80 to-transparent"
        aria-hidden="true"
      />
      <div class="relative flex h-full flex-col justify-end gap-3 p-6 lg:p-12">
        <Link
          :href="home()"
          class="flex items-center gap-3 text-xl font-bold lg:text-2xl"
        >
          <img src="/img/logo.png" alt="" class="size-10 lg:size-12" />
          Bush Divers
        </Link>
        <p class="hidden max-w-sm text-lg text-foreground-2 lg:block">
          Bush flying in and around Papua New Guinea and Alaska.
        </p>
      </div>
    </aside>

    <main class="flex items-center justify-center px-5 py-10 lg:px-12">
      <div class="w-full max-w-sm">
        <div class="rounded-2xl border bg-card p-7 shadow-card">
          <h1 class="text-2xl font-bold">{{ title }}</h1>
          <p v-if="description" class="mt-1.5 text-muted-foreground">
            {{ description }}
          </p>
          <div class="mt-6">
            <slot />
          </div>
        </div>
        <div class="mt-5 space-y-1 text-center text-sm text-muted-foreground">
          <slot name="footer" />
        </div>
      </div>
    </main>
  </div>
</template>

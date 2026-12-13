<script setup lang="ts">
import { index as loginPage } from '@/routes/login'
import { index as registerPage } from '@/routes/register'
import { Head, Link } from '@inertiajs/vue3'
import { Plane, ScrollText, Search } from '@lucide/vue'
import { computed } from 'vue'

import SectionalChart, { type ChartStop } from '@/components/SectionalChart.vue'
import { Button } from '@/components/ui/button'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { count } from '@/lib/format'

// Signed-out landing page. Signed-in pilots are redirected to Home by the
// server, so this page never needs the app shell.
defineOptions({ layout: [] })

const props = defineProps<{
  stats: { flights: number; pilots: number; hubs: number }
}>()

const statList = computed(() => [
  { label: 'Flights flown', value: props.stats.flights },
  { label: 'Active pilots', value: props.stats.pilots },
  { label: 'Hubs', value: props.stats.hubs },
])

// Decorative route across the Papua New Guinea highlands.
const stops: ChartStop[] = [
  { code: 'AYMH', x: 470, y: 120, label: 'above' },
  { code: 'AYGA', x: 590, y: 170, label: 'right' },
  { code: 'AYNZ', x: 700, y: 110, label: 'above' },
  { code: 'AYPY', x: 650, y: 290, label: 'below' },
]

const steps = [
  {
    icon: Search,
    tone: 'bg-info-soft text-info',
    title: 'Find a contract',
    body: 'Pick a job at your airport: cargo or passengers, a destination and the pay.',
  },
  {
    icon: Plane,
    tone: 'bg-primary-soft text-primary-text',
    title: 'Dispatch and fly',
    body: 'Choose an aircraft, load and fuel it, then fly the leg in your sim with Bush Tracker.',
  },
  {
    icon: ScrollText,
    tone: 'bg-good-soft text-good',
    title: 'Build your career',
    body: 'Every flight is logged and paid. Earn ranks, buy aircraft and take on harder strips.',
  },
]
</script>

<template>
  <Head title="Bush flying virtual airline" />
  <PublicLayout>
    <!-- Hero -->
    <section class="relative overflow-hidden bg-chart-bg">
      <SectionalChart
        :stops="stops"
        :current-leg="1"
        class="absolute inset-0"
      />
      <div
        class="absolute inset-0 bg-linear-to-r from-chart-bg via-chart-bg/85 to-chart-bg/20"
        aria-hidden="true"
      />
      <div class="relative mx-auto max-w-[1140px] px-5 py-16 lg:px-8 lg:py-24">
        <p
          class="text-[11px] font-semibold tracking-wider text-primary-text uppercase"
        >
          Flight-sim virtual airline
        </p>
        <h1
          class="mt-3 max-w-xl text-[32px] leading-tight font-bold lg:text-[40px]"
        >
          Bush flying in Papua New Guinea and Alaska
        </h1>
        <p class="mt-4 max-w-lg text-lg text-foreground-2">
          Take contracts to remote strips, fly them in your sim, and build a
          career one landing at a time.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
          <Button
            as-child
            size="lg"
            class="h-10 rounded-lg px-5 text-[15px] font-semibold"
          >
            <Link :href="registerPage()" prefetch="hover"
              >Join Bush Divers</Link
            >
          </Button>
          <Button
            as-child
            variant="outline"
            size="lg"
            class="h-10 rounded-lg px-5 text-[15px] font-semibold"
          >
            <Link :href="loginPage()" prefetch="hover">Log in</Link>
          </Button>
        </div>

        <dl class="mt-12 flex flex-wrap gap-x-10 gap-y-4">
          <div v-for="stat in statList" :key="stat.label">
            <dt
              class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
            >
              {{ stat.label }}
            </dt>
            <dd class="mt-1 font-mono text-2xl font-semibold">
              {{ count(stat.value) }}
            </dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- How it works -->
    <section
      aria-labelledby="how-heading"
      class="mx-auto max-w-[1140px] px-5 py-14 lg:px-8"
    >
      <h2 id="how-heading" class="text-xl font-bold">How it works</h2>
      <ol class="mt-5 grid gap-4 md:grid-cols-3">
        <li
          v-for="(step, index) in steps"
          :key="step.title"
          class="rounded-2xl border bg-card p-5 shadow-card"
        >
          <div class="flex items-center gap-3">
            <span
              :class="['grid size-9 place-items-center rounded-lg', step.tone]"
              aria-hidden="true"
            >
              <component :is="step.icon" class="size-4" />
            </span>
            <span class="font-mono text-sm text-muted-foreground">
              {{ index + 1 }}
            </span>
          </div>
          <h3 class="mt-3 font-semibold">{{ step.title }}</h3>
          <p class="mt-1 text-sm text-muted-foreground">{{ step.body }}</p>
        </li>
      </ol>
    </section>

    <!-- Our story -->
    <section
      aria-labelledby="story-heading"
      class="relative overflow-hidden border-t bg-chart-bg"
    >
      <SectionalChart class="absolute inset-0 opacity-60" />
      <div class="relative mx-auto max-w-[1140px] px-5 py-14 lg:px-8 lg:py-20">
        <div
          class="max-w-[68ch] rounded-2xl border bg-card/95 p-6 shadow-card lg:p-8"
        >
          <h2 id="story-heading" class="text-xl font-bold">Our story</h2>
          <div class="mt-4 space-y-4 text-foreground-2">
            <p>
              We're a community of pilots devoted to one thing: bush flying.
              Forget big jets and long runways. We fly low and slow through
              rugged terrain and changing weather, into some of the most remote
              airstrips in aviation.
            </p>
            <p>
              Picture it. The weather is closing in. Your strip sits at 5,364
              ft, clings to a jungle-covered mountainside and is perhaps 1,000
              ft long. It's the only link the village has with the outside
              world. You think you can see the end of the grass through the
              cloud. Do you commit?
            </p>
            <p>That's an ordinary day for a Bush Diver.</p>
          </div>
          <a
            href="https://www.bushdivers.com/"
            target="_blank"
            rel="noopener"
            class="mt-5 inline-block font-semibold text-primary-text underline-offset-4 hover:underline"
          >
            More about Bush Divers
            <span class="sr-only">(opens in a new tab)</span>
          </a>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

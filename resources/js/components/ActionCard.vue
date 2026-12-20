<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import type { Component } from 'vue'

/**
 * DESIGN.md action card: a 36px icon tile in a soft status tint, a bold
 * title, a one-line muted description and a slight lift on hover. With no
 * `href` it's shown as not built yet ("Soon") and isn't a link.
 */
const props = defineProps<{
  title: string
  description: string
  icon: Component
  tone: 'accent' | 'info' | 'good' | 'warn'
  href?: string
  /** Inertia prefetching; only for pages whose loading doesn't change data. */
  prefetch?: 'hover' | 'click'
}>()

const tones = {
  accent: 'bg-primary-soft text-primary-text',
  info: 'bg-info-soft text-info',
  good: 'bg-good-soft text-good',
  warn: 'bg-warn-soft text-warn',
}

const base =
  'flex h-full flex-col rounded-2xl border bg-card p-4 shadow-card transition'
</script>

<template>
  <Link
    v-if="props.href"
    :href="props.href"
    :prefetch="props.prefetch ?? false"
    :class="[
      base,
      'outline-none hover:-translate-y-0.5 hover:shadow-card-hover focus-visible:ring-3 focus-visible:ring-ring/50 motion-reduce:hover:translate-y-0',
    ]"
  >
    <span :class="['grid size-9 place-items-center rounded-lg', tones[tone]]">
      <component :is="icon" class="size-[18px]" aria-hidden="true" />
    </span>
    <span class="mt-3 text-sm font-bold">{{ title }}</span>
    <span class="mt-0.5 text-[13px] text-muted-foreground">{{
      description
    }}</span>
  </Link>
  <div v-else :class="base" aria-disabled="true">
    <span class="flex items-start justify-between">
      <span
        :class="[
          'grid size-9 place-items-center rounded-lg opacity-70',
          tones[tone],
        ]"
      >
        <component :is="icon" class="size-[18px]" aria-hidden="true" />
      </span>
      <span
        class="rounded-full border px-2 py-0.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
      >
        Soon
      </span>
    </span>
    <span class="mt-3 text-sm font-bold text-foreground-2">{{ title }}</span>
    <span class="mt-0.5 text-[13px] text-muted-foreground">{{
      description
    }}</span>
  </div>
</template>

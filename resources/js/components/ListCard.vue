<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

/**
 * DESIGN.md card with a header (bold 14px title, accent "view all" link on
 * the right) and a list body with hairline row dividers. Put <li> rows in
 * the default slot; the `empty` slot shows when `isEmpty` is true.
 */
defineProps<{
  title: string
  linkLabel?: string
  linkHref?: string
  /** Inertia prefetching for the header link. */
  linkPrefetch?: 'hover' | 'click'
  isEmpty?: boolean
}>()
</script>

<template>
  <section class="overflow-hidden rounded-2xl border bg-card shadow-card">
    <header class="flex items-center justify-between border-b px-4 py-3">
      <h2 class="text-sm font-bold">{{ title }}</h2>
      <Link
        v-if="linkHref"
        :href="linkHref"
        :prefetch="linkPrefetch ?? false"
        class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
      >
        {{ linkLabel }}
      </Link>
    </header>
    <div v-if="isEmpty" class="px-4 py-6 text-sm text-muted-foreground">
      <slot name="empty" />
    </div>
    <ul v-else class="divide-y">
      <slot />
    </ul>
  </section>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import { adminNav } from '@/components/admin/adminNav'

/**
 * The Admin frame, inside the app shell: the sub-nav on the left (a
 * scrolling row on small screens) and the page beside it. Only sections the
 * user's roles open are listed.
 */
const page = usePage()
const groups = computed(() =>
  page.props.auth.user ? adminNav(page.props.auth.user) : []
)
const toReview = computed(() => page.props.admin?.pirepsToReview ?? 0)

function active(href: string): boolean {
  const path = page.url.split('?')[0]
  return path === href || path.startsWith(`${href}/`)
}

const item =
  'flex h-9 items-center justify-between gap-2 rounded-lg border-l-3 px-3 text-sm whitespace-nowrap transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50'
</script>

<template>
  <div class="flex flex-col gap-5 lg:flex-row lg:gap-6">
    <nav aria-label="Admin" class="shrink-0 lg:w-[200px]">
      <p class="mb-3 hidden items-center gap-2 text-xs lg:flex">
        <span
          class="rounded-full bg-danger-soft px-2 py-0.5 font-semibold text-danger"
          >Admin</span
        >
        <span class="text-muted-foreground">Staff only</span>
      </p>
      <!-- relative: keeps sr-only text inside the scroller, so it can't widen the page. -->
      <div
        class="relative -mx-1 flex gap-1 overflow-x-auto px-1 pb-1 lg:mx-0 lg:flex-col lg:gap-4 lg:overflow-visible lg:px-0"
      >
        <div
          v-for="g in groups"
          :key="g.label"
          class="flex gap-1 lg:flex-col lg:gap-0.5"
        >
          <p class="hidden px-3 pb-1 eyebrow lg:block">
            {{ g.label }}
          </p>
          <Link
            v-for="i in g.items"
            :key="i.key"
            :href="i.href"
            prefetch="hover"
            :aria-current="active(i.href) ? 'page' : undefined"
            :class="[
              item,
              active(i.href)
                ? 'border-primary bg-card font-semibold text-foreground shadow-card'
                : 'border-transparent text-foreground-2 hover:bg-sunken hover:text-foreground',
            ]"
          >
            {{ i.label }}
            <span
              v-if="i.key === 'pireps' && toReview > 0"
              class="rounded-full bg-warn-soft px-1.5 font-mono text-xs font-semibold text-warn"
              >{{ toReview }}<span class="sr-only"> to review</span></span
            >
          </Link>
        </div>
      </div>
    </nav>
    <div class="min-w-0 flex-1">
      <slot />
    </div>
  </div>
</template>

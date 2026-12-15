<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import { hq } from '@/routes'
import { finances, fleet, hubs } from '@/routes/hq'

import type { HqCounts } from './hq'

/**
 * The title and the four HQ tabs. Each tab is its own page, so the tabs are
 * links (prefetched on hover) styled like the underline `Tabs`.
 */
defineProps<{
  counts: HqCounts
  current: 'overview' | 'fleet' | 'hubs' | 'finances'
}>()

const tab =
  '-mb-px inline-flex h-10 shrink-0 items-center gap-1.5 border-b-2 px-3 text-sm whitespace-nowrap transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50'
</script>

<template>
  <header class="space-y-3">
    <div>
      <h1 class="text-[22px] font-bold">Bush Divers HQ</h1>
      <p class="text-sm text-muted-foreground">
        The company's aircraft, hubs and money.
      </p>
    </div>
    <nav aria-label="HQ" class="flex items-end gap-1 overflow-x-auto border-b">
      <Link
        v-for="t in [
          { key: 'overview', label: 'Overview', href: hq(), count: null },
          { key: 'fleet', label: 'Fleet', href: fleet(), count: counts.fleet },
          { key: 'hubs', label: 'Hubs', href: hubs(), count: counts.hubs },
          { key: 'finances', label: 'Finances', href: finances(), count: null },
        ]"
        :key="t.key"
        :href="t.href"
        prefetch="hover"
        :aria-current="current === t.key ? 'page' : undefined"
        :class="[
          tab,
          current === t.key
            ? 'border-primary font-semibold text-foreground'
            : 'border-transparent font-medium text-muted-foreground hover:text-foreground',
        ]"
      >
        {{ t.label }}
        <span v-if="t.count !== null" class="font-mono text-xs">{{
          t.count
        }}</span>
      </Link>
    </nav>
  </header>
</template>

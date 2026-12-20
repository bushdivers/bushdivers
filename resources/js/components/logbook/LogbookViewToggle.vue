<script setup lang="ts">
import { List, Map } from '@lucide/vue'

import type { LogbookView } from './logbook'

/** Map / List switch for the logbook; the page remembers the choice. */
const view = defineModel<LogbookView>({ required: true })

const options = [
  { value: 'map', label: 'Map', icon: Map },
  { value: 'list', label: 'List', icon: List },
] as const
</script>

<template>
  <div
    role="group"
    aria-label="Logbook view"
    class="inline-flex rounded-lg bg-sunken p-0.5"
  >
    <button
      v-for="o in options"
      :key="o.value"
      type="button"
      :aria-pressed="view === o.value"
      :class="[
        'inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-sm font-semibold transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
        view === o.value
          ? 'bg-card text-foreground shadow-card'
          : 'text-muted-foreground hover:text-foreground',
      ]"
      @click="view = o.value"
    >
      <component :is="o.icon" class="size-4" aria-hidden="true" />
      {{ o.label }}
    </button>
  </div>
</template>

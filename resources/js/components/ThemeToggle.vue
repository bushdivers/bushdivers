<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue'

import { useTheme } from '@/composables/useTheme'

// Light/dark switch, used in the app's top bar and the public header.
const { isDark, toggle } = useTheme()
</script>

<template>
  <button
    type="button"
    class="grid size-8 place-items-center rounded-lg border bg-surface text-foreground-2 shadow-card outline-none hover:bg-sunken focus-visible:ring-3 focus-visible:ring-ring/50"
    :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
    @click="toggle"
  >
    <Sun v-if="isDark" class="size-4" aria-hidden="true" />
    <Moon v-else class="size-4" aria-hidden="true" />
  </button>
</template>

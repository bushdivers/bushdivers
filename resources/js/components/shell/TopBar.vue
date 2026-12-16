<script setup lang="ts">
import { CircleHelp, Menu } from '@lucide/vue'

import ThemeToggle from '@/components/ThemeToggle.vue'
import type { AuthUser } from '@/types/inertia'

import AvatarMenu from './AvatarMenu.vue'
import FlightStatusChip from './FlightStatusChip.vue'
import TopBarSearch from './TopBarSearch.vue'

defineProps<{ user: AuthUser }>()
defineEmits<{ openNavigation: [] }>()

const iconButton =
  'bg-surface shadow-card hover:bg-sunken focus-visible:ring-ring/50 grid size-8 place-items-center rounded-lg border text-foreground-2 outline-none focus-visible:ring-3'
</script>

<template>
  <header class="flex h-12 items-center gap-2">
    <button
      type="button"
      :class="[iconButton, 'lg:hidden']"
      aria-label="Open navigation"
      @click="$emit('openNavigation')"
    >
      <Menu class="size-4" aria-hidden="true" />
    </button>

    <TopBarSearch />

    <div class="ml-auto flex items-center gap-2">
      <FlightStatusChip />
      <ThemeToggle />
      <a
        href="https://bush-divers-1.gitbook.io/bush-divers/"
        target="_blank"
        rel="noopener"
        :class="iconButton"
        aria-label="Help (opens the docs in a new tab)"
      >
        <CircleHelp class="size-4" aria-hidden="true" />
      </a>
      <AvatarMenu :user="user" />
    </div>
  </header>
</template>

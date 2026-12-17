<script setup lang="ts">
import { CircleHelp, Menu } from '@lucide/vue'
import { ref } from 'vue'

import ThemeToggle from '@/components/ThemeToggle.vue'
import type { AuthUser } from '@/types/inertia'

import AvatarMenu from './AvatarMenu.vue'
import FlightStatusChip from './FlightStatusChip.vue'
import HelpPanel from './HelpPanel.vue'
import TopBarSearch from './TopBarSearch.vue'

defineProps<{ user: AuthUser }>()
defineEmits<{ openNavigation: [] }>()

const helpOpen = ref(false)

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
      <HelpPanel v-model:open="helpOpen">
        <button
          type="button"
          :class="[iconButton, helpOpen && 'bg-primary-soft text-primary-text']"
          aria-label="Help"
        >
          <CircleHelp class="size-4" aria-hidden="true" />
        </button>
      </HelpPanel>
      <AvatarMenu :user="user" />
    </div>
  </header>
</template>

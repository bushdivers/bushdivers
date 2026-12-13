<script setup lang="ts">
import { CircleHelp, Menu, Moon, Sun } from '@lucide/vue'

import { useTheme } from '@/composables/useTheme'
import type { AuthUser } from '@/types/inertia'

import AvatarMenu from './AvatarMenu.vue'

defineProps<{ user: AuthUser }>()
defineEmits<{ openNavigation: [] }>()

const { isDark, toggle } = useTheme()

const iconButton =
  'bg-surface shadow-card hover:bg-sunken focus-visible:ring-ring/50 grid size-9 place-items-center rounded-lg border text-foreground-2 outline-none focus-visible:ring-3'
</script>

<template>
  <header class="flex items-center gap-2 py-4">
    <button
      type="button"
      :class="[iconButton, 'lg:hidden']"
      aria-label="Open navigation"
      @click="$emit('openNavigation')"
    >
      <Menu class="size-[18px]" aria-hidden="true" />
    </button>

    <div class="ml-auto flex items-center gap-2">
      <button
        type="button"
        :class="iconButton"
        :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
        @click="toggle"
      >
        <Sun v-if="isDark" class="size-[18px]" aria-hidden="true" />
        <Moon v-else class="size-[18px]" aria-hidden="true" />
      </button>
      <a
        href="https://bush-divers-1.gitbook.io/bush-divers/"
        target="_blank"
        rel="noopener"
        :class="iconButton"
        aria-label="Help (opens the docs in a new tab)"
      >
        <CircleHelp class="size-[18px]" aria-hidden="true" />
      </a>
      <AvatarMenu :user="user" />
    </div>
  </header>
</template>

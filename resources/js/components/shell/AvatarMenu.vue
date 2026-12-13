<script setup lang="ts">
import { ChevronDown, LogOut, User } from '@lucide/vue'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import type { AuthUser } from '@/types/inertia'

const props = defineProps<{ user: AuthUser }>()

const initials = computed(() =>
  props.user.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('')
)
</script>

<template>
  <!-- Reka UI handles aria-haspopup/aria-expanded, Esc, click outside and focus return. -->
  <DropdownMenu>
    <DropdownMenuTrigger
      :aria-label="`Account menu for ${user.name}`"
      class="flex h-9 items-center gap-1.5 rounded-full border bg-surface pr-2.5 pl-1 shadow-card outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
    >
      <span
        class="grid size-7 place-items-center rounded-full bg-primary-soft text-[11px] font-bold text-primary-text"
        aria-hidden="true"
      >
        {{ initials }}
      </span>
      <ChevronDown class="size-4 text-muted-foreground" aria-hidden="true" />
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="w-60">
      <DropdownMenuLabel class="font-normal">
        <span class="block font-semibold">{{ user.name }}</span>
        <span class="block text-xs text-muted-foreground">
          <span class="font-mono">{{ user.pilot_id }}</span> ·
          {{ user.rank.name }}
        </span>
      </DropdownMenuLabel>
      <DropdownMenuSeparator />
      <DropdownMenuItem as-child>
        <Link href="/profile"><User aria-hidden="true" /> Profile</Link>
      </DropdownMenuItem>
      <DropdownMenuSeparator />
      <DropdownMenuItem as-child>
        <Link href="/logout"><LogOut aria-hidden="true" /> Sign out</Link>
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { jumpseat, logout } from '@/routes'
import profile from '@/routes/profile'
import { ChevronDown, LogOut, TicketsPlane, User } from '@lucide/vue'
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
      class="flex h-8 items-center gap-1 rounded-full border bg-surface pr-2 pl-1 shadow-card outline-none hover:bg-sunken focus-visible:ring-3 focus-visible:ring-ring/50"
    >
      <span
        class="grid size-6 place-items-center rounded-full bg-primary-soft text-[10px] font-bold text-primary-text"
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
      <DropdownMenuItem as-child class="cursor-pointer">
        <Link :href="profile.index()"><User aria-hidden="true" /> Profile</Link>
      </DropdownMenuItem>
      <DropdownMenuItem as-child class="cursor-pointer">
        <Link :href="jumpseat()" prefetch="hover"
          ><TicketsPlane aria-hidden="true" /> Jumpseat</Link
        >
      </DropdownMenuItem>
      <DropdownMenuSeparator />
      <DropdownMenuItem as-child class="cursor-pointer">
        <Link :href="logout()" as="button" class="w-full"
          ><LogOut aria-hidden="true" /> Sign out</Link
        >
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

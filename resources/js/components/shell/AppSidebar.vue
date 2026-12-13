<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import { money } from '@/lib/format'
import type { AuthUser } from '@/types/inertia'

import { isActive, navigationGroups } from './navigation'

const props = defineProps<{ user: AuthUser }>()

const page = usePage()
const groups = computed(() => navigationGroups(props.user))
</script>

<template>
  <div class="flex h-full flex-col bg-sidebar text-sidebar-foreground">
    <Link
      href="/dashboard"
      class="flex items-center gap-3 px-6 pt-6 pb-5 text-lg font-bold text-white"
    >
      <img src="/img/logo.png" alt="" class="size-9" />
      Bush Divers
    </Link>

    <nav aria-label="Main" class="flex-1 overflow-y-auto px-4">
      <template v-for="(group, index) in groups" :key="index">
        <hr v-if="index > 0" class="mx-3 my-3 border-sidebar-border" />
        <ul class="space-y-1">
          <li v-for="item in group" :key="item.label">
            <span
              v-if="item.href === null"
              aria-disabled="true"
              class="flex cursor-default items-center gap-3 rounded-lg px-4 py-2.5 text-[15px] font-medium text-sidebar-muted"
            >
              <component
                :is="item.icon"
                class="size-[18px] shrink-0"
                aria-hidden="true"
              />
              {{ item.label }}
              <span
                class="ml-auto rounded-full border border-sidebar-border px-2 py-0.5 text-[11px] font-semibold tracking-wide uppercase"
              >
                Soon
              </span>
            </span>
            <Link
              v-else
              :href="item.href"
              :aria-current="isActive(item, page.url) ? 'page' : undefined"
              :class="[
                'relative flex items-center gap-3 rounded-lg px-4 py-2.5 text-[15px] font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring',
                isActive(item, page.url)
                  ? 'bg-sidebar-active text-white before:absolute before:inset-y-1.5 before:left-0 before:w-[3px] before:rounded-full before:bg-sidebar-primary'
                  : 'hover:bg-sidebar-accent hover:text-white',
              ]"
            >
              <component
                :is="item.icon"
                class="size-[18px] shrink-0"
                :class="isActive(item, page.url) ? 'text-sidebar-primary' : ''"
                aria-hidden="true"
              />
              {{ item.label }}
            </Link>
          </li>
        </ul>
      </template>
    </nav>

    <div class="space-y-3 p-4">
      <Link
        v-if="user.location"
        :href="`/airports/${user.location.identifier}`"
        class="block rounded-xl border border-sidebar-border p-3.5 outline-none hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring"
      >
        <span
          class="flex justify-between text-xs tracking-wider text-sidebar-muted uppercase"
        >
          <span>Pilot location</span>
          <span class="font-mono">{{ user.pilot_id }}</span>
        </span>
        <span class="mt-1.5 block font-mono text-base font-bold text-white">
          {{ user.location.identifier }}
        </span>
        <span class="block truncate text-sm text-sidebar-foreground">
          {{ user.location.name }}
        </span>
      </Link>
      <div class="flex items-center justify-between px-1 text-sm">
        <span class="text-sidebar-muted">Balance</span>
        <span class="font-mono font-bold text-white">{{
          money(user.balance)
        }}</span>
      </div>
    </div>
  </div>
</template>

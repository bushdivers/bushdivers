<script setup lang="ts">
import { airport, dashboard } from '@/routes'
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import { money } from '@/lib/format'
import type { AuthUser } from '@/types/inertia'

import { isActive, navigationGroups } from './navigation'

const props = defineProps<{ user: AuthUser }>()

const page = usePage()
const groups = computed(() =>
  navigationGroups(props.user, page.props.activeTrips ?? 0)
)
</script>

<template>
  <div class="flex h-full flex-col bg-sidebar text-sidebar-foreground">
    <Link
      :href="dashboard()"
      class="flex items-center gap-2.5 px-5 pt-5 pb-4 text-base font-bold text-white"
    >
      <img src="/img/logo.png" alt="" class="size-7" />
      Bush Divers
    </Link>

    <nav aria-label="Main" class="flex-1 overflow-y-auto px-3">
      <template v-for="(group, index) in groups" :key="index">
        <hr v-if="index > 0" class="mx-2 my-2 border-sidebar-border" />
        <ul class="space-y-0.5">
          <li v-for="item in group" :key="item.label">
            <span
              v-if="item.href === null"
              aria-disabled="true"
              class="flex h-9 cursor-default items-center gap-2.5 rounded-lg px-3 text-sm font-medium text-sidebar-muted"
            >
              <component
                :is="item.icon"
                class="size-4 shrink-0"
                aria-hidden="true"
              />
              {{ item.label }}
              <span
                class="ml-auto rounded-full border border-sidebar-border px-1.5 py-px text-[10px] font-semibold tracking-wide uppercase"
              >
                Soon
              </span>
            </span>
            <Link
              v-else
              :href="item.href"
              :prefetch="item.prefetch ?? false"
              :aria-current="isActive(item, page.url) ? 'page' : undefined"
              :class="[
                'relative flex h-9 items-center gap-2.5 rounded-lg px-3 text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring',
                isActive(item, page.url)
                  ? 'bg-sidebar-active text-white before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-full before:bg-sidebar-primary'
                  : 'hover:bg-sidebar-accent hover:text-white',
              ]"
            >
              <component
                :is="item.icon"
                class="size-4 shrink-0"
                :class="isActive(item, page.url) ? 'text-sidebar-primary' : ''"
                aria-hidden="true"
              />
              {{ item.label }}
              <span
                v-if="item.badge"
                class="ml-auto rounded-full bg-sidebar-primary px-1.5 py-px font-mono text-[11px] font-semibold text-sidebar"
                :aria-label="`${item.badge} being flown`"
                >{{ item.badge }}</span
              >
            </Link>
          </li>
        </ul>
      </template>
    </nav>

    <div class="space-y-2.5 p-3">
      <Link
        v-if="user.location"
        :href="airport(user.location.identifier)"
        class="block rounded-xl border border-sidebar-border p-3 outline-none hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring"
      >
        <span
          class="flex justify-between text-[11px] tracking-wider text-sidebar-muted uppercase"
        >
          <span>Pilot location</span>
          <span class="font-mono">{{ user.pilot_id }}</span>
        </span>
        <span class="mt-1 block font-mono text-sm font-bold text-white">
          {{ user.location.identifier }}
        </span>
        <span class="block truncate text-[13px] text-sidebar-foreground">
          {{ user.location.name }}
        </span>
      </Link>
      <div class="flex items-center justify-between px-1 text-[13px]">
        <span class="text-sidebar-muted">Balance</span>
        <span class="font-mono font-bold text-white">{{
          money(user.balance)
        }}</span>
      </div>
    </div>
  </div>
</template>

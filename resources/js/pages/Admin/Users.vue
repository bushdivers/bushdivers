<script setup lang="ts">
import { Head, InfiniteScroll, router } from '@inertiajs/vue3'
import { watchDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import { roleLabels } from '@/components/admin/adminNav'
import UserSheet from '@/components/admin/UserSheet.vue'
import type { AdminUser, RoleOption, UsersView } from '@/components/admin/users'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Badge } from '@/components/ui/badge'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { daysAgo, monthYear } from '@/lib/format'
import { users as usersPage } from '@/routes/admin'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Every member, with staff first. A row opens the panel to change their
 * roles or mark them inactive.
 */
const props = defineProps<{
  filters: { view: UsersView; search: string }
  counts: Record<UsersView, number>
  roles: RoleOption[]
  users: { data: AdminUser[] }
}>()

const view = ref<UsersView>(props.filters.view)
const search = ref(props.filters.search)

function applyFilters() {
  router.get(
    usersPage.url(),
    {
      ...(view.value !== 'all' ? { view: view.value } : {}),
      ...(search.value.trim() ? { search: search.value.trim() } : {}),
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['filters', 'counts', 'users'],
      reset: ['users'],
    }
  )
}
watch(view, applyFilters)
watchDebounced(search, applyFilters, { debounce: 300 })

const roleName = computed(
  () => new Map(props.roles.map((r) => [r.id, roleLabels[r.role] ?? r.role]))
)

const selectedId = ref<number | null>(null)
const selected = computed(
  () => props.users.data.find((u) => u.id === selectedId.value) ?? null
)
const sheetOpen = computed({
  get: () => selected.value !== null,
  set: (open) => {
    if (!open) selectedId.value = null
  },
})

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Users" />
  <div class="space-y-4">
    <AdminHeader
      group="People"
      title="Users"
      description="Everyone in Bush Divers. Change what staff can do, or mark someone inactive."
    />

    <div class="flex flex-wrap items-center justify-between gap-3">
      <SegmentedControl
        v-model="view"
        label="Which members"
        :options="[
          { value: 'all', label: 'All', count: counts.all },
          { value: 'staff', label: 'Staff', count: counts.staff },
          { value: 'inactive', label: 'Inactive', count: counts.inactive },
        ]"
      />
      <AdminSearch
        v-model="search"
        label="Search members"
        placeholder="Pilot ID, name or email"
      />
    </div>

    <div
      v-if="users.data.length === 0"
      class="rounded-2xl border bg-card px-4 py-10 text-center text-sm text-muted-foreground shadow-card"
    >
      No members match.
    </div>

    <InfiniteScroll v-else data="users" :buffer="400" preserve-url>
      <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Pilot</th>
              <th :class="[th, 'hidden md:table-cell']">Email</th>
              <th :class="[th, 'hidden lg:table-cell']">Rank</th>
              <th :class="[th, 'hidden sm:table-cell']">Last flight</th>
              <th :class="th">Roles</th>
              <th :class="th">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr
              v-for="u in users.data"
              :key="u.id"
              :class="[
                'cursor-pointer transition-colors hover:bg-sunken',
                u.id === selectedId && 'bg-primary-soft hover:bg-primary-soft',
              ]"
              @click="selectedId = u.id"
            >
              <td :class="td">
                <button
                  type="button"
                  class="rounded font-mono font-semibold outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                  @click.stop="selectedId = u.id"
                >
                  {{ u.pilotId }}
                </button>
                <p class="text-xs text-muted-foreground">
                  {{ u.name }} · joined {{ monthYear(u.joinedAt) }}
                </p>
              </td>
              <td :class="[td, 'hidden md:table-cell']">{{ u.email }}</td>
              <td :class="[td, 'hidden whitespace-nowrap lg:table-cell']">
                {{ u.rank ?? '—' }}
              </td>
              <td :class="[td, 'hidden whitespace-nowrap sm:table-cell']">
                {{ u.lastFlightAt ? daysAgo(u.lastFlightAt) : 'Never' }}
              </td>
              <td :class="td">
                <div class="flex flex-wrap gap-1">
                  <Badge
                    v-if="u.isAdmin"
                    class="border-transparent bg-danger-soft text-danger"
                    >Admin</Badge
                  >
                  <Badge
                    v-for="id in u.roleIds"
                    :key="id"
                    class="border-transparent bg-primary-soft text-primary-text"
                    >{{ roleName.get(id) }}</Badge
                  >
                  <span
                    v-if="!u.isAdmin && u.roleIds.length === 0"
                    class="text-muted-foreground"
                    >Pilot</span
                  >
                </div>
              </td>
              <td :class="td">
                <Badge
                  :class="[
                    'border-transparent',
                    u.isActive
                      ? 'bg-good-soft text-good'
                      : 'bg-sunken text-muted-foreground',
                  ]"
                  >{{ u.isActive ? 'Active' : 'Inactive' }}</Badge
                >
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </InfiniteScroll>

    <UserSheet
      v-if="selected"
      v-model:open="sheetOpen"
      :user="selected"
      :roles="roles"
    />
  </div>
</template>

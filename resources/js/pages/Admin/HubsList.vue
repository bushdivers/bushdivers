<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import { Badge } from '@/components/ui/badge'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import { airport as airportPage } from '@/routes'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * The company's hubs: open ones and those being built through a mission,
 * with the company aircraft based at and parked at each, and pilots there.
 * Read only; hubs are opened by publishing a hub mission.
 */
const props = defineProps<{
  hubs: {
    id: number
    identifier: string
    name: string
    location: string | null
    country: string | null
    planned: boolean
    basedAircraft: number
    aircraftHere: number
    pilotsHere: number
  }[]
}>()

const openCount = computed(() => props.hubs.filter((h) => !h.planned).length)

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Hubs" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      title="Hubs"
      :description="`${openCount} open, ${hubs.length - openCount} being built. New hubs open when their mission is completed.`"
    />

    <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Hub</th>
            <th :class="[th, 'hidden md:table-cell']">Place</th>
            <th :class="th">Status</th>
            <th :class="[th, 'text-right']">Based here</th>
            <th :class="[th, 'hidden text-right sm:table-cell']">
              Aircraft here now
            </th>
            <th :class="[th, 'hidden text-right sm:table-cell']">
              Pilots here now
            </th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="hubs.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="6">
              No hubs yet.
            </td>
          </tr>
          <tr
            v-for="h in hubs"
            :key="h.id"
            class="transition-colors hover:bg-sunken"
          >
            <td :class="td">
              <Link
                :href="airportPage(h.identifier)"
                class="font-mono font-semibold hover:underline"
                >{{ h.identifier }}</Link
              >
              <p class="text-xs text-muted-foreground">{{ h.name }}</p>
            </td>
            <td :class="[td, 'hidden md:table-cell']">
              {{ [h.location, h.country].filter(Boolean).join(', ') || '—' }}
            </td>
            <td :class="td">
              <Badge
                :class="[
                  'border-transparent',
                  h.planned
                    ? 'bg-warn-soft text-warn'
                    : 'bg-good-soft text-good',
                ]"
                >{{ h.planned ? 'Being built' : 'Open' }}</Badge
              >
            </td>
            <td :class="[td, 'text-right font-mono']">
              {{ count(h.basedAircraft) }}
            </td>
            <td :class="[td, 'hidden text-right font-mono sm:table-cell']">
              {{ count(h.aircraftHere) }}
            </td>
            <td :class="[td, 'hidden text-right font-mono sm:table-cell']">
              {{ count(h.pilotsHere) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

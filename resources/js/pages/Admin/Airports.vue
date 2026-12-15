<script setup lang="ts">
import { Head, InfiniteScroll, Link, router } from '@inertiajs/vue3'
import { watchDebounced } from '@vueuse/core'
import { ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import {
  type AdminAirportRow,
  airportCsvColumns,
  airportSizes,
  type BulkUploadResults,
} from '@/components/admin/airports'
import BaseAirportSheet from '@/components/admin/BaseAirportSheet.vue'
import BulkUploadSheet from '@/components/admin/BulkUploadSheet.vue'
import { runwaySurface } from '@/components/airport/airport'
import { Button } from '@/components/ui/button'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import { airports as airportsPage } from '@/routes/admin'
import { bulkUpload, create, edit } from '@/routes/admin/airports'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Third-party airports (added by staff, fully editable), with a bulk
 * upload, and a panel to close or reopen a standard airport.
 */
const props = defineProps<{
  filters: { search: string }
  total: number
  airports: { data: AdminAirportRow[] }
  bulkUploadResults: BulkUploadResults | null
}>()

const search = ref(props.filters.search)
watchDebounced(
  search,
  () =>
    router.get(
      airportsPage.url(),
      search.value.trim() ? { search: search.value.trim() } : {},
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['filters', 'airports'],
        reset: ['airports'],
      }
    ),
  { debounce: 300 }
)

const bulkOpen = ref(false)
const baseOpen = ref(false)

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Airports" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      title="Airports"
      :description="`${count(total)} third-party airports, added by staff. Standard airports come from the sim data; they can only be closed or renamed.`"
    >
      <Button variant="outline" @click="baseOpen = true"
        >Close or reopen an airport</Button
      >
      <Button variant="outline" @click="bulkOpen = true">Bulk upload</Button>
      <Button as-child>
        <Link :href="create()">Add airport</Link>
      </Button>
    </AdminHeader>

    <div class="flex justify-end">
      <AdminSearch
        v-model="search"
        label="Search third-party airports"
        placeholder="ICAO, name, place or country"
      />
    </div>

    <div
      v-if="airports.data.length === 0"
      class="rounded-2xl border bg-card px-4 py-10 text-center text-sm text-muted-foreground shadow-card"
    >
      {{
        filters.search
          ? 'No third-party airports match.'
          : 'No third-party airports yet.'
      }}
    </div>

    <InfiniteScroll v-else data="airports" :buffer="400" preserve-url>
      <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Airport</th>
              <th :class="[th, 'hidden md:table-cell']">Place</th>
              <th :class="[th, 'hidden lg:table-cell']">Size</th>
              <th :class="[th, 'hidden sm:table-cell']">Longest runway</th>
              <th :class="[th, 'hidden md:table-cell']">Fuel</th>
              <th :class="th"><span class="sr-only">Edit</span></th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr
              v-for="a in airports.data"
              :key="a.id"
              class="transition-colors hover:bg-sunken"
            >
              <td :class="td">
                <p class="font-mono font-semibold">{{ a.identifier }}</p>
                <p class="text-xs text-muted-foreground">{{ a.name }}</p>
              </td>
              <td :class="[td, 'hidden md:table-cell']">
                {{ [a.location, a.country].filter(Boolean).join(', ') || '—' }}
              </td>
              <td :class="[td, 'hidden lg:table-cell']">
                {{ a.size ? (airportSizes[a.size] ?? a.size) : '—' }}
              </td>
              <td :class="[td, 'hidden whitespace-nowrap sm:table-cell']">
                <template v-if="a.runwayLength">
                  <span class="font-mono">{{ count(a.runwayLength) }} ft</span>
                  <span class="text-muted-foreground">
                    · {{ runwaySurface(a.surface) }}</span
                  >
                </template>
                <template v-else>—</template>
              </td>
              <td :class="[td, 'hidden whitespace-nowrap md:table-cell']">
                {{
                  [a.avgas && '100LL', a.jet && 'Jet A']
                    .filter(Boolean)
                    .join(', ') || 'None'
                }}
              </td>
              <td :class="[td, 'w-0 text-right']">
                <Button variant="outline" size="sm" as-child>
                  <Link :href="edit(a.id)"
                    >Edit<span class="sr-only"> {{ a.identifier }}</span></Link
                  >
                </Button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </InfiniteScroll>

    <BulkUploadSheet
      v-model:open="bulkOpen"
      title="Bulk upload airports"
      noun="airports"
      :url="bulkUpload.url()"
      :columns="airportCsvColumns"
      :results="bulkUploadResults"
    />
    <BaseAirportSheet v-model:open="baseOpen" />
  </div>
</template>

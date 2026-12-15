<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import { conditionTone, toneText } from '@/components/aircraft/aircraft'
import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import CompanyAircraftSheet from '@/components/admin/CompanyAircraftSheet.vue'
import type {
  AdminAircraftType,
  AdminCompanyAircraft,
  AdminManufacturer,
  FleetTab,
} from '@/components/admin/fleet'
import ManufacturerSheet from '@/components/admin/ManufacturerSheet.vue'
import { statuses, toneBadge } from '@/components/hq/hq'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count, hours, lb, money } from '@/lib/format'
import { marketplace } from '@/routes'
import { create as createType, edit as editType } from '@/routes/admin/fleet'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * The company fleet, the aircraft types pilots can fly and who makes them.
 * Lists are filtered on the page. Company aircraft and makers open a side
 * panel; an aircraft type opens its own page (variants and liveries).
 */
const props = defineProps<{
  tab: FleetTab
  aircraft: AdminCompanyAircraft[]
  types: AdminAircraftType[]
  manufacturers: AdminManufacturer[]
  hubs: string[]
}>()

const tab = ref<FleetTab>(props.tab)
const search = ref('')
const hub = ref<string | null>(null)
const q = computed(() => search.value.trim().toLowerCase())

const fleetHubs = computed(() =>
  [...new Set(props.aircraft.map((a) => a.hub).filter(Boolean))].sort()
)
const shownAircraft = computed(() =>
  props.aircraft.filter(
    (a) =>
      (!hub.value || a.hub === hub.value) &&
      (!q.value ||
        a.registration.toLowerCase().includes(q.value) ||
        a.name.toLowerCase().includes(q.value))
  )
)
const shownTypes = computed(() =>
  props.types.filter(
    (t) =>
      !q.value ||
      [t.type, t.name, t.manufacturer ?? '', t.category].some((s) =>
        s.toLowerCase().includes(q.value)
      )
  )
)
const shownMakers = computed(() =>
  props.manufacturers.filter(
    (m) => !q.value || m.name.toLowerCase().includes(q.value)
  )
)

const selectedAircraftId = ref<number | null>(null)
const selectedAircraft = computed(
  () => props.aircraft.find((a) => a.id === selectedAircraftId.value) ?? null
)
const aircraftOpen = computed({
  get: () => selectedAircraft.value !== null,
  set: (open) => {
    if (!open) selectedAircraftId.value = null
  },
})

// `undefined` closed, `null` adding, otherwise the maker being edited.
const maker = ref<AdminManufacturer | null | undefined>(undefined)
const makerOpen = computed({
  get: () => maker.value !== undefined,
  set: (open) => {
    if (!open) maker.value = undefined
  },
})

const searchPlaceholder = computed(
  () =>
    ({
      fleet: 'Registration or type',
      types: 'Type, ICAO code or maker',
      manufacturers: 'Manufacturer',
    })[tab.value]
)

const chip =
  'h-8 rounded-full border px-3 text-[13px] font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50'
const chipOn = 'border-primary bg-primary-soft text-primary-text'
const chipOff = 'bg-card text-foreground-2 hover:bg-sunken'
const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
const tableCard = 'overflow-x-auto rounded-2xl border bg-card shadow-card'
</script>

<template>
  <Head title="Aircraft" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      title="Aircraft"
      description="The company fleet, the aircraft types pilots can fly, and who makes them."
    >
      <Button v-if="tab === 'fleet'" as-child>
        <Link :href="marketplace('admin')">Buy aircraft for the company</Link>
      </Button>
      <Button v-else-if="tab === 'types'" as-child>
        <Link :href="createType()">Add aircraft type</Link>
      </Button>
      <Button v-else @click="maker = null">Add manufacturer</Button>
    </AdminHeader>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <SegmentedControl
          v-model="tab"
          label="Show"
          :options="[
            { value: 'fleet', label: 'Company fleet', count: aircraft.length },
            { value: 'types', label: 'Aircraft types', count: types.length },
            {
              value: 'manufacturers',
              label: 'Manufacturers',
              count: manufacturers.length,
            },
          ]"
        />
        <template v-if="tab === 'fleet' && fleetHubs.length > 1">
          <button
            type="button"
            :aria-pressed="hub === null"
            :class="[chip, hub === null ? chipOn : chipOff]"
            @click="hub = null"
          >
            All hubs
          </button>
          <button
            v-for="h in fleetHubs"
            :key="h!"
            type="button"
            :aria-pressed="hub === h"
            :class="[chip, 'font-mono', hub === h ? chipOn : chipOff]"
            @click="hub = h"
          >
            {{ h }}
          </button>
        </template>
      </div>
      <AdminSearch
        v-model="search"
        label="Search aircraft"
        :placeholder="searchPlaceholder"
      />
    </div>

    <!-- Company fleet -->
    <div v-if="tab === 'fleet'" :class="tableCard">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Aircraft</th>
            <th :class="[th, 'hidden sm:table-cell']">Hub</th>
            <th :class="th">Now at</th>
            <th :class="th">Status</th>
            <th :class="[th, 'hidden lg:table-cell']">Airframe</th>
            <th :class="[th, 'hidden md:table-cell']">Condition</th>
            <th :class="th"><span class="sr-only">Manage</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="shownAircraft.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="7">
              No aircraft match.
            </td>
          </tr>
          <tr
            v-for="a in shownAircraft"
            :key="a.id"
            :class="[
              'transition-colors hover:bg-sunken',
              a.id === selectedAircraftId &&
                'bg-primary-soft hover:bg-primary-soft',
            ]"
          >
            <td :class="td">
              <p class="font-mono font-semibold">{{ a.registration }}</p>
              <p class="text-xs text-muted-foreground">{{ a.name }}</p>
            </td>
            <td :class="[td, 'hidden font-mono sm:table-cell']">
              {{ a.hub ?? '—' }}
            </td>
            <td :class="[td, 'font-mono']">{{ a.location ?? '—' }}</td>
            <td :class="td">
              <Badge
                :class="[
                  'border-transparent',
                  toneBadge[statuses[a.status].tone],
                ]"
                >{{ statuses[a.status].label }}</Badge
              >
            </td>
            <td :class="[td, 'hidden font-mono lg:table-cell']">
              {{ hours(a.airframeMins) }}
            </td>
            <td
              :class="[
                td,
                'hidden font-mono md:table-cell',
                toneText[conditionTone(a.condition)],
              ]"
            >
              {{ a.condition }}%
            </td>
            <td :class="[td, 'w-0 text-right']">
              <Button
                variant="outline"
                size="sm"
                @click="selectedAircraftId = a.id"
              >
                Manage<span class="sr-only"> {{ a.registration }}</span>
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Aircraft types -->
    <div v-else-if="tab === 'types'" :class="tableCard">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Type</th>
            <th :class="[th, 'hidden md:table-cell']">Manufacturer</th>
            <th :class="[th, 'hidden lg:table-cell']">Category</th>
            <th :class="[th, 'hidden xl:table-cell']">Seats</th>
            <th :class="[th, 'hidden xl:table-cell']">Payload</th>
            <th :class="[th, 'hidden sm:table-cell']">Price new</th>
            <th :class="th">Used for</th>
            <th :class="th"><span class="sr-only">Edit</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="shownTypes.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="8">
              No aircraft types match.
            </td>
          </tr>
          <tr
            v-for="t in shownTypes"
            :key="t.id"
            class="transition-colors hover:bg-sunken"
          >
            <td :class="td">
              <p class="font-semibold">{{ t.name }}</p>
              <p class="font-mono text-xs text-muted-foreground">
                {{ t.type }}
              </p>
            </td>
            <td :class="[td, 'hidden md:table-cell']">
              {{ t.manufacturer ?? '—' }}
            </td>
            <td :class="[td, 'hidden lg:table-cell']">{{ t.category }}</td>
            <td
              :class="[td, 'hidden font-mono whitespace-nowrap xl:table-cell']"
            >
              {{ t.seats ?? '—' }}
            </td>
            <td
              :class="[td, 'hidden font-mono whitespace-nowrap xl:table-cell']"
            >
              {{ t.payload === null ? '—' : lb(t.payload) }}
            </td>
            <td
              :class="[td, 'hidden font-mono whitespace-nowrap sm:table-cell']"
            >
              {{ t.newPrice ? money(t.newPrice) : '—' }}
            </td>
            <td :class="td">
              <div class="flex flex-wrap gap-1">
                <Badge
                  v-if="t.variants === 0"
                  class="border-transparent bg-warn-soft text-warn"
                  >No variants</Badge
                >
                <Badge
                  v-if="t.companyFleet"
                  class="border-transparent bg-info-soft text-info"
                  >Fleet · {{ t.companyAircraft }}</Badge
                >
                <Badge
                  v-if="t.rental"
                  class="border-transparent bg-warn-soft text-warn"
                  >Rental</Badge
                >
                <Badge
                  v-if="t.soldNew"
                  class="border-transparent bg-primary-soft text-primary-text"
                  >Sold new</Badge
                >
              </div>
            </td>
            <td :class="[td, 'w-0 text-right']">
              <Button variant="outline" size="sm" as-child>
                <Link :href="editType(t.id)"
                  >Edit<span class="sr-only"> {{ t.name }}</span></Link
                >
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Manufacturers -->
    <div v-else :class="tableCard">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Manufacturer</th>
            <th :class="[th, 'text-right']">Aircraft types</th>
            <th :class="th"><span class="sr-only">Edit</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="shownMakers.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="3">
              No manufacturers match.
            </td>
          </tr>
          <tr
            v-for="m in shownMakers"
            :key="m.id"
            class="transition-colors hover:bg-sunken"
          >
            <td :class="td">
              <div class="flex items-center gap-3">
                <img
                  v-if="m.logoUrl"
                  :src="m.logoUrl"
                  alt=""
                  class="h-6 w-10 rounded bg-white object-contain"
                />
                <span v-else class="h-6 w-10" aria-hidden="true" />
                <span class="font-medium">{{ m.name }}</span>
              </div>
            </td>
            <td :class="[td, 'text-right font-mono']">{{ count(m.types) }}</td>
            <td :class="[td, 'w-0 text-right']">
              <Button variant="outline" size="sm" @click="maker = m">
                Edit<span class="sr-only"> {{ m.name }}</span>
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <CompanyAircraftSheet
      v-if="selectedAircraft"
      v-model:open="aircraftOpen"
      :aircraft="selectedAircraft"
      :hubs="hubs"
    />
    <ManufacturerSheet v-model:open="makerOpen" :manufacturer="maker ?? null" />
  </div>
</template>

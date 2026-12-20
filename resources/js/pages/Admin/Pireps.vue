<script setup lang="ts">
import { Head, InfiniteScroll, router } from '@inertiajs/vue3'
import { watchDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import PirepReviewSheet from '@/components/admin/PirepReviewSheet.vue'
import {
  type AdminPirep,
  type PirepView,
  pirepNumber,
} from '@/components/admin/pireps'
import SegmentedControl from '@/components/SegmentedControl.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count, dayMonth, hhmm, money, nm } from '@/lib/format'
import { pireps as pirepsPage } from '@/routes/admin'
import { approveOlder } from '@/routes/admin/pireps'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * PIREPs a person has to check (manual PIREPs, oldest first), or all of
 * them. A row opens the review panel; older ones can be approved in bulk.
 */
const props = defineProps<{
  filters: { view: PirepView; search: string }
  toReview: number
  approveOlderThan: number[]
  pireps: { data: AdminPirep[] }
}>()

const view = ref<PirepView>(props.filters.view)
const search = ref(props.filters.search)

function applyFilters() {
  router.get(
    pirepsPage.url(),
    {
      ...(view.value === 'all' ? { view: 'all' } : {}),
      ...(search.value.trim() ? { search: search.value.trim() } : {}),
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['filters', 'toReview', 'pireps'],
      reset: ['pireps'],
    }
  )
}
watch(view, applyFilters)
watchDebounced(search, applyFilters, { debounce: 300 })

// The open PIREP is looked up from the list, so it updates with it.
const selectedId = ref<string | null>(null)
const selected = computed(
  () => props.pireps.data.find((p) => p.id === selectedId.value) ?? null
)
const sheetOpen = computed({
  get: () => selected.value !== null,
  set: (open) => {
    if (!open) selectedId.value = null
  },
})

const olderThan = ref(String(props.approveOlderThan.at(-1) ?? 30))
const bulkOpen = ref(false)
const approving = ref(false)

function approveOlderPireps() {
  router.post(
    approveOlder.url(),
    { days: Number(olderThan.value) },
    {
      preserveScroll: true,
      reset: ['pireps'],
      onStart: () => (approving.value = true),
      onFinish: () => {
        approving.value = false
        bulkOpen.value = false
      },
    }
  )
}

const th = 'eyebrow px-3 py-2.5 text-left'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="PIREPs" />
  <div class="space-y-4">
    <AdminHeader
      group="People"
      title="PIREPs"
      description="Pilot reports. Manual PIREPs wait here for a person to check."
    >
      <AlertDialog v-model:open="bulkOpen">
        <AlertDialogTrigger as-child>
          <Button variant="outline" :disabled="toReview === 0">
            Approve older…
          </Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Approve older PIREPs</AlertDialogTitle>
            <AlertDialogDescription>
              Approves every PIREP that has waited longer than this. Pay was
              made when they were filed, so nothing is paid again.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <SegmentedControl
            v-model="olderThan"
            label="Waiting longer than"
            :options="
              approveOlderThan.map((d) => ({
                value: String(d),
                label: `${d} days`,
              }))
            "
          />
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <Button :disabled="approving" @click="approveOlderPireps">
              Approve
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </AdminHeader>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <SegmentedControl
        v-model="view"
        label="Which PIREPs"
        :options="[
          { value: 'review', label: 'Needs review', count: toReview },
          { value: 'all', label: 'All' },
        ]"
      />
      <AdminSearch
        v-model="search"
        label="Search PIREPs"
        placeholder="Pilot, airport or PIREP number"
      />
    </div>

    <div
      v-if="pireps.data.length === 0"
      class="rounded-2xl border bg-card px-4 py-10 text-center text-sm text-muted-foreground shadow-card"
    >
      {{
        search
          ? 'No PIREPs match that search.'
          : view === 'review'
            ? 'Nothing to review. All caught up.'
            : 'No PIREPs yet.'
      }}
    </div>

    <InfiniteScroll v-else data="pireps" :buffer="400" preserve-url>
      <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">PIREP</th>
              <th :class="th">Pilot</th>
              <th :class="th">Route</th>
              <th :class="[th, 'hidden md:table-cell']">Aircraft</th>
              <th :class="[th, 'hidden lg:table-cell']">Distance</th>
              <th :class="[th, 'hidden lg:table-cell']">Block</th>
              <!-- On phones the checks show in the review sheet. -->
              <th :class="[th, 'hidden sm:table-cell']">Checks</th>
              <th :class="[th, 'text-right']">Pay</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr
              v-for="p in pireps.data"
              :key="p.id"
              :class="[
                'cursor-pointer transition-colors hover:bg-sunken',
                p.id === selectedId && 'bg-primary-soft hover:bg-primary-soft',
              ]"
              @click="selectedId = p.id"
            >
              <td :class="td">
                <button
                  type="button"
                  class="rounded font-mono font-semibold whitespace-nowrap outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                  @click.stop="selectedId = p.id"
                >
                  {{ pirepNumber(p.id) }}
                </button>
                <p class="text-xs text-muted-foreground">
                  {{ dayMonth(p.submittedAt) }}
                </p>
              </td>
              <td :class="td">
                <p class="font-mono text-[13px]">{{ p.pilot?.pilotId }}</p>
                <p class="text-xs text-muted-foreground">{{ p.pilot?.name }}</p>
              </td>
              <td :class="[td, 'font-mono whitespace-nowrap']">
                {{ p.from }} → {{ p.to }}
              </td>
              <td :class="[td, 'hidden md:table-cell']">
                <p class="font-mono text-[13px]">
                  {{ p.aircraft?.registration ?? '—' }}
                </p>
                <p class="text-xs text-muted-foreground">
                  {{ p.aircraft?.type }}
                </p>
              </td>
              <td :class="[td, 'hidden font-mono lg:table-cell']">
                {{ nm(p.distance) }}
              </td>
              <td :class="[td, 'hidden font-mono lg:table-cell']">
                {{ p.flightTime === null ? '—' : hhmm(p.flightTime) }}
              </td>
              <td :class="[td, 'hidden sm:table-cell']">
                <div class="flex flex-wrap gap-1">
                  <Badge
                    v-if="p.checks.speed.tooFast"
                    class="border-transparent bg-warn-soft text-warn"
                    >Over cruise speed</Badge
                  >
                  <Badge
                    v-if="p.checks.shortDistance"
                    class="border-transparent bg-warn-soft text-warn"
                    >Short distance</Badge
                  >
                  <Badge
                    v-if="view === 'all'"
                    :class="[
                      'border-transparent',
                      p.state === 'review'
                        ? 'bg-info-soft text-info'
                        : 'bg-good-soft text-good',
                    ]"
                    >{{
                      p.state === 'review' ? 'In review' : 'Accepted'
                    }}</Badge
                  >
                  <span
                    v-if="
                      view === 'review' &&
                      !p.checks.speed.tooFast &&
                      !p.checks.shortDistance
                    "
                    class="text-xs text-muted-foreground"
                    >—</span
                  >
                </div>
              </td>
              <td :class="[td, 'text-right font-mono']">{{ money(p.pay) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </InfiniteScroll>
    <p
      v-if="pireps.data.length > 0 && view === 'review'"
      class="text-[13px] text-muted-foreground"
    >
      {{ count(toReview) }} waiting · oldest first
    </p>

    <PirepReviewSheet
      v-if="selected"
      v-model:open="sheetOpen"
      :pirep="selected"
    />
  </div>
</template>

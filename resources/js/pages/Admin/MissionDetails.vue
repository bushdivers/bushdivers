<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft } from '@lucide/vue'
import { computed, reactive, ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import type { BulkUploadResults } from '@/components/admin/airports'
import BulkUploadSheet from '@/components/admin/BulkUploadSheet.vue'
import MissionJobSheet from '@/components/admin/MissionJobSheet.vue'
import {
  delivered,
  type HubAircraft,
  jobCsvColumns,
  type MissionJob,
  missionStatus,
  pilotId,
  userIdFromPilotId,
} from '@/components/admin/missions'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count, dayMonth, lb, money } from '@/lib/format'
import { missions as missionsPage } from '@/routes/admin'
import { update as updateFerry } from '@/routes/admin/aircraft/ferry'
import {
  complete,
  deleteMethod as destroy,
  edit,
  publish,
} from '@/routes/admin/mission'
import { job as deleteJob } from '@/routes/admin/mission/delete'
import { inject } from '@/routes/admin/mission/job'
import { recurring } from '@/routes/admin/mission/job/toggle'
import { upload as bulkUpload } from '@/routes/admin/mission/jobs/bulk'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * One mission: its details, its jobs (added one at a time or from a file)
 * and, for a hub mission, which hub aircraft are ferry flights and who
 * flies them. A draft is published to put its jobs into contracts.
 */
const props = defineProps<{
  mission: {
    id: number
    name: string
    description: string
    allowPrivate: boolean
    published: boolean
    completed: boolean
    completedAt: string | null
    hub: { identifier: string; name: string } | null
  }
  jobs: MissionJob[]
  hubAircraft: HubAircraft[]
  hubSuppliesCost: number
  otherMissionLive: boolean
  bulkUploadResults: BulkUploadResults | null
}>()

const m = props.mission
const status = computed(() =>
  m.completed ? 'completed' : m.published ? 'live' : 'draft'
)
const live = computed(() => status.value === 'live')

const form = useForm({
  name: m.name,
  description: m.description,
  allow_private: m.allowPrivate,
})
function save() {
  form.post(edit.url(m.id), { preserveScroll: true })
}

const keep = { preserveScroll: true }
function publishMission() {
  const cost = m.hub
    ? ` The company pays ${money(props.hubSuppliesCost)} for hub supplies and ${m.hub.identifier} becomes a hub being built.`
    : ''
  if (
    window.confirm(
      `Publish ${m.name}? Its ${props.jobs.length} jobs go into contracts.${cost}`
    )
  )
    router.post(publish.url(m.id), {}, keep)
}
function completeMission() {
  const hub = m.hub ? ` ${m.hub.identifier} opens as a hub.` : ''
  if (
    window.confirm(
      `Complete ${m.name}? Pilots who flew its jobs get a bonus of half each contract's value, paid by the company.${hub} This can't be undone.`
    )
  )
    router.post(complete.url(m.id), {}, keep)
}
function remove() {
  if (window.confirm(`Delete ${m.name}? This can't be undone.`))
    router.delete(destroy.url(m.id))
}

function removeJob(j: MissionJob) {
  if (window.confirm(`Remove the ${j.from} → ${j.to} job?`))
    router.delete(deleteJob.url(j.id), keep)
}

// Ferry assignments are edited row by row and saved per aircraft.
const ferry = reactive(
  Object.fromEntries(
    props.hubAircraft.map((a) => [
      a.id,
      { isFerry: a.isFerry, pilot: pilotId(a.ferryUserId) },
    ])
  )
)
const ferryErrors = ref<Record<number, string>>({})
function ferryChanged(a: HubAircraft) {
  const f = ferry[a.id]
  return (
    f.isFerry !== a.isFerry ||
    (f.isFerry && userIdFromPilotId(f.pilot) !== a.ferryUserId)
  )
}
function saveFerry(a: HubAircraft) {
  const f = ferry[a.id]
  const userId = f.pilot.trim() ? userIdFromPilotId(f.pilot) : null
  if (f.isFerry && f.pilot.trim() && userId === null) {
    ferryErrors.value = {
      ...ferryErrors.value,
      [a.id]: 'Enter a pilot ID like BDV0042.',
    }
    return
  }
  router.post(
    updateFerry.url(a.id),
    { is_ferry: f.isFerry, ferry_user_id: f.isFerry ? userId : null },
    {
      ...keep,
      onSuccess: () => {
        ferryErrors.value = Object.fromEntries(
          Object.entries(ferryErrors.value).filter(
            ([id]) => Number(id) !== a.id
          )
        )
      },
      onError: (errors) => {
        ferryErrors.value = {
          ...ferryErrors.value,
          [a.id]: Object.values(errors)[0] ?? 'Could not save.',
        }
      },
    }
  )
}

const jobOpen = ref(false)
const bulkOpen = ref(false)
const injectUploaded = ref(true)

const card = 'rounded-2xl border bg-card p-5 shadow-card'
const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
const textarea =
  'w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30'
</script>

<template>
  <Head :title="m.name" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      :title="m.name"
      :description="
        [
          missionStatus[status].label,
          m.hub ? `builds a hub at ${m.hub.identifier} (${m.hub.name})` : null,
          m.completedAt ? `completed ${dayMonth(m.completedAt)}` : null,
        ]
          .filter(Boolean)
          .join(' · ')
      "
    >
      <Button variant="outline" as-child>
        <Link :href="missionsPage()">
          <ArrowLeft aria-hidden="true" /> All missions
        </Link>
      </Button>
      <Button
        v-if="status === 'draft'"
        :disabled="otherMissionLive || jobs.length === 0"
        :title="
          otherMissionLive
            ? 'Another mission is live'
            : jobs.length === 0
              ? 'Add jobs first'
              : undefined
        "
        @click="publishMission"
        >Publish</Button
      >
      <Button v-if="live" @click="completeMission">Complete mission</Button>
    </AdminHeader>

    <p
      v-if="status === 'draft' && otherMissionLive"
      class="rounded-lg bg-warn-soft px-4 py-2.5 text-sm text-warn"
    >
      Another mission is live. Complete it before publishing this one.
    </p>

    <form
      :class="[card, 'max-w-4xl space-y-4']"
      novalidate
      @submit.prevent="save"
    >
      <FormField
        id="name"
        v-slot="field"
        label="Name"
        :error="form.errors.name"
      >
        <Input
          :id="field.id"
          v-model="form.name"
          maxlength="255"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <FormField
        id="description"
        v-slot="field"
        label="Description"
        hint="Shown to pilots on the Community jobs page."
        :error="form.errors.description"
      >
        <textarea
          :id="field.id"
          v-model="form.description"
          rows="5"
          :class="textarea"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <div class="flex items-center gap-3">
        <Switch id="allow_private" v-model="form.allow_private" />
        <Label for="allow_private" class="font-normal"
          >Pilots can fly its jobs in their own aircraft</Label
        >
      </div>
      <div class="flex flex-wrap items-center gap-2 border-t pt-4">
        <Button type="submit" :disabled="form.processing || !form.isDirty"
          >Save changes</Button
        >
        <Button
          v-if="status === 'draft'"
          type="button"
          variant="outline"
          class="ml-auto border-danger text-danger hover:text-danger"
          @click="remove"
          >Delete mission</Button
        >
      </div>
    </form>

    <section :class="[card, 'p-0']">
      <div
        class="flex flex-wrap items-center justify-between gap-2 px-5 pt-4 pb-3"
      >
        <div>
          <h2 class="text-sm font-bold">Jobs</h2>
          <p class="text-[13px] text-muted-foreground">
            {{ count(jobs.length) }}
            {{ jobs.length === 1 ? 'job' : 'jobs' }}.
            {{
              live
                ? 'New jobs can go into contracts straight away.'
                : status === 'draft'
                  ? 'They go into contracts when the mission is published.'
                  : ''
            }}
          </p>
        </div>
        <div v-if="!m.completed" class="flex gap-2">
          <Button size="sm" variant="outline" @click="bulkOpen = true"
            >Bulk upload</Button
          >
          <Button size="sm" variant="outline" @click="jobOpen = true"
            >Add job</Button
          >
        </div>
      </div>
      <div class="overflow-x-auto border-t">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Route</th>
              <th :class="th">Load</th>
              <th :class="[th, 'hidden text-right sm:table-cell']">Amount</th>
              <th :class="[th, 'hidden md:table-cell']">Delivered</th>
              <th :class="th">Recurring</th>
              <th :class="th"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-if="jobs.length === 0">
              <td :class="[td, 'text-muted-foreground']" colspan="6">
                No jobs yet.
              </td>
            </tr>
            <tr v-for="j in jobs" :key="j.id">
              <td :class="[td, 'font-mono whitespace-nowrap']">
                {{ j.from ?? '?' }} → {{ j.to ?? '?' }}
              </td>
              <td :class="td">
                {{ j.cargo }}
                <span class="text-xs text-muted-foreground">
                  · {{ j.kind === 'cargo' ? 'cargo' : 'passengers' }}</span
                >
              </td>
              <td
                :class="[
                  td,
                  'hidden text-right font-mono whitespace-nowrap sm:table-cell',
                ]"
              >
                {{ j.kind === 'cargo' ? lb(j.qty) : `${count(j.qty)} pax` }}
              </td>
              <td :class="[td, 'hidden md:table-cell']">
                <div class="flex items-center gap-2">
                  <div
                    class="h-1.5 w-20 overflow-hidden rounded-full bg-sunken"
                    role="img"
                    :aria-label="`${delivered(j)}% delivered`"
                  >
                    <div
                      class="h-full rounded-full bg-good"
                      :style="{ width: `${delivered(j)}%` }"
                    />
                  </div>
                  <span class="font-mono text-xs">{{ delivered(j) }}%</span>
                </div>
              </td>
              <td :class="td">
                <Switch
                  :model-value="j.recurring"
                  :disabled="m.completed"
                  :aria-label="`Recurring: ${j.from} to ${j.to}`"
                  @update:model-value="
                    router.post(recurring.url(j.id), {}, keep)
                  "
                />
              </td>
              <td :class="[td, 'w-0 text-right whitespace-nowrap']">
                <Button
                  v-if="live"
                  size="sm"
                  variant="ghost"
                  @click="router.post(inject.url(j.id), {}, keep)"
                  >Add to contracts</Button
                >
                <Button
                  v-if="!m.completed"
                  size="sm"
                  variant="ghost"
                  class="text-danger hover:text-danger"
                  @click="removeJob(j)"
                  >Remove</Button
                >
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="m.hub" :class="[card, 'p-0']">
      <div class="px-5 pt-4 pb-3">
        <h2 class="text-sm font-bold">
          Ferry flights to {{ m.hub.identifier }}
        </h2>
        <p class="text-[13px] text-muted-foreground">
          Company aircraft based at the new hub. A ferry flight can be set aside
          for one pilot; leave the pilot empty for anyone.
        </p>
      </div>
      <div class="overflow-x-auto border-t">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Aircraft</th>
              <th :class="[th, 'hidden sm:table-cell']">Now at</th>
              <th :class="th">Ferry</th>
              <th :class="th">Pilot</th>
              <th :class="th"><span class="sr-only">Save</span></th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-if="hubAircraft.length === 0">
              <td :class="[td, 'text-muted-foreground']" colspan="5">
                No company aircraft are based here yet.
              </td>
            </tr>
            <tr v-for="a in hubAircraft" :key="a.id">
              <td :class="td">
                <span class="font-mono font-semibold">{{
                  a.registration
                }}</span>
                <span class="text-xs text-muted-foreground">
                  · {{ a.type }}</span
                >
              </td>
              <td :class="[td, 'hidden font-mono sm:table-cell']">
                {{ a.location ?? '—' }}
              </td>
              <td :class="td">
                <Switch
                  v-model="ferry[a.id].isFerry"
                  :aria-label="`Ferry flight: ${a.registration}`"
                />
              </td>
              <td :class="td">
                <Input
                  v-model="ferry[a.id].pilot"
                  :disabled="!ferry[a.id].isFerry"
                  placeholder="Anyone"
                  class="h-8 w-32 font-mono uppercase"
                  :aria-label="`Ferry pilot for ${a.registration}`"
                  :aria-invalid="!!ferryErrors[a.id]"
                />
                <p v-if="ferryErrors[a.id]" class="mt-1 text-xs text-danger">
                  {{ ferryErrors[a.id] }}
                </p>
              </td>
              <td :class="[td, 'w-0 text-right']">
                <Button
                  size="sm"
                  variant="outline"
                  :disabled="!ferryChanged(a)"
                  @click="saveFerry(a)"
                  >Save<span class="sr-only">
                    {{ a.registration }}</span
                  ></Button
                >
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <MissionJobSheet v-model:open="jobOpen" :mission-id="m.id" :live="live" />
    <BulkUploadSheet
      v-model:open="bulkOpen"
      title="Bulk upload jobs"
      noun="jobs"
      :url="bulkUpload.url(m.id)"
      :columns="jobCsvColumns"
      :results="bulkUploadResults"
      :extra="{ inject_immediately: live && injectUploaded }"
    >
      <p class="text-[13px] text-muted-foreground">
        cargo_type is 1 for cargo or 2 for passengers; is_recurring is true or
        false.
      </p>
      <div v-if="live" class="flex items-center gap-3">
        <Switch id="inject-uploaded" v-model="injectUploaded" />
        <Label for="inject-uploaded" class="font-normal"
          >Add them to contracts now</Label
        >
      </div>
    </BulkUploadSheet>
  </div>
</template>

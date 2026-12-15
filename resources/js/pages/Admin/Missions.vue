<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSheet from '@/components/admin/AdminSheet.vue'
import { type MissionStatus, missionStatus } from '@/components/admin/missions'
import FormField from '@/components/forms/FormField.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { dayMonth } from '@/lib/format'
import { create, details } from '@/routes/admin/mission'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Community missions: one is live at a time. A hub mission builds a new
 * hub; publishing it starts the build and completing it opens the hub.
 */
defineProps<{
  missions: {
    id: number
    name: string
    hub: string | null
    jobs: number
    status: MissionStatus
    createdAt: string | null
    completedAt: string | null
  }[]
}>()

const newOpen = ref(false)
const form = useForm({ name: '', is_hub_event: false, hub_airport_icao: '' })
function createMission() {
  form
    .transform((d) => ({
      ...d,
      hub_airport_icao: d.is_hub_event
        ? d.hub_airport_icao.trim().toUpperCase()
        : null,
    }))
    .post(create.url())
}

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Missions" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      title="Missions"
      description="Community jobs everyone works on together. One mission is live at a time."
    >
      <Button @click="newOpen = true">New mission</Button>
    </AdminHeader>

    <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Mission</th>
            <th :class="[th, 'hidden sm:table-cell']">Hub</th>
            <th :class="[th, 'text-right']">Jobs</th>
            <th :class="th">Status</th>
            <th :class="[th, 'hidden md:table-cell']">Created / completed</th>
            <th :class="th"><span class="sr-only">Open</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="missions.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="6">
              No missions yet.
            </td>
          </tr>
          <tr
            v-for="m in missions"
            :key="m.id"
            class="transition-colors hover:bg-sunken"
          >
            <td :class="[td, 'font-medium']">{{ m.name }}</td>
            <td :class="[td, 'hidden font-mono sm:table-cell']">
              {{ m.hub ?? '—' }}
            </td>
            <td
              :class="[
                td,
                'text-right font-mono',
                m.jobs === 0 && m.status === 'draft' && 'text-warn',
              ]"
            >
              {{ m.jobs }}
            </td>
            <td :class="td">
              <Badge
                :class="['border-transparent', missionStatus[m.status].badge]"
                >{{ missionStatus[m.status].label }}</Badge
              >
            </td>
            <td :class="[td, 'hidden text-muted-foreground md:table-cell']">
              {{ m.createdAt ? dayMonth(m.createdAt) : '—' }}
              <template v-if="m.completedAt">
                → {{ dayMonth(m.completedAt) }}</template
              >
            </td>
            <td :class="[td, 'w-0 text-right']">
              <Button variant="outline" size="sm" as-child>
                <Link :href="details(m.id)"
                  >Open<span class="sr-only"> {{ m.name }}</span></Link
                >
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <AdminSheet
      v-model:open="newOpen"
      title="New mission"
      description="It starts as a draft. Add its jobs next."
    >
      <form
        id="new-mission"
        class="space-y-4"
        novalidate
        @submit.prevent="createMission"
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
        <div class="flex items-center gap-3">
          <Switch id="is_hub_event" v-model="form.is_hub_event" />
          <Label for="is_hub_event" class="font-normal">Builds a new hub</Label>
        </div>
        <FormField
          v-if="form.is_hub_event"
          id="hub_airport_icao"
          v-slot="field"
          label="Hub airport"
          hint="ICAO of a standard airport that isn't a hub yet. Supply jobs are generated for it."
          :error="form.errors.hub_airport_icao"
        >
          <Input
            :id="field.id"
            v-model="form.hub_airport_icao"
            class="font-mono uppercase"
            maxlength="8"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
      </form>
      <template #footer>
        <Button type="submit" form="new-mission" :disabled="form.processing"
          >Create draft</Button
        >
        <Button variant="outline" @click="newOpen = false">Cancel</Button>
      </template>
    </AdminSheet>
  </div>
</template>

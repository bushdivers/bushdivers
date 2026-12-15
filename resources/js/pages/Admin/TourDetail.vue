<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft } from '@lucide/vue'
import { ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import FormField from '@/components/forms/FormField.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import { tours as toursPage } from '@/routes/admin'
import { deleteMethod as destroy, edit, publish } from '@/routes/admin/tours'
import {
  checkpoint as addCheckpoint,
  fleet as addFleet,
} from '@/routes/admin/tours/add'
import { fleet as removeFleet } from '@/routes/admin/tours/remove'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * One tour: its details, its checkpoints in order (leg N flies to
 * checkpoint N) and the aircraft types allowed (pilots can't fly it with
 * any other, so a tour needs at least one). A draft
 * needs two checkpoints to be published; the start is fixed after that.
 */
const props = defineProps<{
  tour: {
    id: number
    title: string
    description: string
    start: string | null
    startName: string | null
    region: string | null
    difficulty: string | null
    tags: string[]
    published: boolean
    pilots: number
    checkpoints: {
      id: number
      section: number
      identifier: string | null
      name: string | null
    }[]
    aircraft: { fleetId: number; type: string; name: string }[]
  }
  fleet: { id: number; type: string; name: string }[]
  difficulties: string[]
}>()

const t = props.tour
const form = useForm({
  title: t.title,
  description: t.description,
  start: t.start ?? '',
  region: t.region ?? '',
  difficulty: t.difficulty ?? '',
  tags: t.tags.join(', '),
})
function save() {
  form
    .transform((d) => ({ ...d, start: d.start.trim().toUpperCase() }))
    .post(edit.url(t.id), { preserveScroll: true })
}

const checkpoint = ref('')
function addStop() {
  const code = checkpoint.value.trim().toUpperCase()
  if (!code) return
  router.post(
    addCheckpoint.url(t.id),
    { checkpoint: code, tour: t.id },
    { preserveScroll: true, onSuccess: () => (checkpoint.value = '') }
  )
}

const fleetId = ref<number | null>(null)
function addType() {
  if (!fleetId.value) return
  router.post(
    addFleet.url(t.id),
    { fleet: fleetId.value, tour: t.id },
    { preserveScroll: true, onSuccess: () => (fleetId.value = null) }
  )
}
function removeType(id: number) {
  router.delete(removeFleet.url({ tour: t.id, fleet: id }), {
    preserveScroll: true,
  })
}

function publishTour() {
  const noTypes = t.aircraft.length
    ? ''
    : ' No aircraft types are set yet, so nobody can fly it.'
  if (
    window.confirm(
      `Publish ${t.title}? Pilots can join it straight away.${noTypes}`
    )
  )
    router.post(publish.url(t.id), {}, { preserveScroll: true })
}
function remove() {
  const joined = t.pilots
    ? ` ${t.pilots} ${t.pilots === 1 ? 'pilot has' : 'pilots have'} joined it.`
    : ''
  if (window.confirm(`Delete ${t.title}?${joined} This can't be undone.`))
    router.delete(destroy.url(t.id))
}

const card = 'rounded-2xl border bg-card p-5 shadow-card'
const textarea =
  'w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30'
</script>

<template>
  <Head :title="t.title" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      :title="t.title"
      :description="
        t.published
          ? `Published · ${count(t.pilots)} ${t.pilots === 1 ? 'pilot has' : 'pilots have'} joined`
          : 'Draft · not shown to pilots yet'
      "
    >
      <Button variant="outline" as-child>
        <Link :href="toursPage()">
          <ArrowLeft aria-hidden="true" /> All tours
        </Link>
      </Button>
      <Button
        v-if="!t.published"
        :disabled="t.checkpoints.length < 2"
        :title="
          t.checkpoints.length < 2 ? 'Needs at least 2 checkpoints' : undefined
        "
        @click="publishTour"
        >Publish</Button
      >
    </AdminHeader>

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
      <form :class="[card, 'space-y-4']" novalidate @submit.prevent="save">
        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="title"
            v-slot="field"
            label="Title"
            :error="form.errors.title"
          >
            <Input
              :id="field.id"
              v-model="form.title"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="start"
            v-slot="field"
            label="Starts at"
            :hint="
              t.published
                ? `${t.startName ?? ''} · fixed once published`
                : (t.startName ?? undefined)
            "
            :error="form.errors.start"
          >
            <Input
              :id="field.id"
              v-model="form.start"
              class="font-mono uppercase"
              maxlength="8"
              :disabled="t.published"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="region"
            v-slot="field"
            label="Region"
            hint="e.g. Papua New Guinea"
            :error="form.errors.region"
          >
            <Input
              :id="field.id"
              v-model="form.region"
              maxlength="60"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="difficulty"
            v-slot="field"
            label="Difficulty"
            :error="form.errors.difficulty"
          >
            <Select v-model="form.difficulty">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              >
                <SelectValue placeholder="Not set" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="d in difficulties" :key="d" :value="d">
                  {{ d }}
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>
        </div>
        <FormField
          id="tags"
          v-slot="field"
          label="Tags"
          hint="Separated by commas, e.g. STOL strips, Floats OK"
          :error="form.errors.tags"
        >
          <Input
            :id="field.id"
            v-model="form.tags"
            maxlength="255"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <FormField
          id="description"
          v-slot="field"
          label="Description"
          :error="form.errors.description"
        >
          <textarea
            :id="field.id"
            v-model="form.description"
            rows="8"
            maxlength="5000"
            :class="textarea"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <div class="flex flex-wrap items-center gap-2 border-t pt-4">
          <Button type="submit" :disabled="form.processing || !form.isDirty"
            >Save changes</Button
          >
          <Button
            type="button"
            variant="outline"
            class="ml-auto border-danger text-danger hover:text-danger"
            @click="remove"
            >Delete tour</Button
          >
        </div>
      </form>

      <div class="space-y-4">
        <section :class="card">
          <h2 class="text-sm font-bold">Checkpoints</h2>
          <p class="mb-3 text-[13px] text-muted-foreground">
            Leg 1 flies from {{ t.start ?? 'the start' }} to checkpoint 1, and
            so on. Checkpoints can't be removed or reordered.
          </p>
          <ol
            v-if="t.checkpoints.length"
            class="mb-3 max-h-96 divide-y overflow-y-auto pr-1 text-sm"
          >
            <li
              v-for="c in t.checkpoints"
              :key="c.id"
              class="flex items-baseline gap-3 py-1.5"
            >
              <span
                class="w-5 text-right font-mono text-xs text-muted-foreground"
                >{{ c.section }}</span
              >
              <span class="font-mono font-semibold">{{
                c.identifier ?? '?'
              }}</span>
              <span class="truncate text-muted-foreground">{{ c.name }}</span>
            </li>
          </ol>
          <p
            v-if="!t.published && t.checkpoints.length < 2"
            class="mb-3 rounded-lg bg-warn-soft px-3 py-2 text-[13px] text-warn"
          >
            Add at least {{ 2 - t.checkpoints.length }} more to publish.
          </p>
          <form class="flex gap-2" novalidate @submit.prevent="addStop">
            <Input
              v-model="checkpoint"
              aria-label="Checkpoint ICAO"
              placeholder="ICAO"
              class="font-mono uppercase"
              maxlength="8"
            />
            <Button
              type="submit"
              variant="outline"
              :disabled="!checkpoint.trim()"
              >Add</Button
            >
          </form>
        </section>

        <section :class="card">
          <h2 class="text-sm font-bold">Aircraft types</h2>
          <p
            :class="[
              'mb-3 text-[13px]',
              t.aircraft.length
                ? 'text-muted-foreground'
                : 'rounded-lg bg-warn-soft px-3 py-2 text-warn',
            ]"
          >
            {{
              t.aircraft.length
                ? 'Pilots can fly the tour in these types only.'
                : 'None yet. Pilots can’t fly the tour until a type is added.'
            }}
          </p>
          <ul v-if="t.aircraft.length" class="mb-3 flex flex-wrap gap-1.5">
            <li v-for="a in t.aircraft" :key="a.fleetId">
              <Badge variant="outline" class="gap-1 py-1 pr-1 pl-2">
                <span class="font-mono">{{ a.type }}</span>
                <span class="text-muted-foreground">{{ a.name }}</span>
                <button
                  type="button"
                  class="ml-1 rounded px-1 text-muted-foreground hover:bg-sunken hover:text-danger"
                  :aria-label="`Remove ${a.name}`"
                  @click="removeType(a.fleetId)"
                >
                  ×
                </button>
              </Badge>
            </li>
          </ul>
          <form class="flex gap-2" novalidate @submit.prevent="addType">
            <Select v-model="fleetId">
              <SelectTrigger
                class="w-full min-w-0"
                aria-label="Aircraft type to add"
              >
                <SelectValue placeholder="Pick a type" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="f in fleet" :key="f.id" :value="f.id">
                  <span class="font-mono">{{ f.type }}</span> · {{ f.name }}
                </SelectItem>
              </SelectContent>
            </Select>
            <Button type="submit" variant="outline" :disabled="!fleetId"
              >Add</Button
            >
          </form>
        </section>
      </div>
    </div>
  </div>
</template>

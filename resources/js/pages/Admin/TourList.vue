<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import AdminSheet from '@/components/admin/AdminSheet.vue'
import FormField from '@/components/forms/FormField.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import { create, details } from '@/routes/admin/tours'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Every tour, drafts first. A new tour starts as a draft with a title,
 * description and start; checkpoints and aircraft are added on its page.
 */
const props = defineProps<{
  tours: {
    id: number
    title: string
    start: string | null
    region: string | null
    difficulty: string | null
    legs: number
    aircraftTypes: number
    pilots: number
    completed: number
    published: boolean
  }[]
}>()

const search = ref('')
const shown = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.tours.filter(
    (t) =>
      !q ||
      [t.title, t.start ?? '', t.region ?? ''].some((s) =>
        s.toLowerCase().includes(q)
      )
  )
})

const newOpen = ref(false)
const form = useForm({ title: '', description: '', start: '' })
function createTour() {
  form
    .transform((d) => ({ ...d, start: d.start.trim().toUpperCase() }))
    .post(create.url())
}

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Tours" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      title="Tours"
      description="Multi-leg routes pilots fly in their own or rented aircraft. Drafts aren't shown to pilots until published."
    >
      <Button @click="newOpen = true">New tour</Button>
    </AdminHeader>

    <div class="flex justify-end">
      <AdminSearch
        v-model="search"
        label="Search tours"
        placeholder="Title, start or region"
      />
    </div>

    <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Tour</th>
            <th :class="[th, 'hidden md:table-cell']">Start</th>
            <th :class="[th, 'hidden lg:table-cell']">Region · difficulty</th>
            <th :class="[th, 'text-right']">Legs</th>
            <th :class="[th, 'hidden text-right sm:table-cell']">
              Aircraft types
            </th>
            <th :class="[th, 'hidden text-right md:table-cell']">
              Pilots · finished
            </th>
            <th :class="th">Status</th>
            <th :class="th"><span class="sr-only">Open</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="shown.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="8">
              {{ tours.length ? 'No tours match.' : 'No tours yet.' }}
            </td>
          </tr>
          <tr
            v-for="t in shown"
            :key="t.id"
            class="transition-colors hover:bg-sunken"
          >
            <td :class="[td, 'font-medium']">{{ t.title }}</td>
            <td :class="[td, 'hidden font-mono md:table-cell']">
              {{ t.start ?? '—' }}
            </td>
            <td :class="[td, 'hidden lg:table-cell']">
              {{ [t.region, t.difficulty].filter(Boolean).join(' · ') || '—' }}
            </td>
            <td
              :class="[
                td,
                'text-right font-mono',
                t.legs < 2 && !t.published && 'text-warn',
              ]"
            >
              {{ t.legs }}
            </td>
            <td
              :class="[
                td,
                'hidden text-right font-mono sm:table-cell',
                t.aircraftTypes === 0 && 'text-warn',
              ]"
            >
              {{ t.aircraftTypes }}
            </td>
            <td :class="[td, 'hidden text-right font-mono md:table-cell']">
              {{ count(t.pilots) }} · {{ count(t.completed) }}
            </td>
            <td :class="td">
              <Badge
                :class="[
                  'border-transparent',
                  t.published
                    ? 'bg-good-soft text-good'
                    : 'bg-sunken text-foreground-2',
                ]"
                >{{ t.published ? 'Published' : 'Draft' }}</Badge
              >
            </td>
            <td :class="[td, 'w-0 text-right']">
              <Button variant="outline" size="sm" as-child>
                <Link :href="details(t.id)"
                  >Open<span class="sr-only"> {{ t.title }}</span></Link
                >
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <AdminSheet
      v-model:open="newOpen"
      title="New tour"
      description="It starts as a draft. Add checkpoints and aircraft next."
    >
      <form
        id="new-tour"
        class="space-y-4"
        novalidate
        @submit.prevent="createTour"
      >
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
          hint="ICAO of the first airport."
          :error="form.errors.start"
        >
          <Input
            :id="field.id"
            v-model="form.start"
            class="font-mono uppercase"
            maxlength="8"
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
            rows="6"
            maxlength="5000"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
            class="w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30"
          />
        </FormField>
      </form>
      <template #footer>
        <Button type="submit" form="new-tour" :disabled="form.processing"
          >Create draft</Button
        >
        <Button variant="outline" @click="newOpen = false">Cancel</Button>
      </template>
    </AdminSheet>
  </div>
</template>

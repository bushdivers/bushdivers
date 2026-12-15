<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import AdminSearch from '@/components/admin/AdminSearch.vue'
import AdminSheet from '@/components/admin/AdminSheet.vue'
import FormField from '@/components/forms/FormField.vue'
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
import { Input } from '@/components/ui/input'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count } from '@/lib/format'
import {
  deleteMethod as destroy,
  store,
  update,
} from '@/routes/admin/cargo-types'

defineOptions({ layout: [AppLayout, AdminLayout] })

type Kind = 'cargo' | 'passenger'

interface CargoTypeRow {
  id: number
  name: string
  kind: Kind
  minSplit: number
  openContracts: number
}

/**
 * What contracts can carry. Filtering is on the page (there are a few dozen
 * types). A row opens the edit panel; the kind is fixed once created.
 */
const props = defineProps<{ cargoTypes: CargoTypeRow[] }>()

const kindFilter = ref<'all' | Kind>('all')
const search = ref('')
const shown = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.cargoTypes.filter(
    (c) =>
      (kindFilter.value === 'all' || c.kind === kindFilter.value) &&
      (!q || c.name.toLowerCase().includes(q))
  )
})
const counts = computed(() => ({
  all: props.cargoTypes.length,
  cargo: props.cargoTypes.filter((c) => c.kind === 'cargo').length,
  passenger: props.cargoTypes.filter((c) => c.kind === 'passenger').length,
}))

// `null` closed, 0 new, otherwise the id being edited.
const editing = ref<number | null>(null)
const current = computed(
  () => props.cargoTypes.find((c) => c.id === editing.value) ?? null
)
const sheetOpen = computed({
  get: () => editing.value !== null,
  set: (open) => {
    if (!open) editing.value = null
  },
})

const form = useForm({ text: '', type: 1 as 1 | 2, min_cargo_split: 1 })
const kind = computed<Kind>({
  get: () => (form.type === 1 ? 'cargo' : 'passenger'),
  set: (k) => (form.type = k === 'cargo' ? 1 : 2),
})

function open(row: CargoTypeRow | null) {
  form.clearErrors()
  form.text = row?.name ?? ''
  form.type = row?.kind === 'passenger' ? 2 : 1
  form.min_cargo_split = row?.minSplit ?? 1
  editing.value = row?.id ?? 0
}

const done = { preserveScroll: true, onSuccess: () => (editing.value = null) }
function save() {
  if (current.value) form.put(update.url(current.value.id), done)
  else form.post(store.url(), done)
}
const confirmDelete = ref(false)
function remove() {
  if (!current.value) return
  form.delete(destroy.url(current.value.id), {
    ...done,
    onFinish: () => (confirmDelete.value = false),
  })
}

const th =
  'px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2.5 align-middle'
</script>

<template>
  <Head title="Cargo types" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      title="Cargo types"
      description="What contracts can carry. Changes apply to new contracts; open ones stay as they are."
    >
      <Button @click="open(null)">New cargo type</Button>
    </AdminHeader>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <SegmentedControl
        v-model="kindFilter"
        label="Kind"
        :options="[
          { value: 'all', label: 'All', count: counts.all },
          { value: 'cargo', label: 'Cargo', count: counts.cargo },
          { value: 'passenger', label: 'Passengers', count: counts.passenger },
        ]"
      />
      <AdminSearch
        v-model="search"
        label="Search cargo types"
        placeholder="Search cargo types"
      />
    </div>

    <div class="overflow-x-auto rounded-2xl border bg-card shadow-card">
      <table class="w-full text-sm">
        <thead class="border-b bg-surface-2">
          <tr>
            <th :class="th">Name</th>
            <th :class="th">Kind</th>
            <th :class="[th, 'hidden sm:table-cell']">Splits into</th>
            <th :class="[th, 'text-right']">Open contracts</th>
            <th :class="th"><span class="sr-only">Edit</span></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <tr v-if="shown.length === 0">
            <td :class="[td, 'text-muted-foreground']" colspan="5">
              No cargo types match.
            </td>
          </tr>
          <tr
            v-for="c in shown"
            :key="c.id"
            :class="[
              'transition-colors hover:bg-sunken',
              c.id === editing && 'bg-primary-soft hover:bg-primary-soft',
            ]"
          >
            <td :class="[td, 'font-medium']">{{ c.name }}</td>
            <td :class="td">
              <Badge
                :class="[
                  'border-transparent',
                  c.kind === 'cargo'
                    ? 'bg-primary-soft text-primary-text'
                    : 'bg-info-soft text-info',
                ]"
                >{{ c.kind === 'cargo' ? 'Cargo' : 'Passenger' }}</Badge
              >
            </td>
            <td :class="[td, 'hidden font-mono sm:table-cell']">
              {{
                c.minSplit > 1
                  ? `${count(c.minSplit)} ${c.kind === 'cargo' ? 'lb' : 'pax'}`
                  : 'Any'
              }}
            </td>
            <td :class="[td, 'text-right font-mono']">
              {{ count(c.openContracts) }}
            </td>
            <td :class="[td, 'w-0 text-right']">
              <Button variant="outline" size="sm" @click="open(c)">
                Edit<span class="sr-only"> {{ c.name }}</span>
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="text-[13px] text-muted-foreground">
      {{ shown.length }} of {{ cargoTypes.length }} cargo types
    </p>

    <AdminSheet
      v-model:open="sheetOpen"
      :title="current ? `Edit ${current.name}` : 'New cargo type'"
      description="Used by the contract creator and the random contract generator."
    >
      <form
        id="cargo-type-form"
        class="space-y-4"
        novalidate
        @submit.prevent="save"
      >
        <FormField
          id="text"
          v-slot="field"
          label="Name"
          :error="form.errors.text"
        >
          <Input
            :id="field.id"
            v-model="form.text"
            maxlength="255"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <div v-if="!current" class="space-y-1.5">
          <p class="text-sm font-medium">Kind</p>
          <SegmentedControl
            v-model="kind"
            label="Kind"
            :options="[
              { value: 'cargo', label: 'Cargo' },
              { value: 'passenger', label: 'Passengers' },
            ]"
          />
        </div>
        <p v-else class="text-sm">
          <span class="text-muted-foreground">Kind:</span>
          {{ current.kind === 'cargo' ? 'Cargo' : 'Passengers' }}
          <span class="block text-xs text-muted-foreground"
            >Can't be changed once created.</span
          >
        </p>
        <FormField
          id="min_cargo_split"
          v-slot="field"
          :label="kind === 'cargo' ? 'Smallest load (lb)' : 'Smallest group'"
          hint="Pilots can split a contract, but not into loads smaller than this. 1 means any size."
          :error="form.errors.min_cargo_split"
        >
          <Input
            :id="field.id"
            v-model.number="form.min_cargo_split"
            type="number"
            min="1"
            class="font-mono"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
      </form>

      <template #footer>
        <Button
          type="submit"
          form="cargo-type-form"
          :disabled="form.processing"
        >
          {{ current ? 'Save changes' : 'Create cargo type' }}
        </Button>
        <Button variant="outline" @click="editing = null">Cancel</Button>
        <AlertDialog v-if="current" v-model:open="confirmDelete">
          <AlertDialogTrigger as-child>
            <Button
              variant="outline"
              class="ml-auto border-danger text-danger hover:text-danger"
              >Delete</Button
            >
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle>Delete {{ current.name }}?</AlertDialogTitle>
              <AlertDialogDescription>
                New contracts won't use it.
                {{
                  current.openContracts > 0
                    ? `The ${current.openContracts} open contracts carrying it stay as they are.`
                    : ''
                }}
              </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>Cancel</AlertDialogCancel>
              <Button
                variant="destructive"
                :disabled="form.processing"
                @click="remove"
                >Delete</Button
              >
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </template>
    </AdminSheet>
  </div>
</template>

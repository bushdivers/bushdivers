<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { store } from '@/routes/admin/fleet/livery'
import { update } from '@/routes/admin/upload'

import AdminSheet from './AdminSheet.vue'
import type { AdminLivery } from './fleet'
import SimCheckboxes from './SimCheckboxes.vue'

/**
 * Add a livery to an aircraft type (a file or a link), or edit one's name,
 * author and simulators. The file or link can't be changed afterwards.
 */
const props = defineProps<{ fleetId: number; livery: AdminLivery | null }>()
const open = defineModel<boolean>('open', { required: true })

const source = ref<'file' | 'url'>('url')
const fileInput = ref<HTMLInputElement | null>(null)
const form = useForm<{
  display_name: string
  author: string
  sim_type: string[]
  url: string
  uploaded_file: File | null
}>({ display_name: '', author: '', sim_type: [], url: '', uploaded_file: null })

watch(
  [open, () => props.livery],
  () => {
    form.clearErrors()
    form.display_name = props.livery?.name ?? ''
    form.author = props.livery?.author ?? ''
    form.sim_type = [...(props.livery?.sims ?? [])]
    form.url = ''
    form.uploaded_file = null
    if (fileInput.value) fileInput.value.value = ''
  },
  { immediate: true }
)

const done = { preserveScroll: true, onSuccess: () => (open.value = false) }
function save() {
  if (props.livery) {
    form
      .transform((d) => ({
        display_name: d.display_name,
        author: d.author,
        sim_type: d.sim_type,
      }))
      .post(update.url(props.livery.id), done)
  } else {
    form
      .transform((d) => ({
        display_name: d.display_name,
        author: d.author,
        sim_type: d.sim_type,
        ...(source.value === 'url'
          ? { url: d.url }
          : { uploaded_file: d.uploaded_file }),
      }))
      .post(store.url(props.fleetId), { ...done, forceFormData: true })
  }
}
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="livery ? 'Edit livery' : 'Add livery'"
    description="Liveries are listed on the aircraft's page for pilots to download."
  >
    <form id="livery-form" class="space-y-4" novalidate @submit.prevent="save">
      <template v-if="!livery">
        <SegmentedControl
          v-model="source"
          label="Source"
          :options="[
            { value: 'url', label: 'Link' },
            { value: 'file', label: 'File' },
          ]"
        />
        <FormField
          v-if="source === 'url'"
          id="livery-url"
          v-slot="field"
          label="Link"
          hint="Where pilots download it, e.g. flightsim.to."
          :error="form.errors.url"
        >
          <Input
            :id="field.id"
            v-model="form.url"
            type="url"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <FormField
          v-else
          id="livery-file"
          v-slot="field"
          label="File"
          hint="A zip, or a PNG or JPG."
          :error="form.errors.uploaded_file"
        >
          <input
            :id="field.id"
            ref="fileInput"
            type="file"
            accept=".zip,.png,.jpg,.jpeg"
            class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-card file:px-3 file:py-1.5 file:text-sm file:font-medium"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
            @change="
              form.uploaded_file =
                ($event.target as HTMLInputElement).files?.[0] ?? null
            "
          />
        </FormField>
      </template>
      <FormField
        id="livery-name"
        v-slot="field"
        label="Name"
        :hint="
          !livery && source === 'file'
            ? 'Leave empty to use the file name.'
            : undefined
        "
        :error="form.errors.display_name"
      >
        <Input
          :id="field.id"
          v-model="form.display_name"
          maxlength="255"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <FormField
        id="livery-author"
        v-slot="field"
        label="Author"
        :error="form.errors.author"
      >
        <Input
          :id="field.id"
          v-model="form.author"
          maxlength="255"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <SimCheckboxes
        id="livery-sim"
        v-model="form.sim_type"
        legend="Works in"
      />
    </form>
    <template #footer>
      <Button type="submit" form="livery-form" :disabled="form.processing">
        {{ livery ? 'Save livery' : 'Add livery' }}
      </Button>
      <Button variant="outline" @click="open = false">Cancel</Button>
    </template>
  </AdminSheet>
</template>

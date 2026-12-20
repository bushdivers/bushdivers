<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { destroy, store, update } from '@/routes/admin/manufacturers'

import AdminSheet from './AdminSheet.vue'
import type { AdminManufacturer } from './fleet'

/**
 * Add or edit an aircraft maker: name and logo. One with aircraft types
 * can't be deleted.
 */
const props = defineProps<{ manufacturer: AdminManufacturer | null }>()
const open = defineModel<boolean>('open', { required: true })

const form = useForm<{ name: string; uploaded_file: File | null }>({
  name: props.manufacturer?.name ?? '',
  uploaded_file: null,
})
const fileInput = ref<HTMLInputElement | null>(null)
watch(
  () => props.manufacturer,
  (m) => {
    form.defaults({ name: m?.name ?? '', uploaded_file: null })
    form.reset()
    form.clearErrors()
    if (fileInput.value) fileInput.value.value = ''
  }
)

const done = { preserveScroll: true, onSuccess: () => (open.value = false) }
function save() {
  if (props.manufacturer) {
    // Files can't go in a PATCH body, so it's a POST that Laravel reads as PATCH.
    form
      .transform((d) => ({ ...d, _method: 'patch' }))
      .post(update.url(props.manufacturer.id), { ...done, forceFormData: true })
  } else {
    form.post(store.url(), { ...done, forceFormData: true })
  }
}
function remove() {
  if (props.manufacturer) form.delete(destroy.url(props.manufacturer.id), done)
}
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="manufacturer ? `Edit ${manufacturer.name}` : 'Add manufacturer'"
    :description="
      manufacturer
        ? `${manufacturer.types} aircraft ${manufacturer.types === 1 ? 'type' : 'types'}`
        : 'Aircraft types are listed under their maker.'
    "
  >
    <form
      id="manufacturer-form"
      class="space-y-4"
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
      <img
        v-if="manufacturer?.logoUrl"
        :src="manufacturer.logoUrl"
        alt=""
        class="h-12 w-auto rounded border bg-white p-1"
      />
      <FormField
        id="uploaded_file"
        v-slot="field"
        label="Logo"
        :hint="
          manufacturer?.logoUrl
            ? 'Leave empty to keep the current logo.'
            : 'PNG or JPG.'
        "
        :error="form.errors.uploaded_file"
      >
        <input
          :id="field.id"
          ref="fileInput"
          type="file"
          accept=".png,.jpg,.jpeg"
          class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-card file:px-3 file:py-1.5 file:text-sm file:font-medium"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
          @change="
            form.uploaded_file =
              ($event.target as HTMLInputElement).files?.[0] ?? null
          "
        />
      </FormField>
    </form>
    <template #footer>
      <Button
        type="submit"
        form="manufacturer-form"
        :disabled="form.processing"
      >
        {{ manufacturer ? 'Save changes' : 'Add manufacturer' }}
      </Button>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button
        v-if="manufacturer"
        variant="outline"
        class="ml-auto border-danger text-danger hover:text-danger"
        :disabled="form.processing || manufacturer.types > 0"
        :title="manufacturer.types > 0 ? 'In use by aircraft types' : undefined"
        @click="remove"
        >Delete</Button
      >
    </template>
  </AdminSheet>
</template>

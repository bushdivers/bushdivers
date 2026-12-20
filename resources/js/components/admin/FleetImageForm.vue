<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { upload } from '@/routes/admin/fleet'

import type { AdminFleetImage } from './fleet'

/**
 * One of an aircraft type's pictures (the flight image or the showroom
 * image): the current one, a new file and the photo credit.
 */
const props = defineProps<{
  fleetId: number
  kind: 'fleet' | 'marketplace'
  title: string
  image: AdminFleetImage
}>()

const id = `image-${props.kind}`
const fileInput = ref<HTMLInputElement | null>(null)
const form = useForm<{
  upload_type: string
  uploaded_file: File | null
  image_credit: string
  entity_id: number
  entity_type: string
}>({
  upload_type: props.kind,
  uploaded_file: null,
  image_credit: props.image.credit ?? '',
  entity_id: props.fleetId,
  entity_type: 'fleet',
})

function save() {
  form.post(upload.url(), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.uploaded_file = null
      if (fileInput.value) fileInput.value.value = ''
    },
  })
}
</script>

<template>
  <form class="space-y-2" novalidate @submit.prevent="save">
    <p class="text-sm font-semibold">{{ title }}</p>
    <a
      v-if="image.url"
      :href="image.url"
      target="_blank"
      rel="noopener"
      class="block overflow-hidden rounded-lg border"
    >
      <img :src="image.url" alt="" class="aspect-video w-full object-cover" />
    </a>
    <p
      v-else
      class="flex aspect-video items-center justify-center rounded-lg border border-dashed text-xs text-muted-foreground"
    >
      No picture yet
    </p>
    <input
      :id="`${id}-file`"
      ref="fileInput"
      type="file"
      accept=".png,.jpg,.jpeg"
      :aria-label="`New ${title.toLowerCase()}`"
      class="block w-full text-xs file:mr-2 file:rounded-md file:border file:bg-card file:px-2 file:py-1 file:text-xs file:font-medium"
      @change="
        form.uploaded_file =
          ($event.target as HTMLInputElement).files?.[0] ?? null
      "
    />
    <p v-if="form.errors.uploaded_file" class="text-sm text-danger">
      {{ form.errors.uploaded_file }}
    </p>
    <div class="space-y-1">
      <Label :for="`${id}-credit`" class="text-xs">Photo credit</Label>
      <Input
        :id="`${id}-credit`"
        v-model="form.image_credit"
        placeholder="e.g. Pilot BDV0000"
        class="h-8 text-sm"
      />
    </div>
    <Button
      type="submit"
      size="sm"
      variant="outline"
      :disabled="form.processing"
    >
      Save
    </Button>
  </form>
</template>

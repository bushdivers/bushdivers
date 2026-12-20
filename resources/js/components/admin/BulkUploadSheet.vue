<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { count } from '@/lib/format'

import AdminSheet from './AdminSheet.vue'
import type { BulkUploadResults } from './airports'

/**
 * Upload a CSV in two steps: check it (every row through the rules, nothing
 * saved), then upload it. The results come back as a page prop.
 */
const props = defineProps<{
  title: string
  /** What one row makes, plural, e.g. "airports". */
  noun: string
  url: string
  columns: string[]
  results: BulkUploadResults | null
  /** More fields to send with the file, set by the slot's controls. */
  extra?: Record<string, boolean>
}>()
const open = defineModel<boolean>('open', { required: true })

const form = useForm<{ file: File | null; check: boolean }>({
  file: null,
  check: true,
})
const fileInput = ref<HTMLInputElement | null>(null)
// Results only belong to the file still picked.
const ranFor = ref<File | null>(null)

function send(check: boolean) {
  form.check = check
  const file = form.file
  form
    .transform((d) => ({ ...d, ...props.extra }))
    .post(props.url, {
      forceFormData: true,
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        ranFor.value = file
        if (!check) {
          form.reset()
          if (fileInput.value) fileInput.value.value = ''
        }
      },
    })
}

const shown = computed(() =>
  props.results && (ranFor.value === form.file || !props.results.checked)
    ? props.results
    : null
)
const canUpload = computed(
  () =>
    !!form.file && shown.value?.checked === true && shown.value.successful > 0
)
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="title"
    :description="`Check the file first; nothing is saved until you upload it.`"
  >
    <div class="space-y-4">
      <FormField
        id="bulk-file"
        v-slot="field"
        label="CSV file"
        :error="form.errors.file"
      >
        <input
          :id="field.id"
          ref="fileInput"
          type="file"
          accept=".csv,.txt"
          class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-card file:px-3 file:py-1.5 file:text-sm file:font-medium"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
          @change="
            form.file = ($event.target as HTMLInputElement).files?.[0] ?? null
          "
        />
      </FormField>
      <slot />
      <details class="text-[13px] text-muted-foreground">
        <summary class="cursor-pointer font-medium text-foreground-2">
          Columns, with a header row
        </summary>
        <p class="mt-1 font-mono text-xs break-words">
          {{ columns.join(', ') }}
        </p>
      </details>

      <section v-if="shown" aria-live="polite" class="space-y-2">
        <p
          :class="[
            'rounded-lg px-3 py-2 text-sm',
            shown.errors.length
              ? 'bg-warn-soft text-warn'
              : 'bg-good-soft text-good',
          ]"
        >
          <template v-if="shown.checked">
            {{ count(shown.successful) }} of {{ count(shown.total_rows) }} rows
            are ready to upload<template v-if="shown.errors.length"
              >; {{ shown.errors.length }} have problems and will be
              skipped</template
            >.
          </template>
          <template v-else>
            Added {{ count(shown.successful) }} {{ noun
            }}<template v-if="shown.errors.length"
              >; {{ shown.errors.length }} rows skipped</template
            >.
          </template>
        </p>
        <ul
          v-if="shown.errors.length"
          class="max-h-72 divide-y overflow-y-auto rounded-lg border text-[13px]"
        >
          <li v-for="e in shown.errors" :key="e.row" class="px-3 py-2">
            <span class="font-mono font-semibold">Row {{ e.row }}</span>
            <span class="text-muted-foreground"> · {{ e.message }}</span>
          </li>
        </ul>
      </section>
    </div>
    <template #footer>
      <Button
        :variant="canUpload ? 'outline' : 'default'"
        :disabled="!form.file || form.processing"
        @click="send(true)"
        >Check file</Button
      >
      <Button v-if="canUpload" :disabled="form.processing" @click="send(false)"
        >Upload {{ count(shown!.successful) }} {{ noun }}</Button
      >
      <Button variant="outline" class="ml-auto" @click="open = false"
        >Close</Button
      >
    </template>
  </AdminSheet>
</template>

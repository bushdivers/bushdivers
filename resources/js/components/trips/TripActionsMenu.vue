<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3'
import { Ellipsis } from '@lucide/vue'
import { ref } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Input } from '@/components/ui/input'
import { unfinalise, update } from '@/routes/trips'

import DeleteTripDialog from './DeleteTripDialog.vue'
import type { TripStatus } from './trip'

/**
 * A trip's other actions on the trips list: rename it, set a planned trip
 * back to draft, or delete it.
 */
const props = defineProps<{
  trip: { id: number; name: string; status: TripStatus }
}>()

const toDraft = () =>
  router.delete(unfinalise.url(props.trip.id), { preserveScroll: true })

const open = ref<'rename' | 'delete' | null>(null)
const close = () => (open.value = null)

const nameForm = useForm({ name: props.trip.name })
function startRename() {
  nameForm.name = props.trip.name
  nameForm.clearErrors()
  open.value = 'rename'
}
const rename = () =>
  nameForm.patch(update.url(props.trip.id), {
    preserveScroll: true,
    onSuccess: close,
  })
</script>

<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <Button
        variant="ghost"
        size="icon-sm"
        :aria-label="`More for ${trip.name}`"
      >
        <Ellipsis aria-hidden="true" />
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="w-40">
      <DropdownMenuItem @select="startRename">Rename…</DropdownMenuItem>
      <DropdownMenuItem v-if="trip.status === 'planned'" @select="toDraft">
        Set back to draft
      </DropdownMenuItem>
      <DropdownMenuSeparator />
      <DropdownMenuItem class="text-danger" @select="open = 'delete'">
        Delete trip…
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>

  <AlertDialog
    :open="open === 'rename'"
    @update:open="(v: boolean) => !v && close()"
  >
    <AlertDialogContent>
      <form class="space-y-4" @submit.prevent="rename">
        <AlertDialogHeader>
          <AlertDialogTitle>Rename {{ trip.name }}</AlertDialogTitle>
        </AlertDialogHeader>
        <FormField
          id="trip-name"
          label="Trip name"
          :error="nameForm.errors.name"
        >
          <template #default="field">
            <Input
              :id="field.id"
              v-model="nameForm.name"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
              maxlength="60"
              required
            />
          </template>
        </FormField>
        <AlertDialogFooter>
          <AlertDialogCancel type="button">Cancel</AlertDialogCancel>
          <Button type="submit" :disabled="nameForm.processing">Save</Button>
        </AlertDialogFooter>
      </form>
    </AlertDialogContent>
  </AlertDialog>

  <DeleteTripDialog
    :open="open === 'delete'"
    :trip="trip"
    @update:open="(v: boolean) => !v && close()"
  />
</template>

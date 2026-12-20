<script setup lang="ts">
import { router } from '@inertiajs/vue3'

import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { destroy } from '@/routes/trips'

// Asks before deleting a trip. Opened by DeleteTripButton or a trip's menu.
const props = defineProps<{ trip: { id: number; name: string } }>()
const open = defineModel<boolean>('open', { required: true })

function remove() {
  router.delete(destroy.url(props.trip.id))
}
</script>

<template>
  <AlertDialog v-model:open="open">
    <AlertDialogContent>
      <AlertDialogHeader>
        <AlertDialogTitle>Delete {{ trip.name }}?</AlertDialogTitle>
        <AlertDialogDescription>
          The plan goes; its contracts stay in My contracts, still yours to fly.
          Legs already flown stay in your logbook.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep it</AlertDialogCancel>
        <AlertDialogAction
          class="bg-danger text-danger-foreground hover:bg-danger/90"
          @click="remove"
          >Delete trip</AlertDialogAction
        >
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

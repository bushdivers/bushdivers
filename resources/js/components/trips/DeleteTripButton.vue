<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { Trash2 } from '@lucide/vue'
import type { HTMLAttributes } from 'vue'

import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { destroy } from '@/routes/trips'

// Deleting a trip, confirmed first: on Load's footer and on Review.
const props = defineProps<{
  trip: { id: number; name: string }
  class?: HTMLAttributes['class']
}>()

function remove() {
  router.delete(destroy.url(props.trip.id))
}
</script>

<template>
  <AlertDialog>
    <AlertDialogTrigger as-child>
      <Button variant="ghost" :class="['text-danger', props.class]">
        <Trash2 aria-hidden="true" /> Delete trip
      </Button>
    </AlertDialogTrigger>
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
          class="bg-destructive text-white hover:bg-destructive/90"
          @click="remove"
          >Delete trip</AlertDialogAction
        >
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

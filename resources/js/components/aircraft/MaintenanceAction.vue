<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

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
import { money } from '@/lib/format'
import { maintenance } from '@/routes/aircraft'

/**
 * A maintenance button with its price, which asks before charging. The
 * server works out the price again when it's done.
 */
const props = defineProps<{
  aircraftId: number
  /** MaintenanceTypes on the server. */
  type: 1 | 2 | 3 | 4 | 5
  engineId?: number
  label: string
  /** What it does, for the confirm dialog. */
  description: string
  cost: number
  /** Who pays, for the confirm dialog. */
  payer: 'you' | 'the airline'
  disabled?: boolean
  size?: 'sm' | 'default'
}>()

const form = useForm({
  aircraft: props.aircraftId,
  type: props.type,
  engine: props.engineId ?? null,
})
const run = () => form.submit(maintenance(), { preserveScroll: true })
</script>

<template>
  <AlertDialog>
    <AlertDialogTrigger as-child>
      <Button
        variant="outline"
        :size="size ?? 'sm'"
        :disabled="disabled || form.processing"
      >
        {{ label }} ·
        <span class="font-mono">{{ money(cost) }}</span>
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent>
      <AlertDialogHeader>
        <AlertDialogTitle>{{ label }} for {{ money(cost) }}?</AlertDialogTitle>
        <AlertDialogDescription>
          {{ description }} It's charged to {{ payer }} straight away.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Not now</AlertDialogCancel>
        <AlertDialogAction @click="run">
          Pay {{ money(cost) }}
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

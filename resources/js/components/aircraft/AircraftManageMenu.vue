<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3'
import { ChevronDown } from '@lucide/vue'
import { ref } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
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
import { money } from '@/lib/format'
import { mine, relocate } from '@/routes/aircraft'
import { update as updateHub } from '@/routes/aircraft/hub'
import { sell } from '@/routes/marketplace'

/**
 * The owner's (or a fleet manager's) other actions on an aircraft: change
 * its home hub, relocate it (fleet managers, fleet aircraft) and sell it
 * (owners). Each opens a dialog that asks first.
 */
const props = defineProps<{
  aircraftId: number
  registration: string
  hub: string | null
  canRelocate: boolean
  /** What the marketplace pays today; null when the pilot can't sell. */
  salePrice: number | null
  busy: boolean
}>()

type Dialog = 'hub' | 'relocate' | 'sell' | null
const open = ref<Dialog>(null)
const close = () => (open.value = null)

const hubForm = useForm({ hub: props.hub ?? '' })
const saveHub = () =>
  hubForm.submit(updateHub(props.aircraftId), {
    preserveScroll: true,
    onSuccess: close,
  })

const relocateForm = useForm({ aircraft: props.aircraftId, dest: '' })
const saveRelocate = () =>
  relocateForm.submit(relocate(), { preserveScroll: true, onSuccess: close })

const sellForm = useForm({})
const confirmSell = () =>
  sellForm.submit(sell({ id: props.aircraftId, seller: 'user' }), {
    onSuccess: () => router.visit(mine()),
  })

const icaoInput =
  'font-mono uppercase placeholder:normal-case placeholder:font-sans'
</script>

<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <Button variant="outline" :disabled="busy">
        Manage <ChevronDown class="size-4" aria-hidden="true" />
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="w-48">
      <DropdownMenuItem @select="open = 'hub'">
        Change home hub…
      </DropdownMenuItem>
      <DropdownMenuItem v-if="canRelocate" @select="open = 'relocate'">
        Relocate…
      </DropdownMenuItem>
      <template v-if="salePrice !== null">
        <DropdownMenuSeparator />
        <DropdownMenuItem class="text-danger" @select="open = 'sell'">
          Sell aircraft…
        </DropdownMenuItem>
      </template>
    </DropdownMenuContent>
  </DropdownMenu>

  <AlertDialog
    :open="open === 'hub'"
    @update:open="(v: boolean) => !v && close()"
  >
    <AlertDialogContent>
      <form class="space-y-4" @submit.prevent="saveHub">
        <AlertDialogHeader>
          <AlertDialogTitle
            >Change {{ registration }}'s home hub</AlertDialogTitle
          >
          <AlertDialogDescription>
            The home hub is where it's based. It doesn't move the aircraft.
          </AlertDialogDescription>
        </AlertDialogHeader>
        <FormField id="hub" label="Home hub ICAO" :error="hubForm.errors.hub">
          <template #default="field">
            <Input
              :id="field.id"
              v-model="hubForm.hub"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
              :class="icaoInput"
              maxlength="4"
              autocomplete="off"
              required
            />
          </template>
        </FormField>
        <AlertDialogFooter>
          <AlertDialogCancel type="button">Cancel</AlertDialogCancel>
          <Button type="submit" :disabled="hubForm.processing">
            Save home hub
          </Button>
        </AlertDialogFooter>
      </form>
    </AlertDialogContent>
  </AlertDialog>

  <AlertDialog
    :open="open === 'relocate'"
    @update:open="(v: boolean) => !v && close()"
  >
    <AlertDialogContent>
      <form class="space-y-4" @submit.prevent="saveRelocate">
        <AlertDialogHeader>
          <AlertDialogTitle>Relocate {{ registration }}</AlertDialogTitle>
          <AlertDialogDescription>
            Moves this fleet aircraft to another airport straight away, without
            a flight. Only while it isn't booked or flying.
          </AlertDialogDescription>
        </AlertDialogHeader>
        <FormField id="dest" label="Destination ICAO">
          <template #default="field">
            <Input
              :id="field.id"
              v-model="relocateForm.dest"
              :class="icaoInput"
              maxlength="4"
              autocomplete="off"
              required
            />
          </template>
        </FormField>
        <AlertDialogFooter>
          <AlertDialogCancel type="button">Cancel</AlertDialogCancel>
          <Button type="submit" :disabled="relocateForm.processing">
            Relocate
          </Button>
        </AlertDialogFooter>
      </form>
    </AlertDialogContent>
  </AlertDialog>

  <AlertDialog
    v-if="salePrice !== null"
    :open="open === 'sell'"
    @update:open="(v: boolean) => !v && close()"
  >
    <AlertDialogContent>
      <AlertDialogHeader>
        <AlertDialogTitle
          >Sell {{ registration }} for {{ money(salePrice) }}?</AlertDialogTitle
        >
        <AlertDialogDescription>
          The marketplace buys it today and pays your balance. It goes up for
          sale and you can't fly it any more. This can't be undone.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep it</AlertDialogCancel>
        <Button
          class="bg-danger text-danger-foreground hover:bg-danger/90"
          :disabled="sellForm.processing"
          @click="confirmSell"
        >
          Sell for {{ money(salePrice) }}
        </Button>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

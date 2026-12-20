<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

import { conditionTone, toneText } from '@/components/aircraft/aircraft'
import { statuses } from '@/components/hq/hq'
import FormField from '@/components/forms/FormField.vue'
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
import { Button } from '@/components/ui/button'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { hours, money } from '@/lib/format'
import { update as updateHub } from '@/routes/aircraft/hub'
import { sell } from '@/routes/marketplace'

import AdminSheet from './AdminSheet.vue'
import type { AdminCompanyAircraft } from './fleet'

/**
 * A company aircraft: where it is and how it is, its home hub (fleet
 * managers), and selling it (the company is paid its sale price).
 */
const props = defineProps<{ aircraft: AdminCompanyAircraft; hubs: string[] }>()
const open = defineModel<boolean>('open', { required: true })

const page = usePage()
const canMove = computed(() => {
  const u = page.props.auth.user
  return !!u && (u.is_admin || u.user_roles.includes('fleet_manager'))
})

const form = useForm({ hub: props.aircraft.hub ?? '' })
watch(
  () => props.aircraft,
  (a) => {
    form.defaults({ hub: a.hub ?? '' })
    form.reset()
  }
)
function saveHub() {
  form.post(updateHub.url(props.aircraft.id), { preserveScroll: true })
}

const confirmSell = ref(false)
const selling = ref(false)
function sellAircraft() {
  router.post(
    sell.url({ id: props.aircraft.id, seller: 'admin' }),
    {},
    {
      preserveScroll: true,
      onStart: () => (selling.value = true),
      onFinish: () => {
        selling.value = false
        confirmSell.value = false
      },
      onSuccess: () => (open.value = false),
    }
  )
}
const canSell = computed(
  () =>
    props.aircraft.status === 'available' ||
    props.aircraft.status === 'maintenance'
)

const status = computed(() => statuses[props.aircraft.status])
const row = 'flex items-baseline justify-between gap-3 py-2 text-sm'
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="aircraft.registration"
    :description="aircraft.name"
  >
    <dl class="divide-y">
      <div :class="row">
        <dt class="text-muted-foreground">Status</dt>
        <dd :class="['font-semibold', toneText[status.tone]]">
          {{ status.label
          }}<span
            v-if="aircraft.maintenanceReason"
            class="font-normal text-muted-foreground"
          >
            · {{ aircraft.maintenanceReason }}</span
          >
        </dd>
      </div>
      <div v-if="aircraft.flight" :class="row">
        <dt class="text-muted-foreground">Flight</dt>
        <dd class="text-right font-mono">
          {{ aircraft.flight.from }} → {{ aircraft.flight.to }}
          <span class="block text-xs text-muted-foreground">{{
            aircraft.flight.pilotId
          }}</span>
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Home hub / now at</dt>
        <dd class="font-mono">
          {{ aircraft.hub ?? '—' }} / {{ aircraft.location ?? '—' }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Airframe</dt>
        <dd class="font-mono">{{ hours(aircraft.airframeMins) }}</dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Condition</dt>
        <dd
          :class="[
            'font-mono font-semibold',
            toneText[conditionTone(aircraft.condition)],
          ]"
        >
          {{ aircraft.condition }}%
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Sale price now</dt>
        <dd class="font-mono">{{ money(aircraft.salePrice) }}</dd>
      </div>
    </dl>

    <form
      v-if="canMove"
      class="mt-5 space-y-3"
      novalidate
      @submit.prevent="saveHub"
    >
      <FormField
        id="hub"
        v-slot="field"
        label="Home hub"
        hint="Where it's based. It doesn't move the aircraft."
        :error="form.errors.hub"
      >
        <Select v-model="form.hub">
          <SelectTrigger
            :id="field.id"
            class="w-full font-mono"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          >
            <SelectValue placeholder="Pick a hub" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem v-for="h in hubs" :key="h" :value="h" class="font-mono">
              {{ h }}
            </SelectItem>
          </SelectContent>
        </Select>
      </FormField>
      <Button
        type="submit"
        :disabled="form.processing || !form.isDirty || !form.hub"
      >
        Save hub
      </Button>
    </form>

    <template #footer>
      <Button variant="outline" @click="open = false">Close</Button>
      <AlertDialog v-model:open="confirmSell">
        <AlertDialogTrigger as-child>
          <Button
            variant="outline"
            class="ml-auto border-danger text-danger hover:text-danger"
            :disabled="!canSell"
            >Sell</Button
          >
        </AlertDialogTrigger>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle
              >Sell {{ aircraft.registration }}?</AlertDialogTitle
            >
            <AlertDialogDescription>
              It leaves the company fleet and the company is paid
              {{ money(aircraft.salePrice) }}. This can't be undone.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <Button
              variant="destructive"
              :disabled="selling"
              @click="sellAircraft"
              >Sell for {{ money(aircraft.salePrice) }}</Button
            >
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </template>
  </AdminSheet>
</template>

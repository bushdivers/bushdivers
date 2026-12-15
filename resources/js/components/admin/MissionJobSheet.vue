<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import FormField from '@/components/forms/FormField.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import { job as addJob } from '@/routes/admin/mission/add'

import AdminSheet from './AdminSheet.vue'

/**
 * Add one job to a mission: a load from one airport to another. A
 * recurring job keeps being offered until the mission is completed.
 */
const props = defineProps<{ missionId: number; live: boolean }>()
const open = defineModel<boolean>('open', { required: true })

const form = useForm({
  departure: '',
  destination: '',
  cargo_type: 'cargo' as 'cargo' | 'passenger',
  cargo: '',
  qty: undefined as number | undefined,
  recurring: false,
  inject_immediately: true,
})

function save() {
  form
    .transform((d) => ({
      ...d,
      departure: d.departure.trim().toUpperCase(),
      destination: d.destination.trim().toUpperCase(),
      cargo_type: d.cargo_type === 'cargo' ? 1 : 2,
      inject_immediately: props.live && d.inject_immediately,
    }))
    .post(addJob.url(props.missionId), {
      preserveScroll: true,
      onSuccess: () => {
        form.reset()
        open.value = false
      },
    })
}
</script>

<template>
  <AdminSheet
    v-model:open="open"
    title="Add job"
    description="Standard airports only; third-party airports can't take mission jobs."
  >
    <form id="mission-job" class="space-y-4" novalidate @submit.prevent="save">
      <div class="grid grid-cols-2 gap-3">
        <FormField
          id="departure"
          v-slot="field"
          label="From"
          :error="form.errors.departure"
        >
          <Input
            :id="field.id"
            v-model="form.departure"
            class="font-mono uppercase"
            maxlength="8"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <FormField
          id="destination"
          v-slot="field"
          label="To"
          :error="form.errors.destination"
        >
          <Input
            :id="field.id"
            v-model="form.destination"
            class="font-mono uppercase"
            maxlength="8"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
      </div>
      <SegmentedControl
        v-model="form.cargo_type"
        label="Load"
        :options="[
          { value: 'cargo', label: 'Cargo' },
          { value: 'passenger', label: 'Passengers' },
        ]"
      />
      <FormField
        id="cargo"
        v-slot="field"
        :label="form.cargo_type === 'cargo' ? 'What it is' : 'Who they are'"
        :hint="
          form.cargo_type === 'cargo'
            ? 'e.g. Building supplies'
            : 'e.g. Construction crew'
        "
        :error="form.errors.cargo"
      >
        <Input
          :id="field.id"
          v-model="form.cargo"
          maxlength="255"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <FormField
        id="qty"
        v-slot="field"
        :label="form.cargo_type === 'cargo' ? 'Weight (lb)' : 'Passengers'"
        :error="form.errors.qty"
      >
        <Input
          :id="field.id"
          v-model.number="form.qty"
          type="number"
          min="1"
          class="font-mono"
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>
      <div class="flex items-center gap-3">
        <Switch id="recurring" v-model="form.recurring" />
        <Label for="recurring" class="font-normal"
          >Recurring: offered again until the mission ends</Label
        >
      </div>
      <div v-if="live" class="flex items-center gap-3">
        <Switch id="inject_immediately" v-model="form.inject_immediately" />
        <Label for="inject_immediately" class="font-normal"
          >Add it to contracts now</Label
        >
      </div>
    </form>
    <template #footer>
      <Button type="submit" form="mission-job" :disabled="form.processing"
        >Add job</Button
      >
      <Button variant="outline" @click="open = false">Cancel</Button>
    </template>
  </AdminSheet>
</template>

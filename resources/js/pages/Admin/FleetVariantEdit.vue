<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft } from '@lucide/vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import type { AdminVariant } from '@/components/admin/fleet'
import SimCheckboxes from '@/components/admin/SimCheckboxes.vue'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { edit as editType } from '@/routes/admin/fleet'
import { store, update } from '@/routes/admin/fleet/variant'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * One version of an aircraft type: seats, payload, fuel and weights, which
 * dispatch checks against, and the simulators it exists in.
 */
const props = defineProps<{
  fleet: { id: number; type: string; name: string; variants: number }
  variant: AdminVariant | null
}>()

const v = props.variant
const form = useForm({
  name: v?.name ?? '',
  // The first variant of a type is its default.
  is_default: v?.isDefault ?? props.fleet.variants === 0,
  extra_price: v?.extraPrice ?? 0,
  pax_capacity: v?.pax ?? 0,
  cargo_capacity: v?.cargo ?? 0,
  fuel_capacity: v?.fuel ?? 0,
  range: v?.range ?? 0,
  mtow: v?.mtow ?? 0,
  zfw: v?.zfw ?? 0,
  sim_type: [...(v?.sims ?? [])],
})

function save() {
  form.post(
    v
      ? update.url({ id: props.fleet.id, variantId: v.id })
      : store.url(props.fleet.id),
    { preserveScroll: true }
  )
}

const numbers = [
  { key: 'pax_capacity', label: 'Seats' },
  { key: 'cargo_capacity', label: 'Payload (lb)' },
  { key: 'fuel_capacity', label: 'Fuel (gal)' },
  { key: 'range', label: 'Range (nm)' },
  { key: 'mtow', label: 'Max takeoff weight (lb)' },
  { key: 'zfw', label: 'Zero fuel weight (lb)', hint: 'No more than MTOW.' },
  {
    key: 'extra_price',
    label: 'Extra price',
    hint: 'Added to the type’s price in the marketplace.',
  },
] as const
</script>

<template>
  <Head :title="v ? `Edit ${v.name}` : 'Add variant'" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      :title="v ? `Edit variant: ${v.name}` : 'Add variant'"
      :description="`${fleet.name} (${fleet.type})`"
    >
      <Button variant="outline" as-child>
        <Link :href="editType(fleet.id)">
          <ArrowLeft aria-hidden="true" /> Back to {{ fleet.name }}
        </Link>
      </Button>
    </AdminHeader>

    <form
      class="max-w-3xl space-y-5 rounded-2xl border bg-card p-5 shadow-card"
      novalidate
      @submit.prevent="save"
    >
      <div class="grid gap-4 sm:grid-cols-2">
        <FormField
          id="name"
          v-slot="field"
          label="Name"
          hint="e.g. Standard, Floats, Amphibian"
          :error="form.errors.name"
        >
          <Input
            :id="field.id"
            v-model="form.name"
            maxlength="100"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
        <div class="flex items-center gap-3 sm:pt-7">
          <Switch
            id="is_default"
            v-model="form.is_default"
            :disabled="v?.isDefault"
          />
          <Label for="is_default" class="font-normal">
            Default variant
            <span
              v-if="v?.isDefault"
              class="block text-xs text-muted-foreground"
              >To change it, make another variant the default.</span
            >
          </Label>
        </div>
      </div>
      <p v-if="form.errors.is_default" class="text-sm text-danger">
        {{ form.errors.is_default }}
      </p>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <FormField
          v-for="n in numbers"
          :id="n.key"
          :key="n.key"
          v-slot="field"
          :label="n.label"
          :hint="'hint' in n ? n.hint : undefined"
          :error="form.errors[n.key]"
        >
          <Input
            :id="field.id"
            v-model.number="form[n.key]"
            type="number"
            min="0"
            class="font-mono"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>
      </div>

      <SimCheckboxes
        id="sim_type"
        v-model="form.sim_type"
        legend="Simulators"
        hint="Leave both clear if it exists in either."
      />

      <div class="flex flex-wrap gap-2 border-t pt-4">
        <Button type="submit" :disabled="form.processing">
          {{ v ? 'Save variant' : 'Add variant' }}
        </Button>
        <Button variant="outline" as-child>
          <Link :href="editType(fleet.id)">Cancel</Link>
        </Button>
      </div>
    </form>
  </div>
</template>

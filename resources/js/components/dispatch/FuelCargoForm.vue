<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

import type { AirportInfo } from '@/components/airport/airport'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { gal, lb } from '@/lib/format'
import { fuel as fuelRoute } from '@/routes/contracts'

import {
  AVGAS,
  type FuelType,
  JET,
  fuelForSale,
  fuelName,
  fuelWeight,
} from './dispatch'

/**
 * A contract to carry fuel from here to another airport, from the fuel for
 * sale here. Shown only where there's fuel to sell.
 */
const props = defineProps<{ airport: AirportInfo }>()
const emit = defineEmits<{ done: [] }>()

// Fuel types this airport has (null stock means unlimited).
const types = computed(() =>
  ([AVGAS, JET] as FuelType[]).filter((t) => {
    const forSale = fuelForSale({ ...props.airport, is_hub: false }, t)
    return forSale === null || forSale > 0
  })
)

const form = useForm({
  destination: '',
  fuel_type: types.value[0] ?? AVGAS,
  qty: 0,
})
const available = computed(() =>
  fuelForSale({ ...props.airport, is_hub: false }, form.fuel_type)
)
const weight = computed(() =>
  Math.round(fuelWeight(form.fuel_type, Number(form.qty) || 0))
)
const tooMuch = computed(
  () => available.value !== null && Number(form.qty) > available.value
)

function submit() {
  form
    .transform((data) => ({
      destination: data.destination.trim().toUpperCase(),
      fuel_type: data.fuel_type,
      qty: Math.round(Number(data.qty)),
    }))
    .submit(fuelRoute(), {
      preserveScroll: true,
      // Keep the aircraft, cargo and fuel already chosen.
      preserveState: true,
      onSuccess: (page) => {
        if (!page.flash.error) emit('done')
      },
    })
}
</script>

<template>
  <form class="space-y-3" @submit.prevent="submit">
    <h3 class="text-sm font-bold">Fuel cargo from {{ airport.identifier }}</h3>
    <fieldset class="space-y-1.5">
      <legend class="text-sm font-medium">Fuel</legend>
      <label
        v-for="t in types"
        :key="t"
        class="flex items-center gap-2 text-sm"
      >
        <input
          v-model="form.fuel_type"
          type="radio"
          :value="t"
          class="accent-primary"
        />
        {{ fuelName(t) }}
      </label>
    </fieldset>
    <FormField
      id="fuel-cargo-to"
      v-slot="field"
      label="To"
      :error="form.errors.destination"
    >
      <Input
        :id="field.id"
        v-model="form.destination"
        placeholder="ICAO"
        autocomplete="off"
        class="font-mono uppercase"
        :aria-invalid="field.invalid"
        :aria-describedby="field.describedby"
        required
      />
    </FormField>
    <FormField
      id="fuel-cargo-qty"
      v-slot="field"
      label="Gallons"
      :error="
        form.errors.qty ??
        (tooMuch
          ? available
            ? `Only ${gal(available)} for sale here`
            : 'No fuel for sale here'
          : undefined)
      "
    >
      <Input
        :id="field.id"
        v-model.number="form.qty"
        type="number"
        min="1"
        :max="available ?? undefined"
        class="font-mono"
        :aria-invalid="field.invalid"
        :aria-describedby="field.describedby"
        required
      />
    </FormField>
    <p class="text-sm text-muted-foreground">
      Weighs <span class="font-mono">{{ lb(weight) }}</span>
    </p>
    <Button
      type="submit"
      variant="secondary"
      class="w-full"
      :disabled="form.processing || tooMuch"
    >
      Create fuel cargo
    </Button>
  </form>
</template>

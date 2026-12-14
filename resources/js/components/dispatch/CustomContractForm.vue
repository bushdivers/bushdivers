<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { custom } from '@/routes/contracts'

/**
 * A custom contract from here: 300 lb of cargo or one passenger, to an
 * airport the pilot names. It's added to their contracts and shows in the
 * cargo list.
 */
const props = defineProps<{ departure: string }>()
const emit = defineEmits<{ done: [] }>()

const form = useForm({
  departure: props.departure,
  arrival: '',
  type: 'cargo' as 'cargo' | 'passenger',
})

function submit() {
  form
    .transform((data) => ({
      ...data,
      arrival: data.arrival.trim().toUpperCase(),
    }))
    .submit(custom(), {
      preserveScroll: true,
      // Keep the aircraft, cargo and fuel already chosen.
      preserveState: true,
      onSuccess: (page) => {
        if (!page.props.flash.error) emit('done')
      },
    })
}
</script>

<template>
  <form class="space-y-3" @submit.prevent="submit">
    <h3 class="text-sm font-bold">Custom contract from {{ departure }}</h3>
    <fieldset class="space-y-1.5">
      <legend class="text-sm font-medium">Carry</legend>
      <label class="flex items-center gap-2 text-sm">
        <input
          v-model="form.type"
          type="radio"
          value="cargo"
          class="accent-primary"
        />
        <span><span class="font-mono">300 lb</span> of cargo</span>
      </label>
      <label class="flex items-center gap-2 text-sm">
        <input
          v-model="form.type"
          type="radio"
          value="passenger"
          class="accent-primary"
        />
        <span>1 passenger (<span class="font-mono">170 lb</span>)</span>
      </label>
    </fieldset>
    <FormField
      id="custom-arrival"
      v-slot="field"
      label="To"
      :error="form.errors.arrival"
    >
      <Input
        :id="field.id"
        v-model="form.arrival"
        placeholder="ICAO"
        autocomplete="off"
        class="font-mono uppercase"
        :aria-invalid="field.invalid"
        :aria-describedby="field.describedby"
        required
      />
    </FormField>
    <Button
      type="submit"
      variant="secondary"
      class="w-full"
      :disabled="form.processing"
    >
      Create contract
    </Button>
  </form>
</template>

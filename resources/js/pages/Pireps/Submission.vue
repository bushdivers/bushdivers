<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowRight } from '@lucide/vue'
import { computed } from 'vue'

import type { AirportInfo } from '@/components/airport/airport'
import { type FuelType, fuelName } from '@/components/dispatch/dispatch'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { gal, hhmm, nm } from '@/lib/format'
import { distance } from '@/lib/geo'
import { dispatch } from '@/routes'
import { process } from '@/routes/pireps'

/**
 * Filing the active flight by hand, when Bush Tracker couldn't. The flight
 * lands at its destination and goes to management for review.
 */
const props = defineProps<{
  pirep: {
    id: string
    planned_fuel: number | string
    dep_airport: AirportInfo
    arr_airport: AirportInfo
  }
  aircraft: {
    registration: string
    fleet: { manufacturer: string; name: string; fuel_type: FuelType }
  } | null
}>()

const from = computed(() => props.pirep.dep_airport)
const to = computed(() => props.pirep.arr_airport)

const form = useForm({
  pirep_id: props.pirep.id,
  fuel_used: '',
  distance: '',
  flight_time_mins: '',
})

const fuelHint = computed(() => {
  const type = props.aircraft
    ? ` of ${fuelName(props.aircraft.fleet.fuel_type)}`
    : ''
  return `You loaded ${gal(props.pirep.planned_fuel)}${type}.`
})
const distanceHint = computed(
  () =>
    `Direct, it's ${nm(distance(from.value, to.value))}. Enter what you flew.`
)
const timeHint = computed(() => {
  const minutes = Number(form.flight_time_mins)
  return form.flight_time_mins !== '' && Number.isFinite(minutes) && minutes > 0
    ? `That's ${hhmm(minutes)} h.`
    : 'Minutes from block off to block on.'
})

const submit = () => form.submit(process())

const fields = [
  { key: 'fuel_used', label: 'Fuel used', unit: 'gal', hint: fuelHint },
  { key: 'distance', label: 'Distance flown', unit: 'nm', hint: distanceHint },
  {
    key: 'flight_time_mins',
    label: 'Flight time',
    unit: 'min',
    hint: timeHint,
  },
] as const
</script>

<template>
  <Head title="Manual pirep" />

  <div class="mx-auto max-w-xl space-y-4">
    <!-- The flight -->
    <section
      aria-labelledby="manual-title"
      class="space-y-3 rounded-2xl border bg-card p-4 shadow-card lg:px-5"
    >
      <h1
        id="manual-title"
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
      >
        Manual pirep
      </h1>
      <p
        class="flex items-center gap-3 font-mono text-2xl leading-none font-semibold"
      >
        <span><span class="sr-only">From </span>{{ from.identifier }}</span>
        <ArrowRight class="size-5 text-primary" aria-hidden="true" />
        <span><span class="sr-only">to </span>{{ to.identifier }}</span>
      </p>
      <p class="text-sm text-foreground-2">
        {{ from.name }} to {{ to.name }}
        <template v-if="aircraft">
          · <span class="font-mono">{{ aircraft.registration }}</span>,
          {{ aircraft.fleet.manufacturer }} {{ aircraft.fleet.name }}
        </template>
      </p>
    </section>

    <!-- The form -->
    <form
      class="space-y-4 rounded-2xl border bg-card p-4 shadow-card lg:p-5"
      @submit.prevent="submit"
    >
      <p class="text-sm text-foreground-2">
        Use this when Bush Tracker couldn't file the flight. It lands
        {{ aircraft?.registration ?? 'the aircraft' }} at
        <span class="font-mono">{{ to.identifier }}</span>, and management
        reviews it before it counts.
      </p>
      <p v-if="form.errors.pirep_id" class="text-sm text-danger">
        {{ form.errors.pirep_id }}
      </p>

      <FormField
        v-for="f in fields"
        :id="f.key"
        :key="f.key"
        v-slot="field"
        :label="f.label"
        :hint="f.hint.value"
        :error="form.errors[f.key]"
      >
        <div class="relative">
          <Input
            :id="field.id"
            v-model="form[f.key]"
            autocomplete="off"
            type="text"
            inputmode="decimal"
            required
            class="pr-12 font-mono"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
            @input="form.clearErrors(f.key)"
          />
          <span
            class="pointer-events-none absolute inset-y-0 right-3 flex items-center font-mono text-sm text-muted-foreground"
            aria-hidden="true"
          >
            {{ f.unit }}
          </span>
        </div>
      </FormField>

      <div class="flex items-center justify-end gap-3 pt-1">
        <Button as-child variant="ghost">
          <Link :href="dispatch()">Back to dispatch</Link>
        </Button>
        <Button type="submit" :disabled="form.processing">
          {{ form.processing ? 'Submitting…' : 'Submit for review' }}
        </Button>
      </div>
    </form>
  </div>
</template>

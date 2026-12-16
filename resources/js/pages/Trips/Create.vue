<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { ArrowRight, Info, Package } from '@lucide/vue'
import { computed, ref } from 'vue'

import AirportLink from '@/components/airport/AirportLink.vue'
import type { AirportInfo } from '@/components/airport/airport'
import {
  type Contract,
  contractTitle,
  isPassenger,
  loadLb,
  loadText,
} from '@/components/contracts/contract'
import {
  type DispatchAircraft,
  type Variant,
  defaultVariant,
  fuelName,
  sourceBadge,
  sourceOf,
} from '@/components/dispatch/dispatch'
import FormField from '@/components/forms/FormField.vue'
import Stepper from '@/components/Stepper.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { count, gal, lb, nm } from '@/lib/format'
import { index as tripsIndex, load, show, store, update } from '@/routes/trips'

/**
 * Step 1 of planning a trip: the aircraft to plan with, from those the
 * pilot could dispatch here now. Planning doesn't book it. With `trip`, it
 * changes the aircraft of a draft trip (from the trip's start).
 */
const props = defineProps<{
  airport: AirportInfo
  aircraft: DispatchAircraft[]
  /** The contract the trip starts from, if any. */
  contract: Contract | null
  /** The draft trip whose aircraft is changing, if any. */
  trip: {
    id: number
    name: string
    aircraft_id: number | null
    is_rental: boolean
    fleet_variant_id: number | null
    contracts: number
  } | null
}>()

const page = usePage()
const userId = computed(() => page.props.auth.user?.id ?? 0)

const key = (ac: DispatchAircraft) =>
  `${ac.rental_airport_id ? 'r' : 'a'}${ac.id}`

/** Whether the starting contract could ever go on board. */
function carries(v: Variant | null): boolean {
  if (!props.contract || !v) return true
  return isPassenger(props.contract)
    ? Number(props.contract.cargo_qty) <= v.pax_capacity
    : loadLb(props.contract) <= v.cargo_capacity
}

// Changing a trip's aircraft starts from the one it has (if still here).
const current = props.trip
  ? props.aircraft.find(
      (ac) =>
        ac.id === props.trip!.aircraft_id &&
        Boolean(ac.rental_airport_id) === props.trip!.is_rental
    )
  : undefined
const firstThatCarries =
  current ?? props.aircraft.find((ac) => carries(defaultVariant(ac)))
const selected = ref<DispatchAircraft | null>(firstThatCarries ?? null)
const variantId = ref<number | null>(
  current?.fleet.variants.some((v) => v.id === props.trip?.fleet_variant_id)
    ? props.trip!.fleet_variant_id
    : firstThatCarries
      ? (defaultVariant(firstThatCarries)?.id ?? null)
      : null
)
const variant = computed(
  () =>
    selected.value?.fleet.variants.find((v) => v.id === variantId.value) ?? null
)

function pick(ac: DispatchAircraft) {
  selected.value = ac
  variantId.value = defaultVariant(ac)?.id ?? null
}

const form = useForm({
  name: '',
  aircraft: '',
  fleet_variant_id: null as number | null,
  contract: props.contract?.id ?? null,
})

function submit() {
  if (!selected.value || !variant.value) return
  const aircraft = {
    aircraft: selected.value.registration,
    fleet_variant_id: variant.value.id,
  }
  if (props.trip) {
    form.transform(() => aircraft).submit(update(props.trip.id))
  } else {
    form.transform((data) => ({ ...data, ...aircraft })).submit(store())
  }
}

const tripCount = (n: number) => `${n} ${n === 1 ? 'contract' : 'contracts'}`

const th =
  'px-3 py-2 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="trip ? `${trip.name} · Aircraft` : 'Plan a trip'" />

  <div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <h1 class="text-base font-bold">
          <template v-if="trip">{{ trip.name }}</template>
          <template v-else
            >New trip from <AirportLink :airport="airport"
          /></template>
        </h1>
        <Stepper
          label="Trip planning steps"
          :current="0"
          :steps="
            trip
              ? [
                  { label: 'Aircraft' },
                  {
                    label: 'Load',
                    detail: tripCount(trip.contracts),
                    href: load.url(trip.id),
                  },
                  { label: 'Review & dispatch', href: show.url(trip.id) },
                ]
              : [
                  { label: 'Aircraft' },
                  { label: 'Load' },
                  { label: 'Review & dispatch' },
                ]
          "
        />
      </div>
      <Link
        :href="trip ? load(trip.id) : tripsIndex()"
        class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
        >Cancel</Link
      >
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
      <div class="min-w-0 space-y-3">
        <p
          v-if="contract"
          class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl border border-info/30 bg-info-soft px-4 py-3 text-sm"
        >
          <Package class="size-4 text-info" aria-hidden="true" />
          <span class="font-semibold"
            >Starting with {{ contractTitle(contract) }}</span
          >
          <span class="font-mono text-foreground-2"
            ><AirportLink :airport="contract.current_airport" /> →
            <AirportLink :airport="contract.arr_airport" /> ·
            {{ loadText(contract) }}</span
          >
          <span class="text-foreground-2 sm:ml-auto"
            >Aircraft that can't carry it are greyed out</span
          >
        </p>

        <div
          v-if="aircraft.length === 0"
          class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
        >
          No aircraft are available at {{ airport.identifier }}. Rent one, or
          move to an airport with a fleet aircraft, then plan from there.
        </div>

        <div
          v-else
          class="overflow-x-auto rounded-2xl border bg-card shadow-card"
        >
          <table class="w-full text-sm">
            <caption class="sr-only">
              Aircraft you can fly from
              {{
                airport.identifier
              }}
            </caption>
            <thead class="border-b">
              <tr>
                <th :class="th"><span class="sr-only">Pick</span></th>
                <th :class="th">Aircraft</th>
                <th :class="th">Source</th>
                <th :class="th">Payload</th>
                <th :class="th">Seats</th>
                <th :class="th">Fuel on board</th>
                <th :class="th">Range</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr
                v-for="ac in aircraft"
                :key="key(ac)"
                :class="[
                  carries(defaultVariant(ac))
                    ? 'cursor-pointer hover:bg-sunken/60'
                    : 'opacity-60',
                  selected && key(selected) === key(ac)
                    ? 'bg-primary-soft'
                    : '',
                ]"
                @click="carries(defaultVariant(ac)) && pick(ac)"
              >
                <td class="px-3 py-2.5">
                  <input
                    :id="`ac-${key(ac)}`"
                    type="radio"
                    name="aircraft"
                    class="size-4 accent-primary"
                    :checked="selected !== null && key(selected) === key(ac)"
                    :disabled="!carries(defaultVariant(ac))"
                    @change="pick(ac)"
                  />
                </td>
                <td class="px-3 py-2.5">
                  <label :for="`ac-${key(ac)}`" class="block cursor-pointer">
                    <span class="font-mono font-semibold">{{
                      ac.registration
                    }}</span>
                    <span class="block text-xs text-muted-foreground"
                      >{{ ac.fleet.manufacturer }} {{ ac.fleet.name }}</span
                    >
                  </label>
                </td>
                <td class="px-3 py-2.5">
                  <Badge
                    :class="[
                      'border-transparent',
                      sourceBadge[sourceOf(ac, userId)].class,
                    ]"
                    >{{ sourceBadge[sourceOf(ac, userId)].label }}</Badge
                  >
                </td>
                <td class="px-3 py-2.5 font-mono">
                  {{ lb(defaultVariant(ac)?.cargo_capacity ?? 0) }}
                  <span
                    v-if="!carries(defaultVariant(ac))"
                    class="block font-sans text-xs font-medium text-danger"
                    >Can't carry it</span
                  >
                </td>
                <td class="px-3 py-2.5 font-mono">
                  {{ count(defaultVariant(ac)?.pax_capacity ?? 0) }}
                </td>
                <td class="px-3 py-2.5 font-mono">
                  {{ gal(ac.fuel_onboard) }} {{ fuelName(ac.fleet.fuel_type) }}
                </td>
                <td class="px-3 py-2.5 font-mono">
                  {{
                    defaultVariant(ac)?.range
                      ? `~${nm(defaultVariant(ac)!.range!)}`
                      : '—'
                  }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Picked aircraft -->
      <form
        class="space-y-4 rounded-2xl border bg-card p-4 shadow-card lg:sticky lg:top-16"
        @submit.prevent="submit"
      >
        <template v-if="selected">
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="font-mono text-lg font-semibold">
                {{ selected.registration }}
              </p>
              <p class="text-sm text-foreground-2">
                {{ selected.fleet.manufacturer }} {{ selected.fleet.name }}
              </p>
            </div>
            <Badge
              :class="[
                'border-transparent',
                sourceBadge[sourceOf(selected, userId)].class,
              ]"
              >{{ sourceBadge[sourceOf(selected, userId)].label }}</Badge
            >
          </div>

          <FormField
            v-if="selected.fleet.variants.length > 1"
            id="variant"
            label="Variant"
          >
            <template #default="{ id }">
              <Select v-model="variantId">
                <SelectTrigger :id="id" size="sm" class="w-full bg-surface">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="v in selected.fleet.variants"
                    :key="v.id"
                    :value="v.id"
                    >{{ v.name
                    }}{{ v.is_default ? ' (default)' : '' }}</SelectItem
                  >
                </SelectContent>
              </Select>
            </template>
          </FormField>

          <dl
            v-if="variant"
            class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm"
          >
            <dt class="text-muted-foreground">Starts</dt>
            <dd class="text-right font-mono">{{ airport.identifier }}</dd>
            <dt class="text-muted-foreground">Max payload</dt>
            <dd class="text-right font-mono">
              {{ lb(variant.cargo_capacity) }}
            </dd>
            <dt class="text-muted-foreground">Seats</dt>
            <dd class="text-right font-mono">
              {{ count(variant.pax_capacity) }}
            </dd>
            <dt class="text-muted-foreground">Max takeoff</dt>
            <dd class="text-right font-mono">{{ lb(variant.mtow) }}</dd>
            <dt class="text-muted-foreground">Fuel on board</dt>
            <dd class="text-right font-mono">
              {{ gal(selected.fuel_onboard) }}
              {{ fuelName(selected.fleet.fuel_type) }}
            </dd>
          </dl>

          <p
            class="flex gap-2 rounded-xl bg-sunken px-3 py-2.5 text-xs text-foreground-2"
          >
            <Info class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
            <span v-if="sourceOf(selected, userId) === 'fleet'"
              >Planning doesn't book it. Fleet aircraft should finish the trip
              at a base.</span
            >
            <span v-else-if="sourceOf(selected, userId) === 'rental'"
              >Planning doesn't book it. Check your rental's return rules before
              the last leg.</span
            >
            <span v-else
              >Planning doesn't book it. Your aircraft stays wherever the trip
              ends.</span
            >
          </p>

          <FormField
            v-if="!trip"
            id="trip-name"
            label="Trip name"
            :hint="`Optional; “${airport.identifier} trip” if left blank`"
            :error="form.errors.name"
          >
            <template #default="{ id, invalid, describedby }">
              <Input
                :id="id"
                v-model="form.name"
                maxlength="60"
                :aria-invalid="invalid"
                :aria-describedby="describedby"
              />
            </template>
          </FormField>

          <Button
            type="submit"
            size="lg"
            class="w-full text-[15px]"
            :disabled="!variant || form.processing"
          >
            {{ trip ? 'Save aircraft' : 'Continue to load' }}
            <ArrowRight aria-hidden="true" />
          </Button>
        </template>
        <p v-else class="text-sm text-muted-foreground">
          Pick an aircraft to plan with.
        </p>
      </form>
    </div>
  </div>
</template>

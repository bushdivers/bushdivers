<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import { fuelName } from '@/components/dispatch/dispatch'
import {
  type RentalSort,
  type RentalTerms,
  type RentalType,
  filterRentals,
  rentalEstimate,
  sortRentals,
} from '@/components/rentals/rentals'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { Slider } from '@/components/ui/slider'
import { count, lb, money, nm } from '@/lib/format'
import { mine } from '@/routes/aircraft'
import { rent } from '@/routes/rentals'

/**
 * Rent an aircraft at the pilot's airport: the types on offer, how many
 * of the contracts waiting here each could carry, and the terms and an
 * estimate for the one picked.
 */
const props = defineProps<{
  airport: { icao: string; name: string }
  contractsHere: number
  aircraft: RentalType[]
  aircraftTypes: { value: number; label: string }[]
  terms: RentalTerms
}>()

const sort = ref<RentalSort>('fit')
const kind = ref<number | 'floats' | null>(null)
const fitsOnly = ref(false)

const shown = computed(() =>
  sortRentals(
    filterRentals(props.aircraft, {
      kind: kind.value,
      fitsOnly: fitsOnly.value,
    }),
    sort.value
  )
)

// Only the kinds on offer here, with counts.
const kinds = computed(() => {
  const chips: { value: number | 'floats' | null; label: string; n: number }[] =
    [{ value: null, label: 'All', n: props.aircraft.length }]
  for (const t of props.aircraftTypes) {
    const n = props.aircraft.filter((a) => a.aircraftType === t.value).length
    if (n) chips.push({ value: t.value, label: t.label, n })
  }
  const floats = props.aircraft.filter((a) => a.hasFloats).length
  if (floats) chips.push({ value: 'floats', label: 'Floats', n: floats })
  return chips
})

const pickedId = ref<number | null>(null)
const picked = computed(
  () =>
    shown.value.find((a) => a.id === pickedId.value) ??
    shown.value.find((a) => a.canRent) ??
    null
)
watch(picked, (p) => (pickedId.value = p?.id ?? null), { immediate: true })

const canRentHere = computed(() => props.aircraft.some((a) => a.canRent))

// Renting needs the minimum charge in the pilot's balance (StartRental).
const page = usePage()
const balance = computed(() => Number(page.props.auth.user?.balance ?? 0))
const minimumCharge = computed(() =>
  picked.value ? props.terms.minimumHours * picked.value.rate : 0
)
const canAfford = computed(() => balance.value >= minimumCharge.value)

const hours = ref(props.terms.minimumHours * 2)
const hoursModel = computed({
  get: () => [hours.value],
  set: ([v]) => (hours.value = v ?? props.terms.minimumHours),
})
const estimate = computed(() =>
  picked.value ? rentalEstimate(hours.value, picked.value.rate, props.terms) : 0
)

const form = useForm({ aircraft: 0 })
function rentPicked() {
  if (!picked.value) return
  form.aircraft = picked.value.id
  form.submit(rent())
}

const chip = (on: boolean) => [
  'inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-sm font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
  on
    ? 'border-primary bg-primary-soft text-primary-text'
    : 'bg-card text-foreground-2 hover:bg-sunken',
]
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="`Rent an aircraft at ${airport.icao}`" />

  <div class="space-y-4">
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
      <Link
        :href="mine()"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >My aircraft</Link
      >
      / <span aria-current="page">Rent an aircraft</span>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-[22px] font-bold">
          Rent an aircraft at <span class="font-mono">{{ airport.icao }}</span>
        </h1>
        <p class="text-sm text-foreground-2">
          {{ airport.name }} · {{ aircraft.length }}
          {{ aircraft.length === 1 ? 'type' : 'types' }} ·
          {{ contractsHere }}
          {{ contractsHere === 1 ? 'contract' : 'contracts' }} waiting here
        </p>
      </div>
      <div
        role="group"
        aria-label="Sort"
        class="flex items-center gap-2 text-sm"
      >
        <span class="text-muted-foreground">Sort</span>
        <button
          v-for="o in [
            { value: 'fit', label: 'Best fit' },
            { value: 'cheapest', label: 'Cheapest' },
            { value: 'payload', label: 'Most payload' },
          ] as const"
          :key="o.value"
          type="button"
          :aria-pressed="sort === o.value"
          :class="chip(sort === o.value)"
          @click="sort = o.value"
        >
          {{ o.label }}
        </button>
      </div>
    </header>

    <p
      v-if="aircraft.length && !canRentHere"
      class="rounded-xl bg-warn-soft px-4 py-3 text-sm text-warn"
    >
      Rentals are offered at hubs and large airports. You can look at what's on
      offer, but to rent one, fly or jumpseat somewhere bigger.
    </p>

    <div class="flex flex-wrap items-center gap-2">
      <button
        v-for="k in kinds"
        :key="String(k.value)"
        type="button"
        :aria-pressed="kind === k.value"
        :class="chip(kind === k.value)"
        @click="kind = k.value"
      >
        {{ k.label }}
        <span class="font-mono text-xs">{{ k.n }}</span>
      </button>
      <div v-if="contractsHere" class="ml-2 flex items-center gap-2">
        <Checkbox id="fits-only" v-model="fitsOnly" />
        <Label for="fits-only" class="font-normal"
          >Fits contracts waiting here</Label
        >
      </div>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_340px]">
      <ul
        v-if="shown.length"
        class="grid gap-4 md:grid-cols-2"
        aria-label="Aircraft for rent"
      >
        <li v-for="ac in shown" :key="ac.id">
          <button
            type="button"
            :aria-pressed="picked?.id === ac.id"
            :class="[
              'flex w-full flex-col rounded-2xl border bg-card p-4 text-left shadow-card transition-shadow outline-none hover:shadow-card-hover focus-visible:ring-3 focus-visible:ring-ring/50',
              picked?.id === ac.id && 'border-primary ring-1 ring-primary',
              !ac.canRent && 'opacity-60',
            ]"
            @click="pickedId = ac.id"
          >
            <span class="flex items-start justify-between gap-2">
              <span class="min-w-0">
                <span class="block font-bold">{{ ac.name }}</span>
                <span class="block font-mono text-xs text-muted-foreground"
                  >{{ ac.type }} · {{ fuelName(ac.fuelType) }}</span
                >
              </span>
              <span class="text-right">
                <span class="block font-mono text-lg font-semibold">{{
                  money(ac.rate)
                }}</span>
                <span class="block text-xs text-muted-foreground"
                  >per hour</span
                >
              </span>
            </span>
            <AircraftImage :src="ac.imageUrl" class="mt-3 h-24" />
            <span
              class="mt-3 grid grid-cols-3 gap-2 text-xs text-muted-foreground"
            >
              <span>
                Payload
                <span class="block font-mono text-sm text-foreground">{{
                  lb(ac.payload)
                }}</span>
              </span>
              <span>
                Seats
                <span class="block font-mono text-sm text-foreground">{{
                  count(ac.seats)
                }}</span>
              </span>
              <span>
                Range
                <span class="block font-mono text-sm text-foreground">{{
                  nm(ac.range)
                }}</span>
              </span>
            </span>
            <span class="mt-3 flex flex-wrap gap-1.5">
              <Badge
                v-if="contractsHere"
                :class="[
                  'border-transparent',
                  ac.fits
                    ? 'bg-good-soft text-good'
                    : 'bg-sunken text-foreground-2',
                ]"
              >
                Fits {{ ac.fits }} of {{ contractsHere }} contracts here
              </Badge>
              <Badge
                v-if="ac.hasFloats"
                class="border-transparent bg-info-soft text-info"
                >Floats</Badge
              >
              <Badge
                v-if="!ac.canRent"
                class="border-transparent bg-sunken text-foreground-2"
                >Not rented at this airport</Badge
              >
            </span>
          </button>
        </li>
      </ul>
      <p
        v-else
        class="rounded-2xl border bg-card p-6 text-sm text-muted-foreground shadow-card"
      >
        {{
          aircraft.length
            ? 'Nothing matches these filters.'
            : `No aircraft are offered for rent at ${airport.icao}.`
        }}
      </p>

      <!-- Terms -->
      <aside
        v-if="picked"
        aria-labelledby="terms-title"
        class="overflow-hidden rounded-2xl border bg-card shadow-card lg:sticky lg:top-16"
      >
        <div class="border-b p-4">
          <p :class="[eyebrow, 'text-primary-text']">Rental terms</p>
          <h2 id="terms-title" class="text-lg font-bold">{{ picked.name }}</h2>
          <p class="font-mono text-xs text-muted-foreground">
            {{ picked.type }} · from {{ airport.icao }}
          </p>
        </div>
        <dl class="divide-y px-4 text-sm">
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Hourly rate</dt>
            <dd class="font-mono">{{ money(picked.rate) }} / flight hour</dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Minimum charge</dt>
            <dd class="font-mono">
              {{ terms.minimumHours }} h ·
              {{ money(terms.minimumHours * picked.rate) }}
            </dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Rental period</dt>
            <dd class="font-mono">{{ terms.periodDays }} days</dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Return to</dt>
            <dd class="font-mono">{{ airport.icao }}</dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Drop-off elsewhere</dt>
            <dd class="font-mono">
              +{{ money(terms.dropOffHours * picked.rate) }}
            </dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Late return</dt>
            <dd class="font-mono">{{ money(terms.lateFeePerDay) }} per day</dd>
          </div>
          <div class="flex justify-between gap-4 py-2">
            <dt class="text-foreground-2">Fuel</dt>
            <dd>You pay for what you load</dd>
          </div>
        </dl>

        <div class="space-y-2 border-t bg-surface-2 p-4">
          <p :class="eyebrow">Estimate</p>
          <div class="flex justify-between text-sm">
            <span class="text-foreground-2">Flying hours</span>
            <span class="font-mono">{{ hours }} h</span>
          </div>
          <Slider
            v-model="hoursModel"
            :min="1"
            :max="12"
            :step="1"
            label="Flying hours"
            :value-text="`${hours} hours`"
          />
          <div class="flex justify-between pt-1 font-semibold">
            <span>Rental</span>
            <span class="font-mono">{{ money(estimate) }}</span>
          </div>
          <p class="text-xs text-muted-foreground">
            Charged by the flight hour after each flight, with the rest of the
            minimum when you return it. Fuel isn't included.
          </p>
        </div>

        <div class="border-t p-4">
          <Button
            class="h-10 w-full text-[15px]"
            :disabled="!picked.canRent || !canAfford || form.processing"
            @click="rentPicked"
          >
            Rent {{ picked.name }} · {{ money(picked.rate) }}/hr
          </Button>
          <p
            v-if="!picked.canRent"
            class="mt-2 text-center text-xs text-muted-foreground"
          >
            Not rented at {{ airport.icao }}.
          </p>
          <p
            v-else-if="!canAfford"
            class="mt-2 text-center text-xs text-danger"
          >
            You need {{ money(minimumCharge) }} to cover the minimum charge.
            Your balance is {{ money(balance) }}.
          </p>
        </div>
      </aside>
    </div>
  </div>
</template>

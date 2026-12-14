<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'

import type { AirportInfo } from '@/components/airport/airport'
import LoadBar, { type LoadPart } from '@/components/LoadBar.vue'
import { Button } from '@/components/ui/button'
import { Slider } from '@/components/ui/slider'
import { count, gal, lb, money } from '@/lib/format'

import {
  type DispatchAircraft,
  type FuelPlan,
  RESERVE_MIN,
  type Takeoff,
  type Variant,
  fuelCost,
  fuelName,
  suggestedFuel,
  weightProblems,
} from './dispatch'

/**
 * Fuel to load, against the plan for the leg (taxi, trip, reserve), and the
 * takeoff weight it makes with the load. Below the plan is a warning only.
 */
const props = defineProps<{
  airport: AirportInfo
  aircraft: DispatchAircraft | null
  variant: Variant | null
  /** Null until there's a destination, or when the aircraft's burn is unknown. */
  plan: FuelPlan | null
  maxFuel: number
  takeoff: Takeoff | null
  pax: number
}>()
const fuel = defineModel<number>('fuel', { required: true })

const type = computed(() => props.aircraft?.fleet.fuel_type ?? 1)
const onboard = computed(() => Number(props.aircraft?.fuel_onboard ?? 0))
const capacity = computed(() => props.variant?.fuel_capacity ?? 0)
const shortHere = computed(() => props.maxFuel < capacity.value)

const sliderValue = computed({
  get: () => [fuel.value],
  set: ([v]) => (fuel.value = v ?? 0),
})
const cost = computed(() =>
  fuelCost(props.airport, type.value, onboard.value, fuel.value)
)

const rows = computed(() => {
  const p = props.plan
  return [
    { label: 'Taxi', value: p ? gal(p.taxi) : '—' },
    { label: 'Trip', value: p ? gal(p.trip) : '—' },
    { label: `Reserve ${RESERVE_MIN} min`, value: p ? gal(p.reserve) : '—' },
  ]
})
const landing = computed(() =>
  props.plan ? fuel.value - props.plan.taxi - props.plan.trip : null
)
const belowMinimum = computed(
  () => props.plan !== null && fuel.value < props.plan.minimum
)

const parts = computed<LoadPart[]>(() => {
  const t = props.takeoff
  if (!t) return []
  return [
    { label: 'Empty', value: t.empty, class: 'bg-muted-foreground' },
    { label: 'Pilot', value: t.pilot, class: 'bg-foreground-2' },
    { label: 'Cargo', value: t.cargo, class: 'bg-primary' },
    { label: 'Fuel', value: t.fuel, class: 'bg-info' },
  ]
})
const problems = computed(() =>
  props.variant && props.takeoff
    ? weightProblems(props.variant, props.takeoff, props.pax)
    : []
)
</script>

<template>
  <section
    aria-labelledby="fuel-title"
    class="flex flex-col gap-2 columns:min-h-0"
  >
    <h2
      id="fuel-title"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      3 · Fuel &amp; weight
    </h2>

    <div
      class="rounded-2xl border bg-card shadow-card columns:min-h-0 columns:overflow-y-auto"
    >
      <p v-if="!aircraft || !variant" class="p-4 text-sm text-muted-foreground">
        Pick an aircraft to plan its fuel and weight.
      </p>

      <template v-else>
        <!-- Fuel -->
        <div class="space-y-3 p-4">
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-semibold">
              Fuel to load · {{ fuelName(type) }}
            </span>
            <span class="font-mono text-sm font-semibold">{{ gal(fuel) }}</span>
          </div>
          <Slider
            v-model="sliderValue"
            :min="0"
            :max="maxFuel"
            :step="1"
            label="Fuel to load"
            :value-text="`${gal(fuel)} of ${gal(capacity)}`"
          />
          <p class="font-mono text-xs text-muted-foreground">
            {{ gal(onboard) }} on board · tanks hold {{ gal(capacity) }}
            <template v-if="shortHere">
              <br /><span class="font-sans font-medium text-warn">
                Only {{ gal(maxFuel - onboard) }} for sale here
              </span>
            </template>
          </p>

          <dl class="space-y-1 text-sm">
            <div
              v-for="row in rows"
              :key="row.label"
              class="flex justify-between"
            >
              <dt class="text-foreground-2">{{ row.label }}</dt>
              <dd class="font-mono">{{ row.value }}</dd>
            </div>
            <div class="flex justify-between font-semibold">
              <dt>Landing fuel</dt>
              <dd
                :class="[
                  'font-mono',
                  landing === null
                    ? ''
                    : belowMinimum
                      ? 'text-warn'
                      : 'text-good',
                ]"
              >
                {{ landing === null ? '—' : gal(landing) }}
              </dd>
            </div>
            <div class="flex justify-between">
              <dt class="text-foreground-2">
                {{ cost < 0 ? 'Refund for draining' : 'Cost to fill' }}
              </dt>
              <dd class="font-mono">{{ money(Math.abs(cost)) }}</dd>
            </div>
          </dl>

          <p
            v-if="belowMinimum && plan"
            class="flex items-start gap-1.5 rounded-lg bg-warn-soft px-2.5 py-2 text-sm font-medium text-warn"
          >
            <TriangleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            Below the planned minimum of {{ gal(plan.minimum) }}. You can still
            file.
          </p>
          <p v-else-if="!plan" class="text-sm text-muted-foreground">
            {{
              aircraft.fleet.fuel_consumption
                ? 'Add a destination to plan the fuel.'
                : 'No fuel burn on record for this type, so there is no plan.'
            }}
          </p>

          <Button
            variant="outline"
            class="w-full"
            :disabled="!plan"
            @click="plan && (fuel = suggestedFuel(plan, maxFuel))"
          >
            Set minimum + 15 min
          </Button>
        </div>

        <!-- Weight -->
        <div v-if="takeoff" class="space-y-3 border-t p-4">
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-semibold">Takeoff weight</span>
            <span
              :class="[
                'font-mono text-sm font-semibold',
                takeoff.total > takeoff.max ? 'text-danger' : '',
              ]"
            >
              {{ count(takeoff.total) }} /
              {{ lb(takeoff.max) }}
            </span>
          </div>
          <LoadBar :parts="parts" :max="takeoff.max" label="Takeoff weight" />
          <ul
            class="grid grid-cols-2 gap-x-4 gap-y-1 font-mono text-xs text-foreground-2"
          >
            <li
              v-for="part in parts"
              :key="part.label"
              class="flex items-center gap-1.5"
            >
              <span
                :class="['size-2 rounded-xs', part.class]"
                aria-hidden="true"
              />
              {{ part.label }} {{ count(part.value) }}
            </li>
          </ul>
          <ul v-if="problems.length" class="space-y-1">
            <li
              v-for="problem in problems"
              :key="problem"
              class="text-sm font-semibold text-danger"
            >
              {{ problem }}
            </li>
          </ul>
        </div>
      </template>
    </div>
  </section>
</template>

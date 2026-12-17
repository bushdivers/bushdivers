<script setup lang="ts">
import { Deferred } from '@inertiajs/vue3'
import {
  ArrowRight,
  ChevronDown,
  FilePlus,
  Fuel,
  MapPin,
  Plus,
  Send,
  X,
} from '@lucide/vue'
import { computed, ref } from 'vue'

import type { AirportInfo } from '@/components/airport/airport'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { hhmm, nm } from '@/lib/format'

import CargoRow from './CargoRow.vue'
import CustomContractForm from './CustomContractForm.vue'
import {
  type DispatchContract,
  type Variant,
  fitOf,
  fuelForSale,
  loadOf,
} from './dispatch'
import FuelCargoForm from './FuelCargoForm.vue'

export interface NearestWork {
  airport: { identifier: string; name: string }
  distance: number
  contracts: number
}

/**
 * The contracts waiting at the departure, to tick onto this flight, or Fly
 * empty. Custom and fuel contracts are made from here too. With nothing
 * waiting, it offers the ways forward instead.
 */
const props = defineProps<{
  airport: AirportInfo
  contracts: DispatchContract[]
  variant: Variant | null
  destination: string
  /** An aircraft that needs maintenance may only fly empty. */
  forceEmpty: boolean
  /** Knots, for the time to the nearest work. */
  cruiseSpeed: number | null
  nearestWork?: NearestWork | null
  now: Date
}>()
const selectedIds = defineModel<number[]>('selectedIds', { required: true })
const flyEmpty = defineModel<boolean>('flyEmpty', { required: true })
const emit = defineEmits<{ reposition: [icao: string] }>()

const panel = ref<'custom' | 'fuel' | null>(null)
const hasFuelForSale = computed(() =>
  [1, 2].some((t) => {
    const forSale = fuelForSale({ ...props.airport, is_hub: false }, t as 1 | 2)
    return forSale === null || forSale > 0
  })
)

const chosenLoad = computed(() =>
  loadOf(props.contracts.filter((c) => selectedIds.value.includes(c.id)))
)
function fit(c: DispatchContract) {
  return props.variant
    ? fitOf(
        c,
        props.variant,
        chosenLoad.value,
        selectedIds.value.includes(c.id)
      )
    : null
}
function setChecked(id: number, checked: boolean) {
  selectedIds.value = checked
    ? [...selectedIds.value, id]
    : selectedIds.value.filter((x) => x !== id)
}

const emptyLegTime = (distance: number) =>
  props.cruiseSpeed
    ? `${hhmm((distance / props.cruiseSpeed) * 60)} empty leg`
    : null
</script>

<template>
  <section
    aria-labelledby="cargo-title"
    class="flex flex-col gap-2 columns:min-h-0"
  >
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
      <h2 id="cargo-title" class="eyebrow">
        2 · Cargo from <span class="font-mono">{{ airport.identifier }}</span>
      </h2>
      <div class="flex items-center gap-3">
        <label class="flex items-center gap-2 text-sm">
          <Checkbox v-model="flyEmpty" :disabled="forceEmpty" />
          Fly empty
        </label>
        <DropdownMenu>
          <DropdownMenuTrigger
            class="flex items-center gap-1 text-sm font-semibold text-primary-text hover:underline"
          >
            <Plus class="size-3.5" aria-hidden="true" /> New cargo
            <ChevronDown class="size-3.5" aria-hidden="true" />
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-64">
            <DropdownMenuItem class="items-start" @select="panel = 'custom'">
              <FilePlus class="mt-0.5" aria-hidden="true" />
              <span>
                <span class="block font-medium">Custom contract</span>
                <span class="block text-xs text-muted-foreground">
                  Your own job from {{ airport.identifier }} to anywhere
                </span>
              </span>
            </DropdownMenuItem>
            <DropdownMenuItem
              class="items-start"
              :disabled="!hasFuelForSale"
              @select="panel = 'fuel'"
            >
              <Fuel class="mt-0.5" aria-hidden="true" />
              <span>
                <span class="block font-medium">Fuel cargo</span>
                <span class="block text-xs text-muted-foreground">
                  {{
                    hasFuelForSale
                      ? 'Deliver fuel from here to restock another airport'
                      : 'No fuel for sale here'
                  }}
                </span>
              </span>
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>

    <div
      class="overflow-hidden rounded-2xl border bg-card shadow-card columns:min-h-0 columns:overflow-y-auto"
    >
      <div v-if="panel" class="relative border-b bg-surface-2 p-4">
        <Button
          variant="ghost"
          size="icon-sm"
          class="absolute top-3 right-3"
          aria-label="Close"
          @click="panel = null"
        >
          <X />
        </Button>
        <CustomContractForm
          v-if="panel === 'custom'"
          :departure="airport.identifier"
          class="max-w-xs"
          @done="panel = null"
        />
        <FuelCargoForm
          v-else
          :airport="airport"
          class="max-w-xs"
          @done="panel = null"
        />
      </div>

      <p
        v-if="forceEmpty"
        class="border-b bg-warn-soft px-4 py-2 text-sm font-medium text-warn"
      >
        This aircraft needs maintenance, so it can only fly empty.
      </p>

      <ul v-if="contracts.length" class="divide-y">
        <CargoRow
          v-for="c in contracts"
          :key="c.id"
          :contract="c"
          :fit="fit(c)"
          :variant="variant"
          :destination="destination"
          :disabled="flyEmpty"
          :now="now"
          :checked="selectedIds.includes(c.id)"
          @update:checked="setChecked(c.id, $event)"
        />
      </ul>

      <!-- Nothing waiting here -->
      <div v-else class="space-y-3 p-4">
        <div>
          <h3 class="text-base font-bold">
            No cargo waiting at
            <span class="font-mono">{{ airport.identifier }}</span>
          </h3>
          <p class="text-sm text-muted-foreground">
            Everything here has been taken. Here's what you can do next.
          </p>
        </div>

        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-xl border bg-surface-2 p-3 text-left transition hover:-translate-y-px hover:shadow-card-hover motion-reduce:hover:translate-y-0"
          @click="flyEmpty = true"
        >
          <span
            class="grid size-9 shrink-0 place-items-center rounded-lg bg-sunken"
          >
            <Send class="size-4" aria-hidden="true" />
          </span>
          <span>
            <span class="block text-sm font-bold">Fly empty</span>
            <span class="block text-sm text-muted-foreground">
              Reposition to wherever the work is
            </span>
          </span>
        </button>

        <Deferred data="nearestWork">
          <template #fallback>
            <p
              class="rounded-xl border border-dashed p-3 text-sm text-muted-foreground"
            >
              Looking for the nearest work…
            </p>
          </template>
          <button
            v-if="nearestWork"
            type="button"
            class="flex w-full items-center gap-3 rounded-xl border border-primary/40 bg-primary-soft p-3 text-left transition hover:-translate-y-px hover:shadow-card-hover motion-reduce:hover:translate-y-0"
            @click="emit('reposition', nearestWork.airport.identifier)"
          >
            <span
              class="grid size-9 shrink-0 place-items-center rounded-lg bg-surface text-primary-text"
            >
              <MapPin class="size-4" aria-hidden="true" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-sm font-bold">
                Nearest work:
                <span class="font-mono">{{
                  nearestWork.airport.identifier
                }}</span>
                {{ nearestWork.airport.name }}
              </span>
              <span class="block text-sm text-foreground-2">
                {{ nearestWork.contracts }}
                {{ nearestWork.contracts === 1 ? 'contract' : 'contracts' }} ·
                <span class="font-mono">{{ nm(nearestWork.distance) }}</span>
                <template v-if="emptyLegTime(nearestWork.distance)">
                  ·
                  <span class="font-mono">{{
                    emptyLegTime(nearestWork.distance)
                  }}</span>
                </template>
              </span>
            </span>
            <span
              class="flex items-center gap-1 text-sm font-semibold text-primary-text"
            >
              Reposition <ArrowRight class="size-3.5" aria-hidden="true" />
            </span>
          </button>
        </Deferred>

        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-xl border bg-surface-2 p-3 text-left transition hover:-translate-y-px hover:shadow-card-hover motion-reduce:hover:translate-y-0"
          @click="panel = 'custom'"
        >
          <span
            class="grid size-9 shrink-0 place-items-center rounded-lg bg-sunken"
          >
            <Plus class="size-4" aria-hidden="true" />
          </span>
          <span>
            <span class="block text-sm font-bold"
              >Create a custom contract</span
            >
            <span class="block text-sm text-muted-foreground">
              Carry your own cargo or passengers
            </span>
          </span>
        </button>
      </div>
    </div>
  </section>
</template>

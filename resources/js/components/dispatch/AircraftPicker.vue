<script setup lang="ts">
import { Ship, Wrench } from '@lucide/vue'
import { nextTick, onMounted, useTemplateRef, watch } from 'vue'

import { simTypeNames } from '@/components/airport/airport'
import { Badge } from '@/components/ui/badge'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { count, gal, lb } from '@/lib/format'

import {
  type DispatchAircraft,
  MAINTENANCE_CONDITION,
  type Variant,
  defaultVariant,
  fuelName,
  needsMaintenance,
  sourceBadge,
  sourceOf,
} from './dispatch'

/**
 * The aircraft at the departure airport, as cards to pick one from. The
 * picked card offers the aircraft's variants when it has more than one.
 */
const props = defineProps<{
  aircraft: DispatchAircraft[]
  userId: number
  departure: string
}>()
const selected = defineModel<DispatchAircraft | null>('selected', {
  required: true,
})
const variant = defineModel<Variant | null>('variant', { required: true })

const conditionBar = (condition: number) =>
  condition >= 85
    ? 'bg-good'
    : condition > MAINTENANCE_CONDITION
      ? 'bg-warn'
      : 'bg-danger'

const key = (ac: DispatchAircraft) =>
  `${ac.rental_airport_id ? 'r' : 'a'}${ac.id}`

function pick(ac: DispatchAircraft) {
  selected.value = ac
  variant.value = defaultVariant(ac)
}

function variantLabel(v: Variant) {
  const sims = (v.sim_type ?? []).map((t) => simTypeNames[t] ?? t).join(', ')
  return `${v.name}${v.is_default ? ' (default)' : ''}${sims ? ` · ${sims}` : ''}`
}

const capacity = (ac: DispatchAircraft) => {
  const v =
    selected.value && key(selected.value) === key(ac)
      ? variant.value
      : defaultVariant(ac)
  return v
    ? `${lb(v.cargo_capacity)} · ${count(v.pax_capacity)} ${v.pax_capacity === 1 ? 'seat' : 'seats'}`
    : null
}

// A picked aircraft (filled in from a trip leg, say) may sit further down
// the list: scroll the list, not the page, until its card is in view.
const list = useTemplateRef<HTMLElement>('list')
async function revealSelected() {
  await nextTick()
  const box = list.value
  if (!box || !selected.value) return
  const card = box.querySelector<HTMLElement>(
    `[data-aircraft="${key(selected.value)}"]`
  )
  if (!card || box.scrollHeight <= box.clientHeight) return
  const view = box.getBoundingClientRect()
  const at = card.getBoundingClientRect()
  if (at.top < view.top) box.scrollTop -= view.top - at.top + 4
  else if (at.bottom > view.bottom) box.scrollTop += at.bottom - view.bottom + 4
}
onMounted(revealSelected)
watch(() => selected.value && key(selected.value), revealSelected)

function pickVariant(id: unknown) {
  variant.value =
    selected.value?.fleet.variants.find((v) => v.id === id) ?? null
}
</script>

<template>
  <section
    aria-labelledby="aircraft-title"
    class="flex flex-col gap-2 columns:min-h-0"
  >
    <h2
      id="aircraft-title"
      class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
    >
      1 · Aircraft at <span class="font-mono">{{ departure }}</span>
    </h2>

    <!-- The 4px inset keeps focus rings and shadows from being clipped. -->
    <div
      ref="list"
      class="space-y-2 columns:-m-1 columns:min-h-0 columns:overflow-y-auto columns:p-1"
    >
      <p
        v-if="props.aircraft.length === 0"
        class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
      >
        No aircraft are available here. Rent one, or fly a fleet aircraft from
        another airport.
      </p>

      <div
        v-for="ac in props.aircraft"
        :key="key(ac)"
        :data-aircraft="key(ac)"
        :class="[
          'relative rounded-2xl border bg-card shadow-card transition-colors has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/50',
          selected && key(selected) === key(ac)
            ? 'border-primary ring-1 ring-primary'
            : 'hover:border-border-strong',
        ]"
      >
        <label class="block cursor-pointer space-y-2 p-4">
          <input
            type="radio"
            name="aircraft"
            class="sr-only"
            :checked="selected !== null && key(selected) === key(ac)"
            @change="pick(ac)"
          />
          <span class="flex items-center justify-between gap-2">
            <span class="font-mono text-base font-semibold">{{
              ac.registration
            }}</span>
            <span class="flex items-center gap-1.5">
              <Ship
                v-if="ac.is_ferry"
                class="size-4 text-warn"
                aria-label="Ferry flight"
              />
              <Badge
                :class="[
                  'border-transparent',
                  sourceBadge[sourceOf(ac, userId)].class,
                ]"
              >
                {{ sourceBadge[sourceOf(ac, userId)].label }}
              </Badge>
            </span>
          </span>
          <span class="block text-sm">
            {{ ac.fleet.manufacturer }} {{ ac.fleet.name }}
          </span>

          <span
            v-if="ac.total_condition !== undefined"
            class="flex items-center gap-3 text-xs text-muted-foreground"
          >
            Condition
            <span
              class="h-1.5 flex-1 overflow-hidden rounded-full bg-sunken"
              aria-hidden="true"
            >
              <span
                :class="[
                  'block h-full rounded-full',
                  conditionBar(ac.total_condition),
                ]"
                :style="{ width: `${ac.total_condition}%` }"
              />
            </span>
            <span class="font-mono text-foreground"
              >{{ Math.round(ac.total_condition) }}%</span
            >
          </span>

          <span class="block font-mono text-xs leading-5 text-foreground-2">
            {{ gal(ac.fuel_onboard) }} {{ fuelName(ac.fleet.fuel_type) }} on
            board
            <template v-if="capacity(ac)"><br />{{ capacity(ac) }}</template>
          </span>

          <span
            v-if="needsMaintenance(ac)"
            class="flex items-start gap-1.5 rounded-lg bg-warn-soft px-2 py-1.5 text-xs font-medium text-warn"
          >
            <Wrench class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
            Needs maintenance: it can only fly empty, to a size 4+ airport or a
            hub for repairs.
          </span>
        </label>

        <div
          v-if="
            selected &&
            key(selected) === key(ac) &&
            ac.fleet.variants.length > 1
          "
          class="border-t px-4 py-3"
        >
          <label
            :for="`variant-${key(ac)}`"
            class="text-xs font-medium text-muted-foreground"
          >
            Variant
          </label>
          <Select :model-value="variant?.id" @update:model-value="pickVariant">
            <SelectTrigger
              :id="`variant-${key(ac)}`"
              size="sm"
              class="mt-1 w-full bg-surface"
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem
                v-for="v in ac.fleet.variants"
                :key="v.id"
                :value="v.id"
              >
                {{ variantLabel(v) }}
              </SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { Switch } from '@/components/ui/switch'

import type { MapLayers } from './contract'

/**
 * Toggles for what else the map shows, each with its key swatches: dots
 * for aircraft (a dashed ring for rentals), lines for contracts.
 */
const layers = defineModel<MapLayers>({ required: true })

const dot = 'size-2.5 rounded-full'
const line = 'h-0.5 w-4 rounded'
const options: { key: keyof MapLayers; label: string; swatches: string[] }[] = [
  { key: 'fleet', label: 'Fleet aircraft', swatches: [`${dot} bg-info`] },
  {
    key: 'myAircraft',
    label: 'My aircraft and rentals',
    swatches: [
      `${dot} bg-primary`,
      'size-3 rounded-full border-2 border-dashed border-warn',
    ],
  },
  { key: 'myContracts', label: 'My contracts', swatches: [`${line} bg-info`] },
  {
    key: 'sharedContracts',
    label: 'Shared contracts',
    swatches: [`${line} bg-chart-ink`],
  },
]

function toggle(key: keyof MapLayers, on: boolean) {
  layers.value = { ...layers.value, [key]: on }
}
</script>

<template>
  <section aria-labelledby="layers-heading" class="space-y-3">
    <h2 id="layers-heading" class="text-sm font-bold">Map layers</h2>
    <ul class="space-y-2.5">
      <li
        v-for="option in options"
        :key="option.key"
        class="flex items-center justify-between gap-3"
      >
        <label
          :for="`layer-${option.key}`"
          class="flex cursor-pointer items-center gap-2 text-sm"
        >
          <span class="flex w-8 items-center gap-1" aria-hidden="true">
            <span
              v-for="swatch in option.swatches"
              :key="swatch"
              :class="['inline-block shrink-0', swatch]"
            />
          </span>
          {{ option.label }}
        </label>
        <Switch
          :id="`layer-${option.key}`"
          :model-value="layers[option.key]"
          class="cursor-pointer"
          @update:model-value="toggle(option.key, $event)"
        />
      </li>
    </ul>
  </section>
</template>

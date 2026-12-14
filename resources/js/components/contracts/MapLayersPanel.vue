<script setup lang="ts">
import { Switch } from '@/components/ui/switch'

import type { MapLayers } from './contract'

/** Toggles for what else the map shows, each with its key colour. */
const layers = defineModel<MapLayers>({ required: true })

const options: { key: keyof MapLayers; label: string; swatch: string }[] = [
  { key: 'fleet', label: 'Fleet aircraft', swatch: 'bg-info' },
  { key: 'myAircraft', label: 'My aircraft and rentals', swatch: 'bg-primary' },
  { key: 'myContracts', label: 'My contracts', swatch: 'bg-good' },
  { key: 'sharedContracts', label: 'Shared contracts', swatch: 'bg-chart-ink' },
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
          <span
            :class="['size-2.5 rounded-full', option.swatch]"
            aria-hidden="true"
          />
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

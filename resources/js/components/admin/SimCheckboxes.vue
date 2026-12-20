<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'

import { simLabels } from './fleet'

/** Which simulators something works in (a variant or a livery). */
defineProps<{ id: string; legend: string; hint?: string }>()
const model = defineModel<string[]>({ required: true })

function toggle(sim: string, on: boolean) {
  model.value = on
    ? [...model.value, sim]
    : model.value.filter((s) => s !== sim)
}
</script>

<template>
  <fieldset class="space-y-1.5">
    <legend class="text-sm font-medium">{{ legend }}</legend>
    <div class="flex flex-wrap gap-4">
      <div
        v-for="(label, sim) in simLabels"
        :key="sim"
        class="flex items-center gap-2"
      >
        <Checkbox
          :id="`${id}-${sim}`"
          :model-value="model.includes(sim)"
          @update:model-value="(on) => toggle(sim, on === true)"
        />
        <Label :for="`${id}-${sim}`" class="font-normal">{{ label }}</Label>
      </div>
    </div>
    <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
  </fieldset>
</template>

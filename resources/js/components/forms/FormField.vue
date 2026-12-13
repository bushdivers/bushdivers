<script setup lang="ts">
import { computed } from 'vue'

import { Label } from '@/components/ui/label'

/**
 * A labelled form control with its validation error. The default slot gets
 * `id`, `invalid` and `describedby` to bind on the control, so the error is
 * announced with it and isn't shown by colour alone.
 */
const props = defineProps<{ id: string; label: string; error?: string }>()

const errorId = computed(() => `${props.id}-error`)
</script>

<template>
  <div class="space-y-1.5">
    <Label :for="id">{{ label }}</Label>
    <slot
      :id="id"
      :invalid="error ? true : undefined"
      :describedby="error ? errorId : undefined"
    />
    <p v-if="error" :id="errorId" class="text-sm text-danger">{{ error }}</p>
  </div>
</template>

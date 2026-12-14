<script setup lang="ts">
import { computed } from 'vue'

import { Label } from '@/components/ui/label'

/**
 * A labelled form control with an optional hint and its validation error.
 * The default slot gets `id`, `invalid` and `describedby` to bind on the
 * control, so the hint and error are announced with it and the error isn't
 * shown by colour alone.
 */
const props = defineProps<{
  id: string
  label: string
  hint?: string
  error?: string
}>()

const hintId = computed(() => `${props.id}-hint`)
const errorId = computed(() => `${props.id}-error`)
const describedby = computed(
  () =>
    [props.hint && hintId.value, props.error && errorId.value]
      .filter(Boolean)
      .join(' ') || undefined
)
</script>

<template>
  <div class="space-y-1.5">
    <Label :for="id">{{ label }}</Label>
    <slot
      :id="id"
      :invalid="error ? true : undefined"
      :describedby="describedby"
    />
    <p v-if="hint" :id="hintId" class="text-xs text-muted-foreground">
      {{ hint }}
    </p>
    <p v-if="error" :id="errorId" class="text-sm text-danger">{{ error }}</p>
  </div>
</template>

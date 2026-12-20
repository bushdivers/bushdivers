<script setup lang="ts">
import { Trash2 } from '@lucide/vue'
import { type HTMLAttributes, ref } from 'vue'

import { Button } from '@/components/ui/button'

import DeleteTripDialog from './DeleteTripDialog.vue'

// Deleting a trip, confirmed first: on Load's footer and on Review.
const props = defineProps<{
  trip: { id: number; name: string }
  class?: HTMLAttributes['class']
}>()
const open = ref(false)
</script>

<template>
  <Button
    variant="ghost"
    :class="['text-danger', props.class]"
    @click="open = true"
  >
    <Trash2 aria-hidden="true" /> Delete trip
  </Button>
  <DeleteTripDialog v-model:open="open" :trip="trip" />
</template>

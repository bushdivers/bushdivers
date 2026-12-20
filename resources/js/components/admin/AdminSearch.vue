<script setup lang="ts">
import { Search } from '@lucide/vue'

import { Input } from '@/components/ui/input'

/** The search field at the top right of an Admin list. */
defineProps<{ label: string; placeholder: string }>()

const model = defineModel<string>({ required: true })
</script>

<template>
  <div class="relative w-full sm:w-72">
    <Search
      class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
      aria-hidden="true"
    />
    <Input
      v-model="model"
      type="search"
      :aria-label="label"
      :placeholder="placeholder"
      class="bg-card pl-9"
    />
  </div>
</template>

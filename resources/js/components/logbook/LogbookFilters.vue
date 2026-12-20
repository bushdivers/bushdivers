<script setup lang="ts">
import { Search } from '@lucide/vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

/** The logbook's search field and Tours only chip. */
const search = defineModel<string>('search', { required: true })
const tours = defineModel<boolean>('tours', { required: true })
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <div class="relative min-w-0 flex-1 sm:max-w-80">
      <Search
        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        aria-hidden="true"
      />
      <Input
        v-model="search"
        type="search"
        aria-label="Search the logbook"
        placeholder="Airport or registration"
        class="bg-card pl-9"
      />
    </div>
    <Button
      variant="outline"
      size="sm"
      :aria-pressed="tours"
      :class="[
        'rounded-full',
        tours &&
          'border-primary bg-primary-soft text-primary-text hover:bg-primary-soft',
      ]"
      @click="tours = !tours"
    >
      Tours only
    </Button>
  </div>
</template>

<script setup lang="ts">
import { Plane } from '@lucide/vue'
import { ref } from 'vue'

/**
 * The type's photo, cropped to fill the box, or a plane icon when there's
 * none (or it fails to load). Decorative: the type is always named nearby.
 */
defineProps<{ src: string | null }>()

const failed = ref(false)
</script>

<template>
  <div
    class="flex items-center justify-center overflow-hidden rounded-xl border bg-surface-2"
  >
    <img
      v-if="src && !failed"
      :src="src"
      alt=""
      loading="lazy"
      class="size-full object-cover"
      @error="failed = true"
    />
    <Plane
      v-else
      class="size-10 text-muted-foreground"
      stroke-width="1.5"
      aria-hidden="true"
    />
  </div>
</template>

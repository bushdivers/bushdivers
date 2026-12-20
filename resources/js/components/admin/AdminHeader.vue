<script setup lang="ts">
/**
 * An Admin page's header: "Admin · group" above the title, a one-line
 * description, and the page's actions on the right.
 */
defineProps<{ group: string; title: string; description?: string }>()
</script>

<template>
  <header class="flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
      <p class="text-sm text-muted-foreground">Admin · {{ group }}</p>
      <h1 class="text-[22px] font-bold">{{ title }}</h1>
      <p v-if="description" class="text-sm text-muted-foreground">
        {{ description }}
      </p>
    </div>
    <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
      <slot />
    </div>
  </header>
</template>

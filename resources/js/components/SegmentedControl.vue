<script setup lang="ts" generic="T extends string">
/**
 * A small switch between views of one list (All / Owned / Rented). Each
 * option can carry a count, shown after its label.
 */
defineProps<{
  label: string
  options: { value: T; label: string; count?: number }[]
}>()

const model = defineModel<T>({ required: true })
</script>

<template>
  <div
    role="group"
    :aria-label="label"
    class="inline-flex rounded-lg bg-sunken p-0.5"
  >
    <button
      v-for="o in options"
      :key="o.value"
      type="button"
      :aria-pressed="model === o.value"
      :class="[
        'inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-sm font-semibold transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
        model === o.value
          ? 'bg-card text-foreground shadow-card'
          : 'text-muted-foreground hover:text-foreground',
      ]"
      @click="model = o.value"
    >
      {{ o.label }}
      <span v-if="o.count !== undefined" class="font-mono text-xs">{{
        o.count
      }}</span>
    </button>
  </div>
</template>

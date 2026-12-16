<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Check } from '@lucide/vue'

/**
 * Numbered steps of a flow, joined by lines: done steps get a check (and a
 * link back when they have one), the current step is accent.
 */
export interface Step {
  label: string
  /** Shown after the label in mono, e.g. a registration. */
  detail?: string
  href?: string
}

defineProps<{ steps: Step[]; current: number; label: string }>()
</script>

<template>
  <nav :aria-label="label">
    <ol class="flex flex-wrap items-center gap-x-3 gap-y-2">
      <li
        v-for="(step, i) in steps"
        :key="step.label"
        class="flex items-center gap-3"
        :aria-current="i === current ? 'step' : undefined"
      >
        <span
          v-if="i > 0"
          :class="[
            'h-0.5 w-8 rounded',
            i <= current ? 'bg-info' : 'bg-border-strong',
          ]"
          aria-hidden="true"
        />
        <component
          :is="step.href && i < current ? Link : 'span'"
          :href="step.href && i < current ? step.href : undefined"
          class="flex items-center gap-2 rounded-lg text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
        >
          <span
            :class="[
              'flex size-6 items-center justify-center rounded-full font-mono text-xs font-semibold',
              i < current
                ? 'bg-info text-white dark:text-background'
                : i === current
                  ? 'bg-primary text-primary-foreground'
                  : 'border border-border-strong text-muted-foreground',
            ]"
          >
            <Check v-if="i < current" class="size-3.5" aria-hidden="true" />
            <template v-else>{{ i + 1 }}</template>
          </span>
          <span
            :class="
              i === current
                ? 'font-semibold'
                : i < current
                  ? 'text-foreground-2'
                  : 'text-muted-foreground'
            "
            >{{ step.label }}</span
          >
          <span
            v-if="step.detail"
            class="font-mono text-xs text-muted-foreground"
            >{{ step.detail }}</span
          >
          <span v-if="i < current" class="sr-only">(done)</span>
        </component>
      </li>
    </ol>
  </nav>
</template>

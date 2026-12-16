<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Check } from '@lucide/vue'

/**
 * Numbered steps of a flow, joined by lines: done steps get a check, the
 * current step is accent. Any other step with an `href` is a link, with a
 * hover tint so it reads as one.
 */
export interface Step {
  label: string
  /** Shown after the label in mono, e.g. a registration. */
  detail?: string
  href?: string
}

const props = defineProps<{ steps: Step[]; current: number; label: string }>()

const linked = (step: Step, i: number) =>
  Boolean(step.href) && i !== props.current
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
          :is="linked(step, i) ? Link : 'span'"
          :href="linked(step, i) ? step.href : undefined"
          :class="[
            'group flex items-center gap-2 rounded-lg text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
            linked(step, i) &&
              '-mx-2 -my-1 px-2 py-1 transition-colors hover:bg-sunken',
          ]"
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
            :class="[
              i === current
                ? 'font-semibold'
                : i < current
                  ? 'text-foreground-2'
                  : 'text-muted-foreground',
              linked(step, i) &&
                'underline-offset-4 group-hover:text-foreground group-hover:underline',
            ]"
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

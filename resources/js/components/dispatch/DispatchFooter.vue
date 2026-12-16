<script setup lang="ts">
import { CircleCheck, CircleX } from '@lucide/vue'
import { computed } from 'vue'

import { Button } from '@/components/ui/button'
import { money } from '@/lib/format'

import type { Check, Step } from './dispatch'

/**
 * What the dispatch still needs, the pay, and File dispatch. Until it's
 * ready the button says what's next.
 */
const props = defineProps<{
  checks: Check[]
  pay: number
  processing: boolean
}>()
defineEmits<{ file: [] }>()

const next: Record<Step, string> = {
  aircraft: 'Choose an aircraft',
  destination: 'Add destination',
  cargo: 'Add cargo or fly empty',
  fuel: 'Fix the fuel',
  weight: 'Fix the weight',
}
const firstUndone = computed(() => props.checks.find((c) => !c.done))
const problem = computed(() => props.checks.find((c) => c.problem))
</script>

<template>
  <section
    aria-label="Dispatch summary"
    class="sticky bottom-4 z-10 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl border bg-card px-4 py-3 shadow-card-hover lg:px-5"
  >
    <div class="min-w-0 flex-1 space-y-1">
      <ul class="flex flex-wrap gap-x-4 gap-y-1">
        <li
          v-for="check in checks"
          :key="check.step"
          class="flex items-center gap-1.5 text-sm font-semibold"
        >
          <CircleCheck
            v-if="check.done"
            class="size-5 fill-good text-card"
            aria-hidden="true"
          />
          <CircleX
            v-else-if="check.problem"
            class="size-5 fill-danger text-card"
            aria-hidden="true"
          />
          <span
            v-else
            class="size-4.5 rounded-full border-2 border-border-strong"
            aria-hidden="true"
          />
          <span :class="check.done ? '' : 'text-muted-foreground'">
            {{ check.label }}
          </span>
          <span
            v-if="check.detail"
            class="font-mono text-xs font-normal text-foreground-2"
            >{{ check.detail }}</span
          >
          <span class="sr-only">{{
            check.done ? 'done' : (check.problem ?? 'to do')
          }}</span>
        </li>
      </ul>
      <p role="status" class="text-sm text-danger empty:hidden">
        <template v-if="problem"
          >{{ problem.label }}: {{ problem.problem }}</template
        >
      </p>
    </div>

    <div class="text-right">
      <p class="text-xs text-muted-foreground">Est. pay</p>
      <p class="font-mono text-xl leading-tight font-semibold text-good">
        {{ money(pay) }}
      </p>
    </div>
    <Button
      class="h-11 px-6 text-[15px] font-semibold"
      :disabled="Boolean(firstUndone) || processing"
      @click="$emit('file')"
    >
      {{
        firstUndone
          ? next[firstUndone.step]
          : processing
            ? 'Filing…'
            : 'File dispatch'
      }}
    </Button>
  </section>
</template>

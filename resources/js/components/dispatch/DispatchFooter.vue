<script setup lang="ts">
import { ChevronUp, CircleCheck, CircleX } from '@lucide/vue'
import { computed, ref } from 'vue'

import { Button } from '@/components/ui/button'
import { money } from '@/lib/format'

import type { Check, Step } from './dispatch'

/**
 * What the dispatch still needs, the pay, and File dispatch. Until it's
 * ready the button says what's next. On phones the checklist folds away
 * behind a "3 of 5 ready" toggle; a problem still shows.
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
const doneCount = computed(() => props.checks.filter((c) => c.done).length)
const open = ref(false)
</script>

<template>
  <section
    aria-label="Dispatch summary"
    class="sticky bottom-4 z-10 grid grid-cols-[auto_1fr] items-center gap-x-4 rounded-2xl border bg-card px-4 py-3 shadow-card-hover sm:flex sm:flex-wrap sm:gap-x-6 sm:gap-y-3 lg:px-5"
  >
    <div class="col-span-2 sm:min-w-0 sm:flex-1 sm:space-y-1">
      <ul
        id="dispatch-checklist"
        :class="[
          'flex-col gap-1.5 sm:flex sm:flex-row sm:flex-wrap sm:gap-x-4 sm:gap-y-1',
          open ? 'mb-3 flex sm:mb-0' : 'hidden',
        ]"
      >
        <li
          v-for="check in checks"
          :key="check.step"
          class="flex items-center gap-1.5 text-sm font-semibold whitespace-nowrap"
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
      <p role="status" class="mb-2 text-sm text-danger empty:hidden sm:mb-0">
        <template v-if="problem"
          >{{ problem.label }}: {{ problem.problem }}</template
        >
      </p>
    </div>

    <!-- Phones only: shows or hides the checklist above. -->
    <button
      type="button"
      class="row-start-2 flex min-h-6 items-center gap-1 text-sm font-semibold text-foreground-2 sm:hidden"
      aria-controls="dispatch-checklist"
      :aria-expanded="open"
      @click="open = !open"
    >
      {{ doneCount }} of {{ checks.length }} ready
      <ChevronUp
        :class="['size-4 transition-transform', open ? '' : 'rotate-180']"
        aria-hidden="true"
      />
    </button>

    <div class="row-start-3 flex items-baseline gap-1.5 sm:block sm:text-right">
      <p class="text-xs text-muted-foreground">Est. pay</p>
      <p class="font-mono text-xl leading-tight font-semibold text-good">
        {{ money(pay) }}
      </p>
    </div>
    <Button
      class="col-start-2 row-span-2 row-start-2 h-11 w-full px-6 text-[15px] font-semibold sm:w-auto"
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

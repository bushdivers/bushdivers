<script setup lang="ts">
import { ArrowUp } from '@lucide/vue'
import { computed } from 'vue'

import { contractTitle, loadText } from '@/components/contracts/contract'
import { Button } from '@/components/ui/button'
import { deg, money, nm, timeLeft } from '@/lib/format'
import { bearing, distance } from '@/lib/geo'

import type { Candidate, CandidateFit } from './trip'

/**
 * A contract the search found: what and where (distance and direction from
 * where the cargo is), the legs it would ride or the stops it adds, whether
 * it fits, its pay and Add. Clicking the details previews it on the map.
 */
const props = defineProps<{
  candidate: Candidate
  /** Null when the trip has no aircraft to judge against. */
  fit: CandidateFit | null
  busy: boolean
  now: Date
  /** Shown on the route map. */
  previewing: boolean
}>()
defineEmits<{ add: []; preview: [] }>()

const c = computed(() => props.candidate.contract)

const fitBadge: Record<CandidateFit, { text: string; class: string }> = {
  fits: { text: 'Fits', class: 'text-good' },
  noRoom: { text: 'No room', class: 'text-warn' },
  tooHeavy: { text: 'Too heavy', class: 'text-danger' },
}

const legsText = computed(() => {
  const legs = props.candidate.legs.map((i) => i + 1)
  const parts: string[] = []
  if (legs.length === 1) parts.push(`leg ${legs[0]}`)
  else if (legs.length > 1) parts.push(`legs ${legs[0]}–${legs.at(-1)}`)
  if (props.candidate.extends) parts.push('a new leg')
  return parts.join(' + ')
})

const heading = computed(() =>
  bearing(c.value.current_airport, c.value.arr_airport)
)
const miles = computed(() =>
  distance(c.value.current_airport, c.value.arr_airport)
)

const hoursLeft = computed(
  () => (new Date(c.value.expires_at).getTime() - props.now.getTime()) / 3.6e6
)
</script>

<template>
  <li
    :class="[
      'flex items-center gap-3 px-4 py-3',
      previewing && 'bg-primary-soft/60',
    ]"
  >
    <button
      type="button"
      class="min-w-0 flex-1 rounded-md text-left outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
      :aria-pressed="previewing"
      :aria-label="`Show ${contractTitle(c)} on the map`"
      @click="$emit('preview')"
    >
      <p class="truncate text-sm font-semibold">{{ contractTitle(c) }}</p>
      <p class="font-mono text-xs text-foreground-2">
        {{ c.current_airport.identifier }}→{{ c.arr_airport.identifier }}
        <span class="inline-flex items-center gap-0.5 whitespace-nowrap"
          >{{ nm(miles) }}
          <ArrowUp
            class="size-3"
            :style="{ transform: `rotate(${heading}deg)` }"
            aria-hidden="true"
          />{{ deg(heading) }}</span
        >
        · {{ loadText(c) }}
        <template v-if="legsText"> · {{ legsText }}</template>
        ·
        <span :class="hoursLeft < 24 ? 'text-warn' : ''">{{
          timeLeft(c.expires_at, now)
        }}</span>
      </p>
      <p
        v-if="candidate.new_stops.length"
        class="font-mono text-xs text-muted-foreground"
      >
        Adds {{ candidate.new_stops.join(', ') }} · +{{ nm(candidate.detour) }}
      </p>
    </button>
    <span
      v-if="fit"
      :class="['text-xs font-semibold whitespace-nowrap', fitBadge[fit].class]"
      >{{ fitBadge[fit].text }}</span
    >
    <span class="font-mono text-sm font-semibold text-good">{{
      money(c.contract_value)
    }}</span>
    <Button
      size="sm"
      variant="outline"
      :disabled="busy || fit === 'tooHeavy'"
      :aria-label="`Add ${contractTitle(c)} to the trip`"
      @click="$emit('add')"
    >
      Add
    </Button>
  </li>
</template>

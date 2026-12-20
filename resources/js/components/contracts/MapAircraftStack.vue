<script setup lang="ts">
import { Plane } from '@lucide/vue'
import { onClickOutside } from '@vueuse/core'
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue'

import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'

import {
  type AircraftGroup,
  type AircraftKind,
  aircraftKind,
  fanOffsets,
} from './contract'
import MapAircraftDetails from './MapAircraftDetails.vue'

/**
 * One aircraft marker on the Find contracts map, or a stack of the aircraft
 * parked at one airport with a +n badge. Hovering, focusing or tapping a
 * stack fans it out so each aircraft can be clicked for its details.
 */
const props = defineProps<{ group: AircraftGroup; userId: number }>()
/** The aircraft whose popover is open, as `kind:id`; one on the map. */
const openKey = defineModel<string | null>('openKey', { required: true })
const emit = defineEmits<{ raise: [on: boolean] }>()

const kindColour: Record<AircraftKind, string> = {
  fleet: 'var(--info)',
  owned: 'var(--accent)',
  rental: 'var(--warn)',
}

// A rental's disc has a dashed rim too, so it doesn't rest on colour alone
// (the rental and mine colours are close).
const rim = (kind: AircraftKind) =>
  kind === 'rental'
    ? 'border-[1.5px] border-dashed border-current'
    : 'ring-1 ring-border'

const planes = computed(() =>
  props.group.aircraft.map((ac) => {
    const kind = aircraftKind(ac, props.userId)
    return {
      ac,
      kind,
      key: `${kind}:${ac.id}`,
      label: `${ac.registration}, ${ac.fleet.manufacturer} ${ac.fleet.name}${kind === 'rental' ? ' (rental)' : ''}`,
    }
  })
)
const stacked = computed(() => planes.value.length > 1)
const offsets = computed(() => fanOffsets(planes.value.length))
const ringRadius = computed(() => Math.abs(offsets.value[0][1]))
const where = computed(
  () => props.group.aircraft[0].location?.identifier ?? 'this spot'
)

const hovered = ref(false)
const pinned = ref(false)
const hasOpen = computed(() =>
  planes.value.some((p) => p.key === openKey.value)
)
const expanded = computed(
  () => stacked.value && (hovered.value || pinned.value || hasOpen.value)
)
watch(
  // Hovered too, so a lone aircraft's label sits above its neighbours.
  () => expanded.value || hasOpen.value || hovered.value,
  (on) => emit('raise', on)
)

let leaveTimer: ReturnType<typeof setTimeout> | undefined
function enter(e: PointerEvent) {
  if (e.pointerType !== 'mouse') return
  clearTimeout(leaveTimer)
  hovered.value = true
}
function leave(e: PointerEvent) {
  if (e.pointerType !== 'mouse') return
  leaveTimer = setTimeout(() => (hovered.value = false), 200)
}
onBeforeUnmount(() => clearTimeout(leaveTimer))

const root = useTemplateRef<HTMLElement>('root')
const toggleButton = useTemplateRef<HTMLButtonElement>('toggle')
function toggle() {
  const open = !expanded.value
  pinned.value = open
  if (!open) hovered.value = false
}
function collapse() {
  if (!expanded.value) return
  pinned.value = false
  hovered.value = false
  toggleButton.value?.focus()
}
onClickOutside(root, () => (pinned.value = false), {
  ignore: ['[data-slot="popover-content"]'],
})

function focusOut(e: FocusEvent) {
  const to = e.relatedTarget as Element | null
  if (
    to &&
    (root.value?.contains(to) || to.closest('[data-slot="popover-content"]'))
  ) {
    return
  }
  pinned.value = false
}

function setOpen(key: string, open: boolean) {
  openKey.value = open ? key : openKey.value === key ? null : openKey.value
}
</script>

<template>
  <div
    ref="root"
    class="relative size-7"
    @pointerenter="enter"
    @pointerleave="leave"
    @keydown.esc="collapse"
    @focusout="focusOut"
  >
    <!-- Keeps the fan open while the pointer crosses the gaps. -->
    <div
      v-if="expanded"
      class="absolute top-1/2 left-1/2 -translate-1/2 rounded-full"
      :style="{
        width: `${2 * ringRadius + 40}px`,
        height: `${2 * ringRadius + 40}px`,
      }"
      aria-hidden="true"
    />

    <!-- The stack itself: the first aircraft with a count; fanned out, just
         the count, to fold it again. -->
    <button
      v-if="stacked"
      ref="toggle"
      type="button"
      :aria-label="`${planes.length} aircraft at ${where}`"
      :aria-expanded="expanded"
      :class="[
        'absolute inset-0 grid size-7 cursor-pointer place-items-center rounded-full outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
        expanded
          ? 'bg-foreground font-mono text-xs font-semibold text-background'
          : ['bg-surface shadow-card', rim(planes[0].kind)],
      ]"
      :style="expanded ? undefined : { color: kindColour[planes[0].kind] }"
      @click="toggle"
    >
      <template v-if="expanded">{{ planes.length }}</template>
      <template v-else>
        <Plane class="size-3.5 -rotate-45 fill-current" aria-hidden="true" />
        <span
          class="absolute -top-1.5 -right-2.5 rounded-full bg-foreground px-1 font-mono text-[10px] leading-4 font-semibold text-background"
          aria-hidden="true"
        >
          +{{ planes.length - 1 }}
        </span>
      </template>
    </button>
    <Popover
      v-for="(p, i) in planes"
      :key="p.key"
      :open="openKey === p.key"
      @update:open="setOpen(p.key, $event)"
    >
      <PopoverTrigger
        :aria-label="p.label"
        :class="[
          'group absolute inset-0 grid size-7 cursor-pointer place-items-center rounded-full bg-surface shadow-card transition-[translate,visibility] duration-150 outline-none hover:z-10 hover:ring-2 hover:ring-border-strong focus-visible:z-10 focus-visible:ring-3 focus-visible:ring-ring/50',
          rim(p.kind),
          stacked && !expanded && 'invisible',
        ]"
        :style="{
          color: kindColour[p.kind],
          translate: expanded ? `${offsets[i][0]}px ${offsets[i][1]}px` : '0 0',
        }"
      >
        <Plane class="size-3.5 -rotate-45 fill-current" aria-hidden="true" />
        <!-- Registration and type on hover, before clicking for more. -->
        <span
          v-if="openKey !== p.key"
          class="pointer-events-none absolute bottom-full left-1/2 mb-1.5 -translate-x-1/2 rounded-md bg-foreground px-2 py-1 text-xs whitespace-nowrap text-background opacity-0 shadow-card transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
          aria-hidden="true"
        >
          <span class="font-mono font-semibold">{{ p.ac.registration }}</span>
          · {{ p.ac.fleet.manufacturer }} {{ p.ac.fleet.name }}
        </span>
      </PopoverTrigger>
      <PopoverContent :side-offset="8" class="w-64 p-3">
        <MapAircraftDetails :aircraft="p.ac" :kind="p.kind" :user-id="userId" />
      </PopoverContent>
    </Popover>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from '@lucide/vue'
import { computed } from 'vue'

import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import { Badge } from '@/components/ui/badge'
import { gal, hours } from '@/lib/format'
import { aircraft as aircraftPage, rentals } from '@/routes'

import { type AircraftKind, type MapAircraft } from './contract'

/** What the aircraft popover on the Find contracts map shows. */
const props = defineProps<{
  aircraft: MapAircraft
  kind: AircraftKind
  userId: number
}>()

const kindBadge: Record<AircraftKind, { label: string; class: string }> = {
  fleet: { label: 'Fleet', class: 'bg-info-soft text-info' },
  owned: { label: 'Mine', class: 'bg-primary-soft text-primary-text' },
  rental: { label: 'Rental', class: 'bg-warn-soft text-warn' },
}

const rows = computed(() => {
  const ac = props.aircraft
  const out: { label: string; value: string }[] = []
  out.push({
    label: ac.location ? 'Parked at' : 'Last seen',
    value: ac.location?.identifier ?? 'In the air',
  })
  if (ac.fuel_onboard != null) {
    out.push({ label: 'Fuel on board', value: gal(ac.fuel_onboard) })
  }
  if (ac.flight_time_mins != null) {
    out.push({ label: 'Airframe', value: hours(ac.flight_time_mins) })
  }
  return out
})

// A rental's user is its renter; for other aircraft it's whoever has it
// dispatched.
const inUse = computed(() => {
  const by = props.aircraft.user_id
  if (props.kind === 'rental' || by == null) return null
  return by === props.userId ? 'Dispatched by you' : 'In use by another pilot'
})

const link = computed(() =>
  props.kind === 'rental'
    ? { href: rentals(), label: 'View rentals' }
    : { href: aircraftPage(props.aircraft.id), label: 'View aircraft' }
)
</script>

<template>
  <div class="space-y-3">
    <AircraftImage :src="aircraft.fleet.image_url ?? null" class="h-28" />
    <div>
      <div class="flex items-center justify-between gap-2">
        <h3 class="font-mono text-base font-bold">
          {{ aircraft.registration }}
        </h3>
        <Badge :class="['border-transparent', kindBadge[kind].class]">
          {{ kindBadge[kind].label }}
        </Badge>
      </div>
      <p class="text-sm text-muted-foreground">
        {{ aircraft.fleet.manufacturer }} {{ aircraft.fleet.name }}
      </p>
    </div>
    <dl class="space-y-1 text-sm">
      <div v-for="row in rows" :key="row.label" class="flex justify-between">
        <dt class="text-foreground-2">{{ row.label }}</dt>
        <dd class="font-mono">{{ row.value }}</dd>
      </div>
    </dl>
    <p v-if="inUse" class="text-sm font-medium text-warn">{{ inUse }}</p>
    <Link
      :href="link.href"
      class="flex w-fit items-center gap-1 rounded-sm text-sm font-semibold text-primary-text outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50"
    >
      {{ link.label }} <ArrowRight class="size-3.5" aria-hidden="true" />
    </Link>
  </div>
</template>

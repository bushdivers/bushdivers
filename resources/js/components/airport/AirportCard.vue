<script setup lang="ts">
import { Deferred, useForm, usePage } from '@inertiajs/vue3'
import { Anchor, Star } from '@lucide/vue'
import { computed, ref } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { ft } from '@/lib/format'
import { rename } from '@/routes/airport'

import {
  type AirportInfo,
  type Metar,
  categoryBadge,
  isWater,
  runwaySurface,
  simTypeNames,
} from './airport'
import FuelOffers from './FuelOffers.vue'
import MetarSummary from './MetarSummary.vue'

/**
 * The airport you're looking at: what it is, its weather and its fuel.
 * Airport managers can rename it here.
 */
const props = defineProps<{ airport: AirportInfo; metar?: Metar | null }>()

const page = usePage()
const canRename = computed(
  () => page.props.auth.user?.user_roles.includes('airport_manager') ?? false
)

const renaming = ref(false)
const form = useForm({ airport: props.airport.identifier, newIcao: '' })

function submitRename() {
  form.post(rename.url(), { onSuccess: () => (renaming.value = false) })
}

const runway = computed(() => {
  const a = props.airport
  const parts = []
  if (a.longest_runway_length) {
    parts.push(
      `${runwaySurface(a.longest_runway_surface)} ${ft(a.longest_runway_length)}`
    )
  }
  if (a.altitude !== null) parts.push(`elev ${ft(a.altitude)}`)
  return parts.join(' · ')
})
</script>

<template>
  <section :aria-labelledby="`airport-${airport.id}`" class="space-y-4 p-4">
    <header>
      <div class="flex items-start justify-between gap-3">
        <h2
          :id="`airport-${airport.id}`"
          class="text-lg leading-tight font-bold"
        >
          {{ airport.name }}
        </h2>
        <Badge
          v-if="metar?.flight_category"
          :class="[
            'shrink-0 border-transparent',
            categoryBadge(metar.flight_category),
          ]"
        >
          {{ metar.flight_category }}
        </Badge>
      </div>
      <p class="text-sm text-muted-foreground">
        <span class="font-mono font-semibold text-foreground-2">{{
          airport.identifier
        }}</span>
        <template v-if="airport.country"> · {{ airport.country }}</template>
      </p>
      <p v-if="runway" class="mt-0.5 font-mono text-xs text-muted-foreground">
        {{ runway }}
      </p>

      <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="Airport tags">
        <li v-if="airport.is_hub">
          <Badge class="border-transparent bg-primary-soft text-primary-text">
            <Star class="size-3 fill-current" aria-hidden="true" />
            Hub
          </Badge>
        </li>
        <li v-if="isWater(airport)">
          <Badge class="border-transparent bg-info-soft text-info">
            <Anchor class="size-3" aria-hidden="true" />
            Water
          </Badge>
        </li>
        <li v-if="airport.is_thirdparty">
          <Badge class="border-transparent bg-sunken text-foreground-2">
            Third-party
          </Badge>
        </li>
        <li v-for="sim in airport.sim_type ?? []" :key="sim">
          <Badge class="border-transparent bg-sunken text-foreground-2">
            {{ simTypeNames[sim] ?? sim.toUpperCase() }}
          </Badge>
        </li>
      </ul>
    </header>

    <Deferred data="metar">
      <template #fallback>
        <p class="text-sm text-muted-foreground">Loading weather…</p>
      </template>
      <MetarSummary v-if="metar" :metar="metar" />
      <p v-else class="text-sm text-muted-foreground">
        No weather report near here.
      </p>
    </Deferred>

    <div>
      <h3
        class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
      >
        Fuel here
      </h3>
      <FuelOffers :airport="airport" />
    </div>

    <p class="border-t pt-3 text-sm text-muted-foreground">
      Pick a contract to see its route, load and destination.
    </p>

    <template v-if="canRename">
      <form
        v-if="renaming"
        class="space-y-2 border-t pt-3"
        @submit.prevent="submitRename"
      >
        <FormField
          id="new-icao"
          label="New ICAO code"
          :error="form.errors.newIcao"
        >
          <template #default="field">
            <Input
              :id="field.id"
              v-model="form.newIcao"
              class="font-mono uppercase"
              maxlength="8"
              autocomplete="off"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </template>
        </FormField>
        <div class="flex justify-end gap-2">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            @click="renaming = false"
          >
            Cancel
          </Button>
          <Button
            type="submit"
            variant="outline"
            size="sm"
            :disabled="form.processing"
          >
            Rename
          </Button>
        </div>
      </form>
      <Button
        v-else
        variant="ghost"
        size="sm"
        class="w-full text-muted-foreground"
        @click="renaming = true"
      >
        Rename airport
      </Button>
    </template>
  </section>
</template>

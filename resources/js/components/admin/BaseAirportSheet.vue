<script setup lang="ts">
import { Link, useForm, useHttp } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { count, nm } from '@/lib/format'
import { airport as airportPage } from '@/routes'
import { edit, show } from '@/routes/admin/airports/base'

import AdminSheet from './AdminSheet.vue'
import { type BaseAirport, lookupError } from './airports'

/**
 * Close or reopen a standard (non-hub, non-third-party) airport. Closing
 * moves the aircraft there, and those based there, to a nearby airport.
 */
const open = defineModel<boolean>('open', { required: true })

const icao = ref('')
const error = ref<string | null>(null)
const lookup = useHttp<Record<string, never>, BaseAirport>({})
const airport = ref<BaseAirport | null>(null)

async function find() {
  const code = icao.value.trim().toUpperCase()
  if (!code) return
  error.value = null
  airport.value = null
  try {
    airport.value = await lookup.get(show.url({ query: { icao: code } }))
  } catch (e) {
    const body = (e as { response?: { data?: unknown } }).response?.data
    error.value = lookupError(
      typeof body === 'string' ? body : undefined,
      'Lookup failed.'
    )
  }
}

const form = useForm<{
  icao: string
  closed: boolean
  reassign_to: number | null
}>({ icao: '', closed: true, reassign_to: null })
watch(airport, (a) => {
  form.clearErrors()
  form.reassign_to = a?.nearest[0]?.id ?? null
})
const affected = computed(() =>
  airport.value
    ? airport.value.current_aircraft_count + airport.value.home_aircraft_count
    : 0
)

function toggle() {
  const a = airport.value
  if (!a) return
  if (
    !a.closed &&
    !window.confirm(
      `Close ${a.identifier}? Its aircraft move to the airport you picked, and reopening won't move them back.`
    )
  )
    return
  form
    .transform((d) => ({
      ...d,
      icao: a.identifier,
      closed: !a.closed,
      reassign_to: a.closed ? null : d.reassign_to,
    }))
    .post(edit.url(), {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        // The code gains or loses its "[X]" prefix; look it up again.
        icao.value = a.closed
          ? a.identifier.replace(/^\[X\]-?/, '')
          : `[X]${a.identifier}`
        find()
      },
    })
}

watch(open, (o) => {
  if (!o) {
    icao.value = ''
    airport.value = null
    error.value = null
  }
})
</script>

<template>
  <AdminSheet
    v-model:open="open"
    title="Close or reopen an airport"
    description="For standard airports. Hubs and third-party airports can't be closed here."
  >
    <form class="flex items-end gap-2" novalidate @submit.prevent="find">
      <div class="flex-1 space-y-1.5">
        <label for="base-icao" class="text-sm font-medium">ICAO</label>
        <Input
          id="base-icao"
          v-model="icao"
          class="font-mono uppercase"
          maxlength="12"
          autocomplete="off"
          :aria-invalid="!!error"
          aria-describedby="base-icao-error"
        />
      </div>
      <Button type="submit" variant="outline" :disabled="lookup.processing"
        >Find</Button
      >
    </form>
    <p
      v-if="error"
      id="base-icao-error"
      class="mt-2 text-sm text-danger"
      role="alert"
    >
      {{ error }}
    </p>

    <div v-if="airport" class="mt-5 space-y-4">
      <div class="rounded-lg border p-3">
        <div class="flex items-center justify-between gap-2">
          <p class="font-mono font-semibold">{{ airport.identifier }}</p>
          <span
            :class="[
              'rounded-full px-2 py-0.5 text-xs font-semibold',
              airport.closed
                ? 'bg-danger-soft text-danger'
                : 'bg-good-soft text-good',
            ]"
            >{{ airport.closed ? 'Closed' : 'Open' }}</span
          >
        </div>
        <p class="text-sm">{{ airport.name }}</p>
        <p class="mt-1 text-[13px] text-muted-foreground">
          {{ count(airport.current_aircraft_count) }} aircraft there now ·
          {{ count(airport.home_aircraft_count) }} based there
        </p>
        <Link
          v-if="!airport.closed"
          :href="airportPage(airport.identifier)"
          class="mt-2 inline-block text-[13px] text-primary-text underline-offset-2 hover:underline"
          >Rename it on its airport page</Link
        >
      </div>

      <FormField
        v-if="!airport.closed"
        id="reassign_to"
        v-slot="field"
        label="Move aircraft to"
        :hint="
          affected
            ? 'Aircraft there and those based there move to this airport.'
            : 'Nothing to move now, but one is still needed.'
        "
        :error="form.errors.reassign_to"
      >
        <Select v-model="form.reassign_to">
          <SelectTrigger
            :id="field.id"
            class="w-full"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          >
            <SelectValue placeholder="Pick an airport" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem v-for="n in airport.nearest" :key="n.id" :value="n.id">
              <span class="font-mono">{{ n.identifier }}</span> · {{ n.name }} ·
              {{ nm(n.distance) }}
            </SelectItem>
          </SelectContent>
        </Select>
      </FormField>
    </div>

    <template #footer>
      <Button
        v-if="airport"
        :variant="airport.closed ? 'default' : 'destructive'"
        :disabled="form.processing || (!airport.closed && !form.reassign_to)"
        @click="toggle"
        >{{ airport.closed ? 'Reopen airport' : 'Close airport' }}</Button
      >
      <Button variant="outline" class="ml-auto" @click="open = false"
        >Close panel</Button
      >
    </template>
  </AdminSheet>
</template>

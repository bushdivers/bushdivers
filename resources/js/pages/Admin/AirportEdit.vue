<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft } from '@lucide/vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import { airportSizes, surfaceOptions } from '@/components/admin/airports'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { airports as airportsPage } from '@/routes/admin'
import { deleteMethod as destroy, store, update } from '@/routes/admin/airports'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Add or edit a third-party airport. Its code, position and country are
 * set when it's added and can't be changed afterwards.
 */
const props = defineProps<{
  airport: {
    id: number
    identifier: string
    name: string
    location: string | null
    country: string | null
    lat: number
    lon: number
    magneticVariance: number
    altitude: number | null
    size: number | null
    runwayLength: number | null
    runwayWidth: number | null
    surface: string | null
    avgas: boolean
    jet: boolean
  } | null
  countries: { name: string; code: string }[]
}>()

const a = props.airport
const form = useForm({
  identifier: '',
  country_code: '',
  lat: undefined as number | undefined,
  lon: undefined as number | undefined,
  name: a?.name ?? '',
  location: a?.location ?? '',
  magnetic_variance: a?.magneticVariance ?? 0,
  altitude: a?.altitude ?? undefined,
  size: a?.size ?? undefined,
  longest_runway_length: a?.runwayLength ?? undefined,
  longest_runway_width: a?.runwayWidth ?? undefined,
  longest_runway_surface: a?.surface ?? '',
  has_avgas: a?.avgas ?? false,
  has_jetfuel: a?.jet ?? false,
})

function save() {
  if (a) {
    // The update ignores code, position and country.
    form.post(update.url(a.id), { preserveScroll: true })
  } else {
    form
      .transform((d) => ({
        ...d,
        identifier: d.identifier.trim().toUpperCase(),
        country:
          props.countries.find((c) => c.code === d.country_code)?.name ?? null,
      }))
      .post(store.url(), { preserveScroll: true })
  }
}

function remove() {
  if (a && window.confirm(`Delete ${a.identifier}? This can't be undone.`))
    router.delete(destroy.url(a.id))
}

const numbers = [
  { key: 'altitude', label: 'Elevation (ft)' },
  { key: 'magnetic_variance', label: 'Magnetic variation (°)' },
  { key: 'longest_runway_length', label: 'Longest runway (ft)' },
  { key: 'longest_runway_width', label: 'Runway width (ft)' },
] as const

const card = 'rounded-2xl border bg-card p-5 shadow-card'
const legend =
  'mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const grid = 'grid gap-4 sm:grid-cols-2 lg:grid-cols-3'
</script>

<template>
  <Head :title="a ? `Edit ${a.identifier}` : 'Add airport'" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      :title="a ? `Edit ${a.identifier}` : 'Add a third-party airport'"
      :description="
        a
          ? `${a.name}${a.country ? `, ${a.country}` : ''} · ${a.lat.toFixed(4)}, ${a.lon.toFixed(4)}`
          : 'For airfields the sim data doesn’t have. Code, position and country can’t be changed later.'
      "
    >
      <Button variant="outline" as-child>
        <Link :href="airportsPage()">
          <ArrowLeft aria-hidden="true" /> All airports
        </Link>
      </Button>
    </AdminHeader>

    <form
      :class="[card, 'max-w-4xl space-y-6']"
      novalidate
      @submit.prevent="save"
    >
      <fieldset v-if="!a">
        <legend :class="legend">Where it is</legend>
        <div :class="grid">
          <FormField
            id="identifier"
            v-slot="field"
            label="ICAO"
            hint="Up to 5 letters or digits."
            :error="form.errors.identifier"
          >
            <Input
              :id="field.id"
              v-model="form.identifier"
              class="font-mono uppercase"
              maxlength="5"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="lat"
            v-slot="field"
            label="Latitude"
            :error="form.errors.lat"
          >
            <Input
              :id="field.id"
              v-model.number="form.lat"
              type="number"
              step="any"
              class="font-mono"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="lon"
            v-slot="field"
            label="Longitude"
            :error="form.errors.lon"
          >
            <Input
              :id="field.id"
              v-model.number="form.lon"
              type="number"
              step="any"
              class="font-mono"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="country_code"
            v-slot="field"
            label="Country"
            :error="form.errors.country_code"
          >
            <Select v-model="form.country_code">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              >
                <SelectValue placeholder="Pick a country" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="c in countries"
                  :key="`${c.code}-${c.name}`"
                  :value="c.code"
                >
                  {{ c.name }}
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>
        </div>
      </fieldset>

      <fieldset>
        <legend :class="legend">Details</legend>
        <div :class="grid">
          <FormField
            id="name"
            v-slot="field"
            label="Name"
            :error="form.errors.name"
          >
            <Input
              :id="field.id"
              v-model="form.name"
              maxlength="255"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="location"
            v-slot="field"
            label="Place"
            hint="Town or region."
            :error="form.errors.location"
          >
            <Input
              :id="field.id"
              v-model="form.location"
              maxlength="255"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="size"
            v-slot="field"
            label="Size"
            :error="form.errors.size"
          >
            <Select v-model="form.size">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              >
                <SelectValue placeholder="Pick a size" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="(label, value) in airportSizes"
                  :key="value"
                  :value="Number(value)"
                >
                  {{ label }}
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>
          <FormField
            v-for="n in numbers"
            :id="n.key"
            :key="n.key"
            v-slot="field"
            :label="n.label"
            :error="form.errors[n.key]"
          >
            <Input
              :id="field.id"
              v-model.number="form[n.key]"
              type="number"
              :step="n.key === 'magnetic_variance' ? 'any' : '1'"
              class="font-mono"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
          <FormField
            id="longest_runway_surface"
            v-slot="field"
            label="Runway surface"
            :error="form.errors.longest_runway_surface"
          >
            <Select v-model="form.longest_runway_surface">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              >
                <SelectValue placeholder="Pick a surface" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="s in surfaceOptions"
                  :key="s.value"
                  :value="s.value"
                >
                  {{ s.label }}
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>
        </div>
        <div class="mt-4 flex flex-wrap gap-6">
          <div class="flex items-center gap-3">
            <Switch id="has_avgas" v-model="form.has_avgas" />
            <Label for="has_avgas" class="font-normal">Sells 100LL</Label>
          </div>
          <div class="flex items-center gap-3">
            <Switch id="has_jetfuel" v-model="form.has_jetfuel" />
            <Label for="has_jetfuel" class="font-normal">Sells Jet A</Label>
          </div>
        </div>
      </fieldset>

      <div class="flex flex-wrap items-center gap-2 border-t pt-4">
        <Button type="submit" :disabled="form.processing">
          {{ a ? 'Save changes' : 'Add airport' }}
        </Button>
        <Button variant="outline" as-child>
          <Link :href="airportsPage()">Cancel</Link>
        </Button>
        <Button
          v-if="a"
          type="button"
          variant="outline"
          class="ml-auto border-danger text-danger hover:text-danger"
          @click="remove"
          >Delete airport</Button
        >
      </div>
    </form>
  </div>
</template>

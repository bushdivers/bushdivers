<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft } from '@lucide/vue'
import { computed, ref, watch } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import {
  type AdminFleet,
  type AdminLivery,
  fileSize,
  simLabels,
} from '@/components/admin/fleet'
import FleetImageForm from '@/components/admin/FleetImageForm.vue'
import LiverySheet from '@/components/admin/LiverySheet.vue'
import FormField from '@/components/forms/FormField.vue'
import { Badge } from '@/components/ui/badge'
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
import { count, lb, money, nm } from '@/lib/format'
import { fleet as fleetList } from '@/routes/admin'
import { deleteMethod as deleteType, store, update } from '@/routes/admin/fleet'
import {
  create as createVariant,
  deleteMethod as deleteVariant,
  edit as editVariant,
} from '@/routes/admin/fleet/variant'

defineOptions({ layout: [AppLayout, AdminLayout] })

/**
 * Add or edit an aircraft type: what it is, how it flies and where it's
 * used and sold. Once saved it gets images, liveries and variants (the
 * seats, payload and fuel dispatch checks against).
 */
const props = defineProps<{
  fleet: AdminFleet | null
  manufacturers: { id: number; name: string }[]
  categories: { value: number; label: string }[]
}>()

const f = props.fleet
const form = useForm({
  type: f?.type ?? '',
  name: f?.name ?? '',
  manufacturer: f?.manufacturer ?? '',
  manufacturer_id: f?.manufacturerId ?? null,
  aircraft_type: f?.aircraftType ?? 1,
  has_floats: f?.hasFloats ?? false,
  powerplants: f?.powerplants ?? '',
  engines: f?.engines ?? 1,
  tbo_mins: f?.tboHours ?? 2000,
  fuel: f?.fuelType ?? 1,
  ceiling: f?.ceiling ?? 0,
  cruise: f?.cruise ?? 0,
  size: f?.size ?? 'S',
  company_fleet: f?.companyFleet ?? false,
  is_rental: f?.isRental ?? false,
  rental_cost: f?.rentalCost ?? 0,
  rental_size: f?.rentalNeedsLargeAirport ?? false,
  hq: f?.hq ?? '',
  can_purchase_new: f?.canPurchaseNew ?? false,
  new_price: f?.newPrice ?? undefined,
  used_low_price: f?.usedLowPrice ?? undefined,
  used_high_price: f?.usedHighPrice ?? undefined,
})

// Picking the maker fills in the shown name, unless it's been changed.
watch(
  () => form.manufacturer_id,
  (id, before) => {
    const name = (i: number | null) =>
      props.manufacturers.find((m) => m.id === i)?.name ?? ''
    if (!form.manufacturer || form.manufacturer === name(before))
      form.manufacturer = name(id)
  }
)

function save() {
  form
    .transform((d) => ({ ...d, hq: d.hq.trim().toUpperCase() }))
    .post(f ? update.url(f.id) : store.url(), { preserveScroll: true })
}

function removeVariant(id: number) {
  if (f)
    router.delete(deleteVariant.url({ id: f.id, variantId: id }), {
      preserveScroll: true,
    })
}
function removeType() {
  if (
    f &&
    window.confirm(`Delete ${f.name}? Only types never used can be deleted.`)
  )
    router.delete(deleteType.url(f.id))
}

// `undefined` closed, `null` adding, otherwise the livery being edited.
const livery = ref<AdminLivery | null | undefined>(undefined)
const liveryOpen = computed({
  get: () => livery.value !== undefined,
  set: (open) => {
    if (!open) livery.value = undefined
  },
})

const card = 'rounded-2xl border bg-card p-5 shadow-card'
const legend =
  'mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const grid = 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3'
const switchRow = 'flex items-center gap-3'
const th =
  'px-3 py-2 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const td = 'px-3 py-2 align-middle'
</script>

<template>
  <Head :title="f ? `Edit ${f.name}` : 'Add aircraft type'" />
  <div class="space-y-4">
    <AdminHeader
      group="Fleet & places"
      :title="f ? `Edit aircraft type: ${f.name}` : 'Add aircraft type'"
      :description="
        f
          ? 'Changes apply to every aircraft of this type.'
          : 'Save the type first; then add its variants, images and liveries.'
      "
    >
      <Button variant="outline" as-child>
        <Link :href="fleetList({ query: { tab: 'types' } })">
          <ArrowLeft aria-hidden="true" /> All aircraft types
        </Link>
      </Button>
    </AdminHeader>

    <p
      v-if="f && f.variants.length === 0"
      class="rounded-lg bg-warn-soft px-4 py-2.5 text-sm text-warn"
    >
      No variants yet. The type is hidden from the marketplace and rentals until
      it has one.
    </p>

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]">
      <form :class="[card, 'space-y-6']" novalidate @submit.prevent="save">
        <fieldset>
          <legend :class="legend">Identity</legend>
          <div :class="grid">
            <FormField
              id="type"
              v-slot="field"
              label="ICAO type code"
              :error="form.errors.type"
            >
              <Input
                :id="field.id"
                v-model="form.type"
                class="font-mono uppercase"
                maxlength="10"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="name"
              v-slot="field"
              label="Model name"
              :error="form.errors.name"
            >
              <Input
                :id="field.id"
                v-model="form.name"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="manufacturer_id"
              v-slot="field"
              label="Manufacturer"
              hint="Missing? Add it under Manufacturers."
              :error="form.errors.manufacturer_id"
            >
              <Select v-model="form.manufacturer_id">
                <SelectTrigger
                  :id="field.id"
                  class="w-full"
                  :aria-invalid="field.invalid"
                  :aria-describedby="field.describedby"
                >
                  <SelectValue placeholder="Pick a manufacturer" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="m in manufacturers"
                    :key="m.id"
                    :value="m.id"
                  >
                    {{ m.name }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </FormField>
            <FormField
              id="manufacturer"
              v-slot="field"
              label="Maker as shown"
              hint="Before the model name, e.g. “Cessna” in Cessna 208."
              :error="form.errors.manufacturer"
            >
              <Input
                :id="field.id"
                v-model="form.manufacturer"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="aircraft_type"
              v-slot="field"
              label="Category"
              :error="form.errors.aircraft_type"
            >
              <Select v-model="form.aircraft_type">
                <SelectTrigger
                  :id="field.id"
                  class="w-full"
                  :aria-invalid="field.invalid"
                  :aria-describedby="field.describedby"
                >
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="c in categories"
                    :key="c.value"
                    :value="c.value"
                  >
                    {{ c.label }}
                  </SelectItem>
                </SelectContent>
              </Select>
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
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="S">Small</SelectItem>
                  <SelectItem value="M">Medium</SelectItem>
                  <SelectItem value="L">Large</SelectItem>
                </SelectContent>
              </Select>
            </FormField>
          </div>
          <div :class="[switchRow, 'mt-4']">
            <Switch id="has_floats" v-model="form.has_floats" />
            <Label for="has_floats" class="font-normal"
              >Has a float version</Label
            >
          </div>
        </fieldset>

        <fieldset>
          <legend :class="legend">Performance</legend>
          <div :class="grid">
            <FormField
              id="engines"
              v-slot="field"
              label="Engines"
              :error="form.errors.engines"
            >
              <Input
                :id="field.id"
                v-model.number="form.engines"
                type="number"
                min="1"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="powerplants"
              v-slot="field"
              label="Engine"
              hint="e.g. PT6A-114A"
              :error="form.errors.powerplants"
            >
              <Input
                :id="field.id"
                v-model="form.powerplants"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="fuel"
              v-slot="field"
              label="Fuel"
              :error="form.errors.fuel"
            >
              <Select v-model="form.fuel">
                <SelectTrigger
                  :id="field.id"
                  class="w-full"
                  :aria-invalid="field.invalid"
                  :aria-describedby="field.describedby"
                >
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem :value="1">100LL</SelectItem>
                  <SelectItem :value="2">Jet A</SelectItem>
                </SelectContent>
              </Select>
            </FormField>
            <FormField
              id="tbo_mins"
              v-slot="field"
              label="Engine TBO (hours)"
              :error="form.errors.tbo_mins"
            >
              <Input
                :id="field.id"
                v-model.number="form.tbo_mins"
                type="number"
                min="1"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="cruise"
              v-slot="field"
              label="Cruise speed (kt)"
              :error="form.errors.cruise"
            >
              <Input
                :id="field.id"
                v-model.number="form.cruise"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="ceiling"
              v-slot="field"
              label="Service ceiling (ft)"
              :error="form.errors.ceiling"
            >
              <Input
                :id="field.id"
                v-model.number="form.ceiling"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
          </div>
        </fieldset>

        <fieldset>
          <legend :class="legend">Where it's used</legend>
          <div :class="grid">
            <FormField
              id="hq"
              v-slot="field"
              label="Maker's HQ"
              hint="ICAO. New aircraft are delivered here."
              :error="form.errors.hq"
            >
              <Input
                :id="field.id"
                v-model="form.hq"
                class="font-mono uppercase"
                maxlength="7"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
          </div>
          <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div :class="switchRow">
              <Switch id="company_fleet" v-model="form.company_fleet" />
              <Label for="company_fleet" class="font-normal"
                >In the company fleet</Label
              >
            </div>
            <div :class="switchRow">
              <Switch id="is_rental" v-model="form.is_rental" />
              <Label for="is_rental" class="font-normal"
                >Pilots can rent it</Label
              >
            </div>
            <div :class="switchRow">
              <Switch
                id="rental_size"
                v-model="form.rental_size"
                :disabled="!form.is_rental"
              />
              <Label for="rental_size" class="font-normal"
                >Rentals only at large airports</Label
              >
            </div>
          </div>
          <div v-if="form.is_rental" :class="[grid, 'mt-4']">
            <FormField
              id="rental_cost"
              v-slot="field"
              label="Rental per hour"
              :error="form.errors.rental_cost"
            >
              <Input
                :id="field.id"
                v-model.number="form.rental_cost"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
          </div>
        </fieldset>

        <fieldset>
          <legend :class="legend">Marketplace prices</legend>
          <div :class="switchRow">
            <Switch id="can_purchase_new" v-model="form.can_purchase_new" />
            <Label for="can_purchase_new" class="font-normal"
              >Sold new in the marketplace</Label
            >
          </div>
          <div :class="[grid, 'mt-4']">
            <FormField
              id="new_price"
              v-slot="field"
              label="Price new"
              :error="form.errors.new_price"
            >
              <Input
                :id="field.id"
                v-model.number="form.new_price"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="used_low_price"
              v-slot="field"
              label="Used, from"
              :error="form.errors.used_low_price"
            >
              <Input
                :id="field.id"
                v-model.number="form.used_low_price"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="used_high_price"
              v-slot="field"
              label="Used, up to"
              :error="form.errors.used_high_price"
            >
              <Input
                :id="field.id"
                v-model.number="form.used_high_price"
                type="number"
                min="0"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
          </div>
        </fieldset>

        <div class="flex flex-wrap items-center gap-2 border-t pt-4">
          <Button type="submit" :disabled="form.processing">
            {{ f ? 'Save changes' : 'Add aircraft type' }}
          </Button>
          <Button variant="outline" as-child>
            <Link :href="fleetList({ query: { tab: 'types' } })">Cancel</Link>
          </Button>
          <Button
            v-if="f"
            type="button"
            variant="outline"
            class="ml-auto border-danger text-danger hover:text-danger"
            @click="removeType"
            >Delete type</Button
          >
        </div>
      </form>

      <div v-if="f" class="space-y-4">
        <section :class="[card, 'space-y-5']">
          <h2 class="text-sm font-bold">Pictures</h2>
          <FleetImageForm
            :fleet-id="f.id"
            kind="fleet"
            title="Flight image"
            :image="f.image"
          />
          <FleetImageForm
            :fleet-id="f.id"
            kind="marketplace"
            title="Showroom image"
            :image="f.showroomImage"
          />
        </section>

        <section :class="card">
          <div class="mb-2 flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold">Liveries</h2>
            <Button size="sm" variant="outline" @click="livery = null"
              >Add livery</Button
            >
          </div>
          <p
            v-if="f.liveries.length === 0"
            class="text-sm text-muted-foreground"
          >
            No liveries yet.
          </p>
          <ul v-else class="divide-y">
            <li
              v-for="l in f.liveries"
              :key="l.id"
              class="flex items-center gap-2 py-2 text-sm"
            >
              <div class="min-w-0 flex-1">
                <a
                  :href="l.url"
                  target="_blank"
                  rel="noopener"
                  class="block truncate font-medium hover:underline"
                  >{{ l.name ?? l.url }}</a
                >
                <p class="text-xs text-muted-foreground">
                  {{
                    [
                      l.author,
                      l.sims.map((s) => simLabels[s] ?? s).join(', '),
                      l.size ? fileSize(l.size) : 'Link',
                    ]
                      .filter(Boolean)
                      .join(' · ')
                  }}
                </p>
              </div>
              <Button size="sm" variant="ghost" @click="livery = l">
                Edit<span class="sr-only"> {{ l.name }}</span>
              </Button>
            </li>
          </ul>
        </section>
      </div>
    </div>

    <section v-if="f" :class="[card, 'p-0']">
      <div class="flex items-center justify-between gap-2 px-5 pt-4 pb-3">
        <div>
          <h2 class="text-sm font-bold">Variants</h2>
          <p class="text-[13px] text-muted-foreground">
            Seats, payload and fuel for each version. Dispatch checks against
            them; the default is used when nothing else is picked.
          </p>
        </div>
        <Button size="sm" variant="outline" as-child>
          <Link :href="createVariant(f.id)">Add variant</Link>
        </Button>
      </div>
      <div class="overflow-x-auto border-t">
        <table class="w-full text-sm">
          <thead class="border-b bg-surface-2">
            <tr>
              <th :class="th">Variant</th>
              <th :class="th">Seats</th>
              <th :class="th">Payload</th>
              <th :class="[th, 'hidden md:table-cell']">Fuel</th>
              <th :class="[th, 'hidden md:table-cell']">Range</th>
              <th :class="[th, 'hidden lg:table-cell']">MTOW / ZFW</th>
              <th :class="[th, 'hidden lg:table-cell']">Extra price</th>
              <th :class="th">Sims</th>
              <th :class="th"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-if="f.variants.length === 0">
              <td :class="[td, 'text-muted-foreground']" colspan="9">
                No variants yet.
              </td>
            </tr>
            <tr v-for="v in f.variants" :key="v.id">
              <td :class="td">
                <span class="font-medium">{{ v.name }}</span>
                <Badge
                  v-if="v.isDefault"
                  class="ml-2 border-transparent bg-good-soft text-good"
                  >Default</Badge
                >
              </td>
              <td :class="[td, 'font-mono']">{{ v.pax }}</td>
              <td :class="[td, 'font-mono whitespace-nowrap']">
                {{ lb(v.cargo) }}
              </td>
              <td
                :class="[
                  td,
                  'hidden font-mono whitespace-nowrap md:table-cell',
                ]"
              >
                {{ count(v.fuel) }} gal
              </td>
              <td
                :class="[
                  td,
                  'hidden font-mono whitespace-nowrap md:table-cell',
                ]"
              >
                {{ nm(v.range) }}
              </td>
              <td
                :class="[
                  td,
                  'hidden font-mono whitespace-nowrap lg:table-cell',
                ]"
              >
                {{ count(v.mtow) }} / {{ count(v.zfw) }} lb
              </td>
              <td :class="[td, 'hidden font-mono lg:table-cell']">
                {{ v.extraPrice ? money(v.extraPrice) : '—' }}
              </td>
              <td :class="[td, 'text-xs']">
                {{ v.sims.map((s) => simLabels[s] ?? s).join(', ') || 'Any' }}
              </td>
              <td :class="[td, 'w-0 text-right whitespace-nowrap']">
                <Button size="sm" variant="ghost" as-child>
                  <Link :href="editVariant({ id: f.id, variantId: v.id })"
                    >Edit<span class="sr-only"> {{ v.name }}</span></Link
                  >
                </Button>
                <Button
                  v-if="!v.isDefault && f.variants.length > 1"
                  size="sm"
                  variant="ghost"
                  class="text-danger hover:text-danger"
                  @click="removeVariant(v.id)"
                  >Delete<span class="sr-only"> {{ v.name }}</span></Button
                >
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <LiverySheet
      v-if="f"
      v-model:open="liveryOpen"
      :fleet-id="f.id"
      :livery="livery ?? null"
    />
  </div>
</template>

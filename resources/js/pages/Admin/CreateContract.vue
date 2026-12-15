<script setup lang="ts">
import { Head, useForm, useHttp } from '@inertiajs/vue3'
import { watchDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import AdminHeader from '@/components/admin/AdminHeader.vue'
import FormField from '@/components/forms/FormField.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { count, lb, money, nm } from '@/lib/format'
import { create, preview } from '@/routes/admin/dispatch'

defineOptions({ layout: [AppLayout, AdminLayout] })

type Kind = 'cargo' | 'passenger'

interface CargoTypeOption {
  id: number
  name: string
  kind: Kind
  minSplit: number
}

interface AirportSummary {
  icao: string
  name: string
  location: string
}

interface Preview {
  from: AirportSummary | null
  to: AirportSummary | null
  distance: number | null
  basePay: number | null
}

/**
 * Staff post contracts by hand: what, how much, how many copies and
 * between which airports. Pay and expiry are generated as for any
 * contract; the preview shows the pay before the short-expiry bonus.
 */
const props = defineProps<{
  cargoTypes: CargoTypeOption[]
  maxCopies: number
  maxQty: number
}>()

const kind = ref<Kind>('cargo')
const typesOfKind = computed(() =>
  props.cargoTypes.filter((c) => c.kind === kind.value)
)

const form = useForm({
  cargo_type_id: typesOfKind.value[0]?.id ?? null,
  cargo_qty: 800,
  copies: 1,
  source_airport_id: '',
  destination_airport_id: '',
})

watch(kind, (k) => {
  form.cargo_type_id = typesOfKind.value[0]?.id ?? null
  form.cargo_qty = k === 'cargo' ? 800 : 4
})

const cargoType = computed(
  () => props.cargoTypes.find((c) => c.id === form.cargo_type_id) ?? null
)
const unit = computed(() => (kind.value === 'cargo' ? 'lb' : 'pax'))

const lookup = useHttp<Record<string, never>, Preview>({})
const shown = computed<Preview>(
  () =>
    lookup.response ?? { from: null, to: null, distance: null, basePay: null }
)

function refreshPreview() {
  lookup.cancel()
  lookup
    .get(
      preview.url({
        query: {
          from: form.source_airport_id,
          to: form.destination_airport_id,
          cargo_type_id: form.cargo_type_id ?? '',
          qty: form.cargo_qty,
        },
      })
    )
    .catch(() => {
      // The preview is a guide only; the form still validates on submit.
    })
}
watchDebounced(
  () => [
    form.source_airport_id,
    form.destination_airport_id,
    form.cargo_type_id,
    form.cargo_qty,
  ],
  refreshPreview,
  { debounce: 300 }
)

const load = computed(() =>
  kind.value === 'cargo'
    ? `${lb(form.cargo_qty || 0)} ${cargoType.value?.name.toLowerCase() ?? ''}`
    : `${count(form.cargo_qty || 0)} ${cargoType.value?.name.toLowerCase() ?? 'passengers'}`
)

function submit() {
  form
    .transform((d) => ({
      ...d,
      source_airport_id: d.source_airport_id.trim().toUpperCase(),
      destination_airport_id: d.destination_airport_id.trim().toUpperCase(),
    }))
    .post(create.url(), { preserveScroll: true })
}

const card = 'rounded-2xl border bg-card shadow-card'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const row = 'flex items-baseline justify-between gap-3 py-2 text-sm'
</script>

<template>
  <Head title="Contract creator" />
  <div class="space-y-4">
    <AdminHeader
      group="Operations"
      title="Contract creator"
      description="Post contracts by hand, for events, missions or to seed a quiet airport."
    />

    <form
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]"
      novalidate
      @submit.prevent="submit"
    >
      <section :class="[card, 'space-y-5 p-6']">
        <h2 class="text-base font-bold">New contract</h2>

        <fieldset class="space-y-3">
          <legend :class="[eyebrow, 'mb-2']">What</legend>
          <SegmentedControl
            v-model="kind"
            label="Contract type"
            :options="[
              { value: 'cargo', label: 'Cargo' },
              { value: 'passenger', label: 'Passengers' },
            ]"
          />
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField
              id="cargo_type_id"
              v-slot="field"
              :label="kind === 'cargo' ? 'Cargo type' : 'Passenger type'"
              :error="form.errors.cargo_type_id"
            >
              <Select v-model="form.cargo_type_id">
                <SelectTrigger
                  :id="field.id"
                  class="w-full"
                  :aria-invalid="field.invalid"
                  :aria-describedby="field.describedby"
                >
                  <SelectValue placeholder="Pick a type" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="c in typesOfKind"
                    :key="c.id"
                    :value="c.id"
                  >
                    {{ c.name }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </FormField>
            <FormField
              id="cargo_qty"
              v-slot="field"
              :label="kind === 'cargo' ? 'Weight (lb)' : 'Passengers'"
              :hint="
                cargoType && cargoType.minSplit > 1
                  ? `Per contract. Splits into loads of ${cargoType.minSplit} ${unit}.`
                  : 'Per contract.'
              "
              :error="form.errors.cargo_qty"
            >
              <Input
                :id="field.id"
                v-model.number="form.cargo_qty"
                type="number"
                min="1"
                :max="maxQty"
                class="font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="copies"
              v-slot="field"
              label="How many contracts"
              hint="Identical copies, so several pilots can take one."
              :error="form.errors.copies"
            >
              <Select v-model="form.copies">
                <SelectTrigger
                  :id="field.id"
                  class="w-full"
                  :aria-invalid="field.invalid"
                  :aria-describedby="field.describedby"
                >
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="n in maxCopies" :key="n" :value="n">
                    {{ n }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </FormField>
          </div>
        </fieldset>

        <fieldset class="space-y-3">
          <legend :class="[eyebrow, 'mb-2']">Route</legend>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField
              id="source_airport_id"
              v-slot="field"
              label="Start airport"
              :hint="
                shown.from
                  ? `${shown.from.name}${shown.from.location ? `, ${shown.from.location}` : ''}`
                  : 'ICAO code'
              "
              :error="form.errors.source_airport_id"
            >
              <Input
                :id="field.id"
                v-model="form.source_airport_id"
                class="font-mono uppercase"
                maxlength="7"
                autocomplete="off"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
            <FormField
              id="destination_airport_id"
              v-slot="field"
              label="End airport"
              :hint="
                shown.to
                  ? `${shown.to.name}${shown.to.location ? `, ${shown.to.location}` : ''}${shown.distance !== null ? ` · ${nm(shown.distance)}` : ''}`
                  : 'ICAO code'
              "
              :error="form.errors.destination_airport_id"
            >
              <Input
                :id="field.id"
                v-model="form.destination_airport_id"
                class="font-mono uppercase"
                maxlength="7"
                autocomplete="off"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              />
            </FormField>
          </div>
        </fieldset>
      </section>

      <div class="space-y-3 lg:sticky lg:top-16">
        <section :class="[card, 'overflow-hidden']" aria-live="polite">
          <div
            class="flex items-center justify-between border-b bg-surface-2 px-4 py-2.5"
          >
            <h2 :class="eyebrow">Preview</h2>
            <span class="font-mono text-xs font-semibold text-primary-text"
              >× {{ form.copies }}</span
            >
          </div>
          <div class="p-4">
            <div class="flex items-center gap-2 font-mono">
              <span class="text-[26px] font-semibold">{{
                shown.from?.icao ?? '····'
              }}</span>
              <span
                class="flex flex-1 items-center gap-1.5 text-xs text-muted-foreground"
              >
                <span class="flex-1 border-t border-dashed" />
                {{ shown.distance !== null ? nm(shown.distance) : '' }}
                <span class="flex-1 border-t border-dashed" />
              </span>
              <span class="text-[26px] font-semibold text-primary-text">{{
                shown.to?.icao ?? '····'
              }}</span>
            </div>
            <div
              class="flex justify-between gap-3 text-xs text-muted-foreground"
            >
              <span class="truncate">{{ shown.from?.name }}</span>
              <span class="truncate text-right">{{ shown.to?.name }}</span>
            </div>
            <dl class="mt-3 divide-y border-t">
              <div :class="row">
                <dt class="text-muted-foreground">Load</dt>
                <dd class="text-right font-mono">{{ load }}</dd>
              </div>
              <div :class="row">
                <dt class="text-muted-foreground">Pay</dt>
                <dd class="text-right font-mono">
                  {{
                    shown.basePay === null
                      ? '—'
                      : `from ${money(shown.basePay)} each`
                  }}
                </dd>
              </div>
              <div :class="row">
                <dt class="text-muted-foreground">Expires</dt>
                <dd class="text-right font-mono">in 1–8 days</dd>
              </div>
            </dl>
            <p class="mt-2 text-xs text-muted-foreground">
              Expiry is picked at random for each contract, as for generated
              ones. The sooner it expires, the more it pays.
            </p>
          </div>
        </section>
        <Button
          type="submit"
          class="h-11 w-full text-[15px]"
          :disabled="form.processing"
        >
          Create {{ form.copies }}
          {{ form.copies === 1 ? 'contract' : 'contracts' }}
        </Button>
        <p class="text-center text-xs text-muted-foreground">
          Contracts appear on Find contracts straight away.
        </p>
      </div>
    </form>
  </div>
</template>

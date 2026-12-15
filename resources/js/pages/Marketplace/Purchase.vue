<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import type { AircraftHealth } from '@/components/aircraft/aircraft'
import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import FormField from '@/components/forms/FormField.vue'
import {
  type Invoice,
  changesRegistration,
  usedInvoice,
} from '@/components/marketplace/marketplace'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { hours, money, shortDate } from '@/lib/format'
import { marketplace } from '@/routes'
import { mine } from '@/routes/aircraft'
import { purchase } from '@/routes/marketplace'
import { used as typePage } from '@/routes/marketplace/list'

/**
 * The invoice for buying an aircraft, new or used, and the details to
 * complete it: registration, home base and, for new, where to take
 * delivery; for used, an optional pre-purchase inspection. The server
 * prices the purchase again when it's paid.
 */
interface DeliveryOption {
  icao: string
  name: string
  isHq: boolean
  invoice: Invoice
}

const props = defineProps<{
  buyer: 'user' | 'admin'
  balance: number
  here: { icao: string; name: string }
  hubs: { icao: string; name: string }[] | null
  purchaseType: 'new' | 'used'
  fleet: { id: number; name: string; type: string; imageUrl: string | null }
  // New
  variant?: { id: number; name: string; isDefault: boolean } | null
  delivery?: DeliveryOption[]
  // Used
  aircraft?: {
    id: number
    registration: string
    location: { icao: string; name: string }
    airframeMins: number
    health: AircraftHealth
    variant: string | null
  }
  invoice?: Invoice
  fees?: { reRegistration: number; inspection: number }
}>()

const isNew = computed(() => props.purchaseType === 'new')

// New: where to take delivery.
const deliverTo = ref(props.delivery?.[0]?.icao ?? '')
const deliveryOption = computed(() =>
  props.delivery?.find((d) => d.icao === deliverTo.value)
)

const form = useForm({
  purchaseType: props.purchaseType,
  id: isNew.value ? props.fleet.id : (props.aircraft?.id ?? 0),
  variant: props.variant?.id ?? null,
  deliveryIcao: '',
  reg: props.aircraft?.registration ?? '',
  hub: props.buyer === 'admin' ? '' : props.here.icao,
  inspection: false,
})

const invoice = computed<Invoice>(() => {
  if (isNew.value)
    return deliveryOption.value?.invoice ?? { lines: [], total: 0 }
  return usedInvoice(
    props.invoice ?? { lines: [], total: 0 },
    props.fees ?? { reRegistration: 0, inspection: 0 },
    {
      reRegister: changesRegistration(
        props.aircraft?.registration ?? '',
        form.reg
      ),
      inspection: form.inspection,
    }
  )
})

const balanceAfter = computed(() => props.balance - invoice.value.total)
const understood = ref(false)
const canPay = computed(
  () =>
    understood.value &&
    balanceAfter.value >= 0 &&
    form.reg.trim() !== '' &&
    form.hub.trim() !== '' &&
    !form.processing
)

function pay() {
  form.deliveryIcao = isNew.value ? deliverTo.value : ''
  form.reg = form.reg.trim().toUpperCase()
  form.hub = form.hub.trim().toUpperCase()
  form.submit(purchase(props.buyer))
}

const title = computed(() =>
  isNew.value
    ? `New ${props.fleet.name}`
    : `${props.aircraft?.registration} · ${props.fleet.name}`
)
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="`Buy ${title}`" />

  <div class="space-y-4">
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
      <Link
        :href="mine()"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >My aircraft</Link
      >
      /
      <Link
        :href="marketplace(buyer)"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >Marketplace</Link
      >
      /
      <Link
        :href="typePage({ fleet: fleet.id, buyer })"
        class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >{{ fleet.name }}</Link
      >
      / <span aria-current="page">Invoice</span>
    </nav>

    <h1 class="text-[22px] font-bold">
      Buy {{ title }}
      <span
        v-if="buyer === 'admin'"
        class="text-base font-normal text-foreground-2"
        >for the Bush Divers fleet</span
      >
    </h1>

    <div class="grid items-start gap-4 lg:grid-cols-[1fr_360px]">
      <!-- Invoice -->
      <section
        aria-labelledby="invoice-title"
        class="overflow-hidden rounded-2xl border bg-card shadow-card"
      >
        <div class="flex gap-4 border-b p-4">
          <AircraftImage :src="fleet.imageUrl" class="h-20 w-32 shrink-0" />
          <div class="min-w-0">
            <p :class="[eyebrow, 'text-primary-text']">
              {{ isNew ? 'Factory new' : 'Used' }}
            </p>
            <h2 id="invoice-title" class="text-lg font-bold">
              {{ fleet.name }}
            </h2>
            <p class="text-sm text-foreground-2">
              <span class="font-mono">{{ fleet.type }}</span>
              <template v-if="isNew && variant && !variant.isDefault">
                · {{ variant.name }}</template
              >
              <template v-if="aircraft">
                · <span class="font-mono">{{ aircraft.registration }}</span>
                at
                <span class="font-mono">{{ aircraft.location.icao }}</span>
                <template v-if="aircraft.variant">
                  · {{ aircraft.variant }} fitted</template
                >
              </template>
            </p>
          </div>
        </div>

        <dl
          v-if="aircraft"
          class="grid grid-cols-3 gap-2 border-b p-4 text-xs text-muted-foreground"
        >
          <div>
            <dt>Airframe</dt>
            <dd class="font-mono text-sm text-foreground">
              {{ hours(aircraft.airframeMins) }}
            </dd>
          </div>
          <div>
            <dt>Condition</dt>
            <dd class="font-mono text-sm text-foreground">
              {{ Math.round(aircraft.health.condition) }}%
            </dd>
          </div>
          <div>
            <dt>Annual due</dt>
            <dd
              :class="[
                'font-mono text-sm',
                aircraft.health.annual.overdue
                  ? 'text-danger'
                  : 'text-foreground',
              ]"
            >
              {{
                aircraft.health.annual.overdue
                  ? 'Overdue'
                  : shortDate(aircraft.health.annual.dueAt)
              }}
            </dd>
          </div>
        </dl>

        <div class="space-y-3 p-4">
          <div v-if="isNew && delivery && delivery.length > 1">
            <p :class="[eyebrow, 'mb-1.5']">Delivery</p>
            <SegmentedControl
              v-model="deliverTo"
              label="Delivery"
              :options="
                delivery.map((d) => ({
                  value: d.icao,
                  label: d.isHq
                    ? `Collect at ${d.icao}`
                    : `Deliver to ${d.icao}`,
                }))
              "
            />
            <p class="mt-1.5 text-xs text-muted-foreground">
              {{
                deliveryOption?.isHq
                  ? `Collect it at the factory, ${deliveryOption.name}. You'll need to get there.`
                  : `Flown to ${deliveryOption?.name} for you.`
              }}
            </p>
          </div>

          <dl class="divide-y border-y text-sm">
            <div
              v-for="line in invoice.lines"
              :key="line.key"
              class="flex justify-between gap-4 py-2"
            >
              <dt class="text-foreground-2">
                {{ line.label }}
                <span
                  v-if="line.key === 'delivery' && deliveryOption"
                  class="font-mono"
                  >to {{ deliveryOption.icao }}</span
                >
              </dt>
              <dd class="font-mono">{{ money(line.amount) }}</dd>
            </div>
            <div class="flex justify-between gap-4 py-2 text-base font-bold">
              <dt>Total</dt>
              <dd class="font-mono">{{ money(invoice.total) }}</dd>
            </div>
          </dl>
        </div>
      </section>

      <!-- Complete purchase -->
      <section
        aria-labelledby="complete-title"
        class="space-y-4 rounded-2xl border bg-card p-4 shadow-card lg:sticky lg:top-16"
      >
        <h2 id="complete-title" class="text-lg font-bold">Complete purchase</h2>

        <FormField
          id="reg"
          v-slot="field"
          label="Registration"
          :hint="
            aircraft
              ? `Keep ${aircraft.registration}, or change it for ${money(fees?.reRegistration ?? 0)}.`
              : 'Up to 8 characters, for example P2-RUS.'
          "
          :error="form.errors.reg"
        >
          <Input
            :id="field.id"
            v-model="form.reg"
            class="font-mono uppercase"
            maxlength="8"
            autocomplete="off"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>

        <FormField
          id="hub"
          v-slot="field"
          :label="buyer === 'admin' ? 'Home hub' : 'Home base (ICAO)'"
          :hint="
            buyer === 'admin'
              ? 'Fleet aircraft return here after each trip.'
              : 'Where it is based. You can change it later.'
          "
          :error="form.errors.hub"
        >
          <Select v-if="hubs" v-model="form.hub">
            <SelectTrigger
              :id="field.id"
              class="w-full"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            >
              <SelectValue placeholder="Pick a hub" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem v-for="h in hubs" :key="h.icao" :value="h.icao">
                <span class="font-mono">{{ h.icao }}</span> {{ h.name }}
              </SelectItem>
            </SelectContent>
          </Select>
          <Input
            v-else
            :id="field.id"
            v-model="form.hub"
            class="font-mono uppercase"
            maxlength="4"
            autocomplete="off"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
          />
        </FormField>

        <div v-if="!isNew && fees" class="flex items-start gap-2">
          <Checkbox id="inspection" v-model="form.inspection" class="mt-0.5" />
          <Label for="inspection" class="block font-normal">
            Pre-purchase inspection · {{ money(fees.inspection) }}
            <span class="block text-xs text-muted-foreground"
              >Counts as its annual inspection.</span
            >
          </Label>
        </div>

        <dl class="divide-y border-y text-sm">
          <div class="flex justify-between py-2">
            <dt class="text-foreground-2">
              {{ buyer === 'admin' ? 'Airline balance' : 'Your balance' }}
            </dt>
            <dd class="font-mono">{{ money(balance) }}</dd>
          </div>
          <div class="flex justify-between py-2">
            <dt class="text-foreground-2">Balance after</dt>
            <dd
              :class="[
                'font-mono font-semibold',
                balanceAfter < 0 && 'text-danger',
              ]"
            >
              {{ money(balanceAfter) }}
            </dd>
          </div>
        </dl>
        <p v-if="balanceAfter < 0" class="text-sm text-danger">
          Not enough funds: {{ money(-balanceAfter) }} short.
        </p>

        <div class="flex items-start gap-2">
          <Checkbox id="understood" v-model="understood" class="mt-0.5" />
          <Label for="understood" class="block font-normal">
            I understand the purchase can't be undone, and the money is taken
            from {{ buyer === 'admin' ? 'the airline' : 'my' }} balance now.
          </Label>
        </div>

        <Button
          class="h-10 w-full text-[15px]"
          :disabled="!canPay"
          @click="pay"
        >
          Pay {{ money(invoice.total) }}
        </Button>
      </section>
    </div>
  </div>
</template>

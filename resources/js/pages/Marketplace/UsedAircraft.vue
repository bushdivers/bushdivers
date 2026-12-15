<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import {
  type AircraftHealth,
  conditionTone,
  nextOverhaul,
  toneBar,
} from '@/components/aircraft/aircraft'
import AircraftImage from '@/components/aircraft/AircraftImage.vue'
import { fuelName } from '@/components/dispatch/dispatch'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { count, hours, kt, lb, money, nm, shortDate } from '@/lib/format'
import { marketplace } from '@/routes'
import { mine } from '@/routes/aircraft'
import { newMethod, used as usedPurchase } from '@/routes/marketplace'

/**
 * One type for sale: buy it new (choosing a variant such as floats) or
 * pick a used one within 300 nm. Opening the page tops up the used
 * listings on the server, so links here aren't prefetched.
 */
interface Variant {
  id: number
  name: string
  isDefault: boolean
  extraPrice: number
  payload: number
  seats: number
  range: number
}

interface UsedAircraft {
  id: number
  registration: string
  location: { icao: string; name: string; distance: number }
  airframeMins: number
  health: AircraftHealth
  variant: string | null
  previousOwner: string | null
  price: number
}

const props = defineProps<{
  buyer: 'user' | 'admin'
  balance: number
  airport: { icao: string; name: string }
  type: {
    id: number
    name: string
    manufacturer: string
    type: string
    imageUrl: string | null
    cruise: number
    fuelType: 1 | 2
    tboMins: number
    usedLow: number | null
    usedHigh: number | null
  }
  buyNew: {
    price: number
    hq: string | null
    delivery: number
    variants: Variant[]
  } | null
  used: UsedAircraft[]
}>()

const variantId = ref(String(props.buyNew?.variants[0]?.id ?? ''))
const variant = computed(() =>
  props.buyNew?.variants.find((v) => String(v.id) === variantId.value)
)
const newTotal = computed(() =>
  props.buyNew
    ? props.buyNew.price +
      (variant.value?.extraPrice ?? 0) +
      props.buyNew.delivery
    : 0
)

type UsedSort = 'nearest' | 'cheapest'
const sort = ref<UsedSort>('nearest')
const sortedUsed = computed(() =>
  [...props.used].sort((a, b) =>
    sort.value === 'cheapest'
      ? a.price - b.price
      : a.location.distance - b.location.distance || a.price - b.price
  )
)

const overhaulIn = (ac: UsedAircraft) => nextOverhaul(ac.health.engines)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="type.name" />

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
      / <span aria-current="page">{{ type.name }}</span>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-[22px] font-bold">{{ type.name }}</h1>
        <p class="text-sm text-foreground-2">
          {{ type.manufacturer }} ·
          <span class="font-mono">{{ type.type }}</span> ·
          {{ fuelName(type.fuelType) }} · {{ kt(type.cruise) }} cruise
        </p>
      </div>
      <p class="text-sm text-foreground-2">
        {{ buyer === 'admin' ? 'Airline balance' : 'Balance' }}
        <span class="font-mono font-semibold text-foreground">{{
          money(balance)
        }}</span>
      </p>
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[300px_1fr]">
      <!-- Buy new -->
      <section
        aria-labelledby="new-title"
        class="overflow-hidden rounded-2xl border bg-card shadow-card"
      >
        <AircraftImage :src="type.imageUrl" class="h-40 rounded-none" />
        <div class="space-y-4 p-4">
          <div>
            <p :class="[eyebrow, 'text-primary-text']">Factory new</p>
            <h2 id="new-title" class="text-lg font-bold">Buy new</h2>
          </div>

          <template v-if="buyNew">
            <div v-if="buyNew.variants.length > 1" class="space-y-1.5">
              <p :class="eyebrow">Version</p>
              <SegmentedControl
                v-model="variantId"
                label="Version"
                :options="
                  buyNew.variants.map((v) => ({
                    value: String(v.id),
                    label: v.name,
                  }))
                "
              />
            </div>

            <dl
              v-if="variant"
              class="grid grid-cols-3 gap-2 text-xs text-muted-foreground"
            >
              <div>
                <dt>Payload</dt>
                <dd class="font-mono text-sm text-foreground">
                  {{ lb(variant.payload) }}
                </dd>
              </div>
              <div>
                <dt>Seats</dt>
                <dd class="font-mono text-sm text-foreground">
                  {{ count(variant.seats) }}
                </dd>
              </div>
              <div>
                <dt>Range</dt>
                <dd class="font-mono text-sm text-foreground">
                  {{ nm(variant.range) }}
                </dd>
              </div>
            </dl>

            <dl class="divide-y border-y text-sm">
              <div class="flex justify-between py-2">
                <dt class="text-foreground-2">Aircraft</dt>
                <dd class="font-mono">{{ money(buyNew.price) }}</dd>
              </div>
              <div
                v-if="variant && variant.extraPrice > 0"
                class="flex justify-between py-2"
              >
                <dt class="text-foreground-2">{{ variant.name }}</dt>
                <dd class="font-mono">+{{ money(variant.extraPrice) }}</dd>
              </div>
              <div class="flex justify-between py-2">
                <dt class="text-foreground-2">
                  Delivery
                  <span v-if="buyNew.hq && buyNew.delivery > 0"
                    >from <span class="font-mono">{{ buyNew.hq }}</span></span
                  >
                </dt>
                <dd class="font-mono">
                  {{ buyNew.delivery > 0 ? money(buyNew.delivery) : 'Free' }}
                </dd>
              </div>
              <div class="flex justify-between py-2 font-semibold">
                <dt>Before fees</dt>
                <dd class="font-mono">{{ money(newTotal) }}</dd>
              </div>
            </dl>
            <p class="text-xs text-muted-foreground">
              Delivered to
              <span class="font-mono">{{ airport.icao }}</span>. Registration
              and transfer fees are shown on the invoice.
            </p>

            <Button as-child class="h-10 w-full text-[15px]">
              <Link
                :href="
                  newMethod(
                    { fleet: type.id, buyer },
                    { query: { variant: variant?.id } }
                  )
                "
                >Buy new · {{ money(newTotal) }}</Link
              >
            </Button>
          </template>
          <p v-else class="text-sm text-muted-foreground">
            The {{ type.name }} isn't built new any more. Used ones come up for
            sale near you.
          </p>
        </div>
      </section>

      <!-- Used -->
      <section
        aria-labelledby="used-title"
        class="min-w-0 rounded-2xl border bg-card shadow-card"
      >
        <div
          class="flex flex-wrap items-center justify-between gap-3 border-b p-4"
        >
          <div>
            <h2 id="used-title" class="text-lg font-bold">
              Used within 300 nm of
              <span class="font-mono">{{ airport.icao }}</span>
            </h2>
            <p class="text-sm text-foreground-2">
              {{ used.length }} for sale
              <template v-if="type.usedLow && type.usedHigh">
                · usually {{ money(type.usedLow) }}–{{
                  money(type.usedHigh)
                }}</template
              >
            </p>
          </div>
          <SegmentedControl
            v-if="used.length > 1"
            v-model="sort"
            label="Sort used aircraft"
            :options="[
              { value: 'nearest', label: 'Nearest' },
              { value: 'cheapest', label: 'Cheapest' },
            ]"
          />
        </div>

        <div v-if="used.length" class="overflow-x-auto">
          <table class="w-full text-sm whitespace-nowrap">
            <thead>
              <tr
                class="border-b text-left text-xs font-semibold text-muted-foreground"
              >
                <th scope="col" class="px-3 py-2">Aircraft</th>
                <th scope="col" class="px-3 py-2">Location</th>
                <th scope="col" class="px-3 py-2 text-right">Airframe</th>
                <th scope="col" class="px-3 py-2 text-right">To overhaul</th>
                <th scope="col" class="px-3 py-2">Condition</th>
                <th scope="col" class="px-3 py-2">Annual due</th>
                <th scope="col" class="px-3 py-2 text-right">Price</th>
                <th scope="col" class="px-3 py-2">
                  <span class="sr-only">Buy</span>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="ac in sortedUsed" :key="ac.id" class="align-top">
                <td class="px-3 py-3">
                  <span class="block font-mono font-semibold">{{
                    ac.registration
                  }}</span>
                  <span class="block text-xs text-muted-foreground">
                    {{
                      ac.previousOwner
                        ? `From ${ac.previousOwner}`
                        : 'Private seller'
                    }}
                  </span>
                  <Badge
                    v-if="ac.variant"
                    class="mt-1 border-transparent bg-info-soft text-info"
                    >{{ ac.variant }} fitted</Badge
                  >
                </td>
                <td class="px-3 py-3">
                  <span class="block font-mono">{{ ac.location.icao }}</span>
                  <span class="block text-xs text-muted-foreground">{{
                    ac.location.distance ? nm(ac.location.distance) : 'Here'
                  }}</span>
                </td>
                <td class="px-3 py-3 text-right font-mono">
                  {{ hours(ac.airframeMins) }}
                </td>
                <td class="px-3 py-3 text-right font-mono">
                  {{
                    overhaulIn(ac) === null
                      ? '—'
                      : overhaulIn(ac)! <= 0
                        ? 'Due'
                        : hours(overhaulIn(ac)!)
                  }}
                </td>
                <td class="px-3 py-3">
                  <span class="flex items-center gap-2">
                    <span
                      class="h-1.5 w-16 overflow-hidden rounded-full bg-sunken"
                      aria-hidden="true"
                    >
                      <span
                        :class="[
                          'block h-full rounded-full',
                          toneBar[conditionTone(ac.health.condition)],
                        ]"
                        :style="{
                          width: `${Math.round(ac.health.condition)}%`,
                        }"
                      />
                    </span>
                    <span class="font-mono"
                      >{{ Math.round(ac.health.condition) }}%</span
                    >
                  </span>
                </td>
                <td
                  :class="[
                    'px-3 py-3 font-mono',
                    ac.health.annual.overdue && 'text-danger',
                  ]"
                >
                  {{
                    ac.health.annual.overdue
                      ? 'Overdue'
                      : shortDate(ac.health.annual.dueAt)
                  }}
                </td>
                <td class="px-3 py-3 text-right font-mono font-semibold">
                  {{ money(ac.price) }}
                </td>
                <td class="px-3 py-3 text-right">
                  <Button as-child variant="outline" size="sm">
                    <Link
                      :href="usedPurchase({ id: ac.id, buyer })"
                      :aria-label="`Buy ${ac.registration} for ${money(ac.price)}`"
                      >Buy</Link
                    >
                  </Button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="p-4 text-sm text-muted-foreground">
          None for sale within 300 nm right now.
        </p>
      </section>
    </div>
  </div>
</template>

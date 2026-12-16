<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { useIntervalFn, useNow } from '@vueuse/core'
import {
  AlertTriangle,
  ArrowRight,
  Check,
  Pencil,
  RefreshCw,
  Trash2,
} from '@lucide/vue'
import { computed, ref } from 'vue'

import { fuelName, sourceOf } from '@/components/dispatch/dispatch'
import FormField from '@/components/forms/FormField.vue'
import LoadBar from '@/components/LoadBar.vue'
import Stepper from '@/components/Stepper.vue'
import {
  type LegPlan,
  type Trip,
  legPlans,
  loadShare,
  planningVariant,
  tripTotals,
} from '@/components/trips/trip'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { gal, hhmm, lb, money, nm, timeLeft } from '@/lib/format'
import { dispatch } from '@/routes'
import { destroy, load, update } from '@/routes/trips'

/**
 * Step 3 of planning a trip: every leg with its load, fuel, time, pay and
 * checks, the trip's totals, and the next leg to dispatch.
 */
const props = defineProps<{ trip: Trip }>()

const page = usePage()
const now = useNow({ scheduler: (cb) => useIntervalFn(cb, 60_000) })
const variant = computed(() => planningVariant(props.trip))
const plans = computed(() => legPlans(props.trip))
const totals = computed(() => tripTotals(plans.value, variant.value))
const next = computed(() => plans.value.find((p) => !p.flown) ?? null)
const isFleet = computed(
  () =>
    !!props.trip.aircraft &&
    sourceOf(props.trip.aircraft, page.props.auth.user?.id ?? 0) === 'fleet'
)
const atNextStart = computed(
  () =>
    !!next.value &&
    Number(page.props.auth.user?.current_airport_id) === next.value.from.id
)
const lastStop = computed(() => props.trip.stops.at(-1)?.airport ?? null)

/** The leg's checks, worst first; empty when all is well. */
function checks(p: LegPlan): { text: string; tone: 'danger' | 'warn' }[] {
  const out: { text: string; tone: 'danger' | 'warn' }[] = []
  for (const problem of p.problems) out.push({ text: problem, tone: 'danger' })
  if (p.outOfRange) out.push({ text: 'Beyond the fuel range', tone: 'danger' })
  if (p.fuelShort)
    out.push({ text: `Not enough fuel at ${p.from.identifier}`, tone: 'warn' })
  if (p.load.weight === 0 && p.load.pax === 0)
    out.push({ text: 'Empty leg', tone: 'warn' })
  return out
}

const tightest = computed(
  () =>
    props.trip.contracts
      .filter((c) => !c.is_completed)
      .map((c) => c.expires_at)
      .sort()[0]
)
const emptyLegs = computed(
  () => plans.value.filter((p) => !p.flown && p.load.weight === 0).length
)

const loadParts = (p: LegPlan) => [
  { label: 'On board', value: p.load.weight, class: 'bg-primary' },
]

// --- Rename and delete -------------------------------------------------------

const renaming = ref(false)
const nameForm = useForm({ name: props.trip.name })
function rename() {
  nameForm.patch(update.url(props.trip.id), {
    preserveScroll: true,
    onSuccess: () => (renaming.value = false),
  })
}
function remove() {
  router.delete(destroy.url(props.trip.id))
}

const th =
  'px-3 py-2 text-left text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="trip.name" />

  <div class="space-y-3">
    <Stepper
      label="Trip planning steps"
      :current="2"
      :steps="[
        { label: 'Aircraft', detail: trip.aircraft?.registration },
        {
          label: 'Load',
          detail: `${trip.contracts.length} ${trip.contracts.length === 1 ? 'contract' : 'contracts'}`,
          href: load.url(trip.id),
        },
        { label: 'Review & dispatch' },
      ]"
    />

    <header class="flex flex-wrap items-center gap-x-3 gap-y-1">
      <form
        v-if="renaming"
        class="flex items-end gap-2"
        @submit.prevent="rename"
      >
        <FormField
          id="trip-name"
          label="Trip name"
          :error="nameForm.errors.name"
        >
          <template #default="{ id, invalid, describedby }">
            <Input
              :id="id"
              v-model="nameForm.name"
              maxlength="60"
              :aria-invalid="invalid"
              :aria-describedby="describedby"
            />
          </template>
        </FormField>
        <Button type="submit" variant="outline" :disabled="nameForm.processing"
          >Save</Button
        >
        <Button type="button" variant="ghost" @click="renaming = false"
          >Cancel</Button
        >
      </form>
      <template v-else>
        <h1 class="text-[22px] font-bold">{{ trip.name }}</h1>
        <Button
          variant="ghost"
          size="icon-sm"
          aria-label="Rename trip"
          @click="renaming = true"
        >
          <Pencil aria-hidden="true" />
        </Button>
      </template>
      <p class="font-mono text-sm text-foreground-2">
        {{ trip.stops.map((s) => s.airport.identifier).join(' → ') }}
      </p>
    </header>

    <div class="grid items-start gap-4 xl:grid-cols-[1fr_22rem]">
      <div class="min-w-0 space-y-4">
        <div
          v-if="plans.length === 0"
          class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-card"
        >
          No legs yet.
          <Link
            :href="load(trip.id)"
            class="font-semibold text-primary-text underline-offset-4 hover:underline"
            >Add contracts or stops</Link
          >
          to plan the first leg.
        </div>

        <div
          v-else
          class="overflow-x-auto rounded-2xl border bg-card shadow-card"
        >
          <table class="w-full text-sm">
            <caption class="sr-only">
              Legs of
              {{
                trip.name
              }}
            </caption>
            <thead class="border-b">
              <tr>
                <th :class="th">Leg</th>
                <th :class="th">Route</th>
                <th :class="th">Load</th>
                <th :class="th">Fuel</th>
                <th :class="th">Time</th>
                <th :class="th">Paid on landing</th>
                <th :class="th">Checks</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr
                v-for="p in plans"
                :key="p.leg.index"
                :class="
                  p.flown
                    ? 'text-muted-foreground'
                    : checks(p).some((c) => c.tone === 'danger')
                      ? 'bg-danger-soft/40'
                      : ''
                "
              >
                <td class="px-3 py-3 font-mono">{{ p.leg.index + 1 }}</td>
                <td class="px-3 py-3 font-mono font-semibold whitespace-nowrap">
                  {{ p.from.identifier }} → {{ p.to.identifier }}
                  <span
                    class="block text-xs font-normal text-muted-foreground"
                    >{{ nm(p.leg.distance) }}</span
                  >
                </td>
                <td class="w-48 px-3 py-3">
                  <LoadBar
                    :parts="loadParts(p)"
                    :max="variant?.cargo_capacity ?? p.load.weight"
                    :label="`Leg ${p.leg.index + 1} load`"
                  />
                  <span class="mt-1 block font-mono text-xs"
                    >{{ lb(p.load.weight) }}
                    <template v-if="variant"
                      >·
                      {{ Math.round(loadShare(p, variant) * 100) }}%</template
                    ></span
                  >
                </td>
                <td class="px-3 py-3 font-mono whitespace-nowrap">
                  {{ p.fuel ? gal(p.fuel.minimum) : '—' }}
                  <span
                    v-if="p.fuelToBuy > 0 && !p.flown"
                    class="block text-xs text-muted-foreground"
                    >buy {{ gal(p.fuelToBuy) }}</span
                  >
                </td>
                <td class="px-3 py-3 font-mono">
                  {{ p.fuel ? hhmm(p.fuel.eteMinutes) : '—' }}
                </td>
                <td class="px-3 py-3 font-mono font-semibold text-good">
                  {{ money(p.pay) }}
                </td>
                <td class="px-3 py-3 text-xs font-medium">
                  <span v-if="p.flown" class="flex items-center gap-1"
                    ><Check class="size-3.5" aria-hidden="true" /> Flown</span
                  >
                  <template v-else-if="checks(p).length">
                    <span
                      v-for="c in checks(p)"
                      :key="c.text"
                      :class="[
                        'block',
                        c.tone === 'danger' ? 'text-danger' : 'text-warn',
                      ]"
                      >{{ c.text }}</span
                    >
                  </template>
                  <span v-else class="flex items-center gap-1 text-good"
                    ><Check class="size-3.5" aria-hidden="true" /> Weight and
                    fuel ok</span
                  >
                </td>
              </tr>
            </tbody>
            <tfoot class="border-t font-semibold">
              <tr>
                <td class="px-3 py-3" colspan="2">
                  Total
                  <span class="block font-mono text-xs font-normal"
                    >{{ plans.length }}
                    {{ plans.length === 1 ? 'leg' : 'legs' }} ·
                    {{ nm(totals.distance) }}</span
                  >
                </td>
                <td class="px-3 py-3 font-mono text-xs">
                  <template v-if="variant"
                    >Avg load
                    {{ Math.round(totals.averageLoad * 100) }}%</template
                  >
                </td>
                <td class="px-3 py-3 font-mono">{{ gal(totals.fuel) }}</td>
                <td class="px-3 py-3 font-mono">{{ hhmm(totals.minutes) }}</td>
                <td class="px-3 py-3 font-mono text-good">
                  {{ money(totals.pay) }}
                </td>
                <td />
              </tr>
            </tfoot>
          </table>
        </div>

        <p
          class="flex gap-3 rounded-2xl border bg-card p-4 text-sm text-foreground-2 shadow-card"
        >
          <RefreshCw class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          <span
            ><strong class="text-foreground">Flown one leg at a time.</strong>
            Each leg is dispatched and flown as normal. After each landing, come
            back to Load: new contracts may have appeared, and you can top up
            the next leg before dispatching it. Fuel is planned at the minimum
            (taxi, the leg and a 45 minute reserve), refuelling at every
            stop.</span
          >
        </p>
      </div>

      <div class="space-y-4">
        <!-- Summary -->
        <section
          aria-labelledby="summary-title"
          class="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
          <h2 id="summary-title" :class="eyebrow">Trip summary</h2>
          <p class="font-mono text-[28px] leading-none font-semibold text-good">
            {{ money(totals.pay) }}
          </p>
          <dl class="grid grid-cols-[1fr_auto] gap-y-1.5 text-sm">
            <dt class="text-muted-foreground">Contract pay</dt>
            <dd class="text-right font-mono">{{ money(totals.pay) }}</dd>
            <dt class="text-muted-foreground">
              Fuel to buy<template v-if="trip.aircraft">
                ({{ fuelName(trip.aircraft.fleet.fuel_type) }})</template
              >, est.
            </dt>
            <dd class="text-right font-mono">{{ money(totals.fuelCost) }}</dd>
          </dl>
          <ul class="space-y-1.5 border-t pt-3 text-sm">
            <li
              v-if="isFleet && lastStop"
              :class="[
                'flex items-start gap-2',
                lastStop.is_hub ? '' : 'text-warn',
              ]"
            >
              <component
                :is="lastStop.is_hub ? Check : AlertTriangle"
                :class="[
                  'mt-0.5 size-4 shrink-0',
                  lastStop.is_hub ? 'text-good' : '',
                ]"
                aria-hidden="true"
              />
              <span v-if="lastStop.is_hub"
                >Ends at
                <span class="font-mono">{{ lastStop.identifier }}</span>, a
                base</span
              >
              <span v-else
                >Ends at
                <span class="font-mono">{{ lastStop.identifier }}</span>, not a
                base: fleet aircraft should finish at one</span
              >
            </li>
            <li v-if="tightest" class="flex items-start gap-2">
              <Check
                class="mt-0.5 size-4 shrink-0 text-good"
                aria-hidden="true"
              />
              <span
                >Soonest deadline:
                <span class="font-mono">{{
                  timeLeft(tightest, now)
                }}</span></span
              >
            </li>
            <li v-if="emptyLegs" class="flex items-start gap-2 text-warn">
              <AlertTriangle
                class="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
              />
              <span
                >{{ emptyLegs }} empty
                {{ emptyLegs === 1 ? 'leg' : 'legs' }}</span
              >
            </li>
          </ul>
        </section>

        <!-- Next leg -->
        <section
          v-if="next"
          aria-labelledby="next-title"
          class="space-y-3 rounded-2xl bg-sidebar p-5 text-white shadow-card"
        >
          <h2
            id="next-title"
            class="text-[11px] font-semibold tracking-wider text-sidebar-primary uppercase"
          >
            Next up · Leg {{ next.leg.index + 1 }}
          </h2>
          <p class="font-mono text-[28px] leading-none font-semibold">
            {{ next.from.identifier }} → {{ next.to.identifier }}
          </p>
          <p class="font-mono text-xs text-sidebar-foreground">
            {{ trip.aircraft?.registration }} · {{ lb(next.load.weight) }}
            <template v-if="next.fuel">
              · {{ gal(next.fuel.minimum) }}</template
            >
            <template v-if="next.takeoff">
              · {{ lb(next.takeoff.total) }} /
              {{ lb(next.takeoff.max) }}</template
            >
          </p>
          <template v-if="atNextStart">
            <Button as-child size="lg" class="w-full text-[15px]">
              <Link :href="dispatch({ query: { trip: trip.id } })">
                Dispatch leg {{ next.leg.index + 1 }}
                <ArrowRight aria-hidden="true" />
              </Link>
            </Button>
            <p class="text-center text-xs text-sidebar-foreground">
              Opens Dispatch with this leg filled in
            </p>
          </template>
          <p v-else class="text-sm text-sidebar-foreground">
            You're not at
            <span class="font-mono text-white">{{ next.from.identifier }}</span>
            yet. Get there to dispatch this leg.
          </p>
        </section>

        <AlertDialog>
          <AlertDialogTrigger as-child>
            <Button variant="ghost" class="w-full text-danger">
              <Trash2 aria-hidden="true" /> Delete trip
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle>Delete {{ trip.name }}?</AlertDialogTitle>
              <AlertDialogDescription>
                The plan goes; its contracts stay in My contracts, still yours
                to fly. Legs already flown stay in your logbook.
              </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>Keep it</AlertDialogCancel>
              <AlertDialogAction
                class="bg-destructive text-white hover:bg-destructive/90"
                @click="remove"
                >Delete trip</AlertDialogAction
              >
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>
    </div>
  </div>
</template>

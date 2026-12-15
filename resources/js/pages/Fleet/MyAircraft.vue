<script setup lang="ts">
import { Deferred, Head, Link, usePage } from '@inertiajs/vue3'
import { Plus } from '@lucide/vue'
import { computed, ref } from 'vue'

import OwnedAircraftCard, {
  type OwnedAircraft,
} from '@/components/aircraft/OwnedAircraftCard.vue'
import RentalCard, {
  type RentedAircraft,
} from '@/components/aircraft/RentalCard.vue'
import SegmentedControl from '@/components/SegmentedControl.vue'
import { Button } from '@/components/ui/button'
import { money } from '@/lib/format'
import { marketplace, rentals as rentalsPage } from '@/routes'

/**
 * The aircraft the pilot owns and rents: where each one is, its condition,
 * what's due, and the way to dispatch it, look after it or give it back.
 */
const props = defineProps<{
  owned: OwnedAircraft[]
  rentals: RentedAircraft[]
  /** What the owned aircraft would sell for today. */
  fleetValue: number
  /** Deferred: flight pay this month in owned and rented aircraft. */
  earnedThisMonth?: number
}>()

type Show = 'all' | 'owned' | 'rented'
const show = ref<Show>('all')
const showOptions = computed(() => [
  { value: 'all' as const, label: 'All', count: total.value },
  { value: 'owned' as const, label: 'Owned', count: props.owned.length },
  { value: 'rented' as const, label: 'Rented', count: props.rentals.length },
])

const page = usePage()
const here = computed(() => page.props.auth.user?.location?.identifier ?? null)

const total = computed(() => props.owned.length + props.rentals.length)
const attention = computed(() =>
  props.owned.filter((ac) => ac.health.needsMaintenance)
)

const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head title="My aircraft" />

  <div class="space-y-5">
    <header class="flex flex-wrap items-center gap-x-4 gap-y-3">
      <h1 class="text-[22px] font-bold">My aircraft</h1>
      <SegmentedControl
        v-if="owned.length && rentals.length"
        v-model="show"
        label="Show"
        :options="showOptions"
      />
      <div class="ml-auto flex gap-2">
        <Button variant="outline" as-child>
          <Link :href="rentalsPage()" prefetch="hover">Rent an aircraft</Link>
        </Button>
        <Button as-child>
          <Link :href="marketplace('user')" prefetch="hover"
            >Buy an aircraft</Link
          >
        </Button>
      </div>
    </header>

    <template v-if="total">
      <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
          <dt class="text-xs text-muted-foreground">Aircraft</dt>
          <dd class="mt-0.5 font-mono text-2xl font-semibold">{{ total }}</dd>
          <dd class="text-xs text-muted-foreground">
            {{ owned.length }} owned · {{ rentals.length }} rented
          </dd>
        </div>
        <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
          <dt class="text-xs text-muted-foreground">Fleet value</dt>
          <dd class="mt-0.5 font-mono text-2xl font-semibold">
            {{ money(fleetValue) }}
          </dd>
          <dd class="text-xs text-muted-foreground">
            what your aircraft would sell for
          </dd>
        </div>
        <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
          <dt class="text-xs text-muted-foreground">Earned this month</dt>
          <Deferred data="earnedThisMonth">
            <template #fallback>
              <dd
                class="mt-1.5 h-7 w-24 animate-pulse rounded-md bg-sunken"
                aria-label="Loading"
              />
            </template>
            <dd
              :class="[
                'mt-0.5 font-mono text-2xl font-semibold',
                (earnedThisMonth ?? 0) > 0 && 'text-good',
              ]"
            >
              {{ money(earnedThisMonth) }}
            </dd>
          </Deferred>
          <dd class="text-xs text-muted-foreground">
            flight pay in your aircraft and rentals
          </dd>
        </div>
        <div class="rounded-2xl border bg-card px-4 py-3 shadow-card">
          <dt class="text-xs text-muted-foreground">Needs attention</dt>
          <dd
            :class="[
              'mt-0.5 font-mono text-2xl font-semibold',
              attention.length && 'text-warn',
            ]"
          >
            {{ attention.length }}
          </dd>
          <dd class="truncate text-xs text-muted-foreground">
            {{
              attention.length
                ? attention.map((ac) => ac.registration).join(', ')
                : 'all checks up to date'
            }}
          </dd>
        </div>
      </dl>

      <section
        v-if="show !== 'rented' && (owned.length || show === 'owned')"
        aria-labelledby="owned-title"
      >
        <div class="mb-3 flex items-baseline justify-between gap-4">
          <h2 id="owned-title" :class="eyebrow">Owned · {{ owned.length }}</h2>
          <p class="text-xs text-muted-foreground">
            Stays wherever you land it
          </p>
        </div>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <OwnedAircraftCard
            v-for="ac in owned"
            :key="ac.id"
            :aircraft="ac"
            :here="here"
          />
          <Link
            :href="marketplace('user')"
            class="group flex min-h-48 flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-border-strong p-6 text-center outline-none hover:bg-card focus-visible:ring-3 focus-visible:ring-ring/50"
          >
            <span
              class="mb-2 flex size-10 items-center justify-center rounded-full bg-sunken text-muted-foreground group-hover:text-foreground"
            >
              <Plus class="size-5" aria-hidden="true" />
            </span>
            <span class="font-bold">Buy an aircraft</span>
            <span class="text-sm text-muted-foreground"
              >Browse the marketplace</span
            >
          </Link>
        </div>
      </section>

      <section
        v-if="show !== 'owned' && rentals.length"
        aria-labelledby="rented-title"
      >
        <div class="mb-3 flex items-baseline justify-between gap-4">
          <h2 id="rented-title" :class="eyebrow">
            Rented · {{ rentals.length }}
          </h2>
          <p class="text-xs text-muted-foreground">
            Return it when you're done
          </p>
        </div>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <RentalCard
            v-for="r in rentals"
            :key="r.id"
            :rental="r"
            :here="here"
          />
        </div>
      </section>
    </template>

    <section
      v-else
      class="max-w-xl rounded-2xl border bg-card p-6 shadow-card"
      aria-labelledby="empty-title"
    >
      <h2 id="empty-title" class="font-bold">No aircraft yet</h2>
      <p class="mt-1 text-sm text-foreground-2">
        You can always fly the Bush Divers fleet. Rent an aircraft by the hour,
        or buy one of your own: it stays wherever you land it.
      </p>
    </section>
  </div>
</template>

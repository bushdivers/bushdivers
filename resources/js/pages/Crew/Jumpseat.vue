<script setup lang="ts">
import { Head, Link, useForm, useHttp, usePage } from '@inertiajs/vue3'
import { MapPin, Search } from '@lucide/vue'
import { watchDebounced } from '@vueuse/core'
import { computed, ref } from 'vue'

import { type AirportInfo } from '@/components/airport/airport'
import AirportLink from '@/components/airport/AirportLink.vue'
import {
  type Destination,
  type HubProp,
  type Ticket,
  hubDestination,
  passengerInitials,
  place,
  ticketFor,
} from '@/components/jumpseat/jumpseat'
import JumpseatTicket from '@/components/jumpseat/JumpseatTicket.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { cents, money, nm } from '@/lib/format'
import { airport, rentals } from '@/routes'
import { process, search as searchAirports } from '@/routes/jumpseat'

/**
 * Move the pilot to another airport: search any airport (a paid ticket) or
 * pick a hub (free from a hub). Aircraft stay where they are.
 */
type Here = AirportInfo & { location: string | null }

const props = defineProps<{
  user: { location: Here }
  hubs: HubProp[]
}>()

const page = usePage()
const balance = computed(() => Number(page.props.auth.user?.balance ?? 0))
const here = computed(() => props.user.location)
// The page's `user` prop hides the name; the shared auth user has it.
const passenger = computed(() => {
  const me = page.props.auth.user
  return me ? `${passengerInitials(me.name)} · ${me.pilot_id}` : ''
})

// --- Search -----------------------------------------------------------------

const query = ref('')
const results = ref<Destination[]>([])
const searchError = ref<string | null>(null)
const lookup = useHttp<Record<string, never>, { airports: Destination[] }>({})
const searched = ref(false)

watchDebounced(
  query,
  async (value) => {
    const q = value.trim()
    lookup.cancel()
    searchError.value = null
    if (q.length < 2) {
      results.value = []
      searched.value = false
      return
    }
    try {
      const { airports } = await lookup.get(
        searchAirports.url({ query: { q } })
      )
      if (query.value.trim() !== q) return
      results.value = airports
      searched.value = true
    } catch {
      if (query.value.trim() === q)
        searchError.value = 'Couldn’t search airports. Try again.'
    }
  },
  { debounce: 250 }
)

// --- Hubs -------------------------------------------------------------------

const hubs = computed(() => props.hubs.map(hubDestination))

// --- Ticket -----------------------------------------------------------------

const selected = ref<Destination | null>(null)
const ticket = computed(() =>
  selected.value ? ticketFor(selected.value, balance.value) : null
)

const issued = ref<{
  from: { identifier: string; name: string }
  to: Destination
  ticket: Ticket
} | null>(null)

const form = useForm({ icao: '' })

function pick(destination: Destination) {
  issued.value = null
  form.clearErrors()
  selected.value = destination
}

function purchase() {
  if (!selected.value || !ticket.value) return
  const bought = {
    from: { identifier: here.value.identifier, name: here.value.name },
    to: selected.value,
    ticket: ticket.value,
  }
  form.icao = bought.to.identifier
  form.post(process.url(), {
    preserveScroll: true,
    onSuccess: () => {
      // Only stamp it if the move went through.
      if (here.value.identifier !== bought.to.identifier) return
      issued.value = bought
      selected.value = null
      query.value = ''
    },
  })
}

function bookAnother() {
  issued.value = null
}

const buttonLabel = computed(() => {
  if (!selected.value || !ticket.value) return 'Pick a destination'
  if (ticket.value.free) return `Book free seat to ${selected.value.identifier}`
  return `Purchase ticket · ${money(ticket.value.cost)}`
})

const card = 'rounded-2xl border bg-card p-5 shadow-card'
const row =
  'flex w-full items-center gap-4 rounded-xl border bg-surface-2 px-4 py-3 text-left outline-none hover:border-border-strong focus-visible:ring-3 focus-visible:ring-ring/50'
const tile =
  'flex w-full flex-col rounded-xl border bg-surface-2 px-4 py-3 text-left outline-none hover:border-border-strong focus-visible:ring-3 focus-visible:ring-ring/50'
const picked = 'border-primary bg-primary-soft hover:border-primary'
const freeBadge = 'border-transparent bg-good-soft text-good'
</script>

<template>
  <Head title="Jumpseat" />

  <div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-[22px] font-bold">Jumpseat</h1>
        <p class="text-sm text-foreground-2">
          Move yourself to another airport. Your aircraft stay where they are.
        </p>
      </div>
      <div
        class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl border bg-card px-4 py-2.5 text-sm shadow-card"
      >
        <MapPin class="size-4 text-primary" aria-hidden="true" />
        <span class="text-foreground-2">You’re at</span>
        <AirportLink :airport="here" class="font-bold" />
        <span class="font-semibold">{{ here.name }}</span>
        <Badge
          v-if="here.is_hub"
          class="border-transparent bg-primary-soft text-primary-text"
          >Hub</Badge
        >
        <span class="h-5 w-px bg-border" aria-hidden="true" />
        <span class="text-foreground-2">Balance</span>
        <span
          :class="['font-mono font-semibold', balance < 0 && 'text-danger']"
          >{{ money(balance) }}</span
        >
      </div>
    </div>

    <div
      class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem] xl:grid-cols-[minmax(0,1fr)_28rem]"
    >
      <div class="min-w-0 space-y-5">
        <section :class="card" aria-labelledby="any-title">
          <h2 id="any-title" class="text-base font-bold">Fly to any airport</h2>
          <p class="text-sm text-foreground-2">
            A paid ticket, priced by distance and taken from your balance.
          </p>

          <div class="relative mt-4">
            <label for="jumpseat-search" class="sr-only"
              >Search by ICAO or airport name</label
            >
            <Search
              class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground"
              aria-hidden="true"
            />
            <Input
              id="jumpseat-search"
              v-model="query"
              type="search"
              autocomplete="off"
              placeholder="ICAO or airport name, e.g. AYMR"
              class="h-12 rounded-xl pl-11 font-mono text-base"
              :aria-describedby="
                searchError ? 'jumpseat-search-error' : undefined
              "
            />
          </div>
          <p
            v-if="searchError"
            id="jumpseat-search-error"
            class="mt-2 text-sm text-danger"
          >
            {{ searchError }}
          </p>

          <ul v-if="results.length" class="mt-3 space-y-2">
            <li v-for="a in results" :key="a.identifier">
              <button
                type="button"
                :class="[row, selected?.identifier === a.identifier && picked]"
                :aria-pressed="selected?.identifier === a.identifier"
                @click="pick(a)"
              >
                <span class="w-14 font-mono font-bold">{{ a.identifier }}</span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-semibold">{{ a.name }}</span>
                  <span class="block truncate text-xs text-foreground-2">
                    {{ [place(a), nm(a.distance)].filter(Boolean).join(' · ') }}
                  </span>
                </span>
                <span
                  :class="[
                    'font-mono font-semibold',
                    a.cost === 0 && 'text-good',
                  ]"
                >
                  {{ a.cost === 0 ? 'Free' : money(a.cost) }}
                </span>
              </button>
            </li>
          </ul>
          <p
            v-else-if="searched && !lookup.processing"
            class="mt-3 text-sm text-muted-foreground"
            role="status"
          >
            No airports match “{{ query.trim() }}”.
          </p>
        </section>

        <section :class="card" aria-labelledby="hubs-title">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 id="hubs-title" class="text-base font-bold">Hub to hub</h2>
              <p class="text-sm text-foreground-2">
                <template v-if="here.is_hub"
                  >You’re at a hub, so a seat to any other hub costs
                  nothing.</template
                >
                <template v-else
                  >Seats between hubs are free. Fly to a nearby hub first and
                  your next hop to another hub costs nothing.</template
                >
              </p>
            </div>
            <Badge v-if="here.is_hub" :class="freeBadge">Free</Badge>
          </div>

          <ul class="mt-4 grid gap-2 sm:grid-cols-2">
            <li v-if="here.is_hub">
              <div
                class="flex h-full flex-col rounded-xl border border-dashed px-4 py-3 text-muted-foreground"
              >
                <span class="flex items-center justify-between gap-2">
                  <span class="font-mono font-bold">{{ here.identifier }}</span>
                  <Badge class="border-transparent bg-sunken text-foreground-2"
                    >You’re here</Badge
                  >
                </span>
                <span class="text-sm font-semibold">{{ here.name }}</span>
                <span class="text-xs">{{
                  [place(here), 'current location'].filter(Boolean).join(' · ')
                }}</span>
              </div>
            </li>
            <li v-for="h in hubs" :key="h.identifier">
              <button
                type="button"
                :class="[tile, selected?.identifier === h.identifier && picked]"
                :aria-pressed="selected?.identifier === h.identifier"
                @click="pick(h)"
              >
                <span class="flex items-center justify-between gap-2">
                  <span class="font-mono font-bold">{{ h.identifier }}</span>
                  <Badge v-if="h.cost === 0" :class="freeBadge">Free</Badge>
                  <span v-else class="font-mono text-sm font-semibold">{{
                    money(h.cost)
                  }}</span>
                </span>
                <span class="truncate text-sm font-semibold">{{ h.name }}</span>
                <span class="truncate text-xs text-foreground-2">{{
                  [place(h), nm(h.distance)].filter(Boolean).join(' · ')
                }}</span>
              </button>
            </li>
          </ul>
          <p v-if="!hubs.length" class="mt-3 text-sm text-muted-foreground">
            There are no other hubs open right now.
          </p>
        </section>
      </div>

      <div class="space-y-4 lg:sticky lg:top-4">
        <template v-if="issued">
          <JumpseatTicket
            :from="issued.from"
            :to="issued.to"
            :ticket="issued.ticket"
            :passenger="passenger"
            issued
          />
          <div class="grid grid-cols-2 gap-3">
            <Button as-child size="lg">
              <Link :href="airport.url(issued.to.identifier)"
                >Find contracts at {{ issued.to.identifier }}</Link
              >
            </Button>
            <Button as-child size="lg" variant="outline">
              <Link :href="rentals.url()" prefetch="hover"
                >Rent an aircraft here</Link
              >
            </Button>
          </div>
          <p class="text-center">
            <button
              type="button"
              class="text-sm font-semibold text-primary-text hover:underline"
              @click="bookAnother"
            >
              Book another jumpseat
            </button>
          </p>
        </template>

        <template v-else>
          <JumpseatTicket
            :from="here"
            :to="selected"
            :ticket="ticket"
            :passenger="passenger"
          />
          <Button
            size="lg"
            class="h-12 w-full text-base font-bold"
            :disabled="!ticket || !ticket.affordable || form.processing"
            aria-describedby="jumpseat-note"
            @click="purchase"
          >
            {{ buttonLabel }}
          </Button>
          <p v-if="form.errors.icao" class="text-sm text-danger" role="alert">
            {{ form.errors.icao }}
          </p>
          <p
            v-else-if="ticket && !ticket.affordable"
            class="text-sm text-danger"
          >
            You need {{ cents(ticket.cost - balance) }} more for this ticket.
          </p>
          <p id="jumpseat-note" class="text-sm text-foreground-2">
            You move straight away. Your aircraft stay at their airports.
            Tickets can’t be refunded.
          </p>
        </template>
      </div>
    </div>
  </div>
</template>

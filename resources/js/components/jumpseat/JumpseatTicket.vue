<script setup lang="ts">
import { ArrowRight } from '@lucide/vue'

import { cents, nm, shortDate } from '@/lib/format'

import type { Destination, Ticket } from './jumpseat'

/**
 * The jumpseat as a printed ticket: from, to, passenger, distance and date,
 * then the fare and the balance after it. Stamped "Issued" once bought.
 */
defineProps<{
  from: { identifier: string; name: string }
  to: Destination | null
  ticket: Ticket | null
  passenger: string
  issued?: boolean
}>()

const today = shortDate(new Date())
const label =
  'text-[10px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <section
    class="overflow-hidden rounded-2xl border bg-card shadow-card"
    aria-label="Jumpseat ticket"
  >
    <header
      class="flex items-center justify-between gap-3 bg-sidebar px-5 py-3 text-xs font-bold tracking-wider text-sidebar-foreground uppercase"
    >
      <span>Bush Divers · Jumpseat</span>
      <span v-if="ticket" class="font-mono text-sidebar-primary">
        {{ ticket.free ? 'Hub to hub' : 'Paid ticket' }}
      </span>
    </header>

    <div class="relative px-5 pt-4 pb-4">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <p :class="label">From</p>
          <p class="font-mono text-4xl leading-tight font-bold">
            {{ from.identifier }}
          </p>
          <p class="truncate text-sm text-foreground-2">{{ from.name }}</p>
        </div>
        <ArrowRight
          class="mt-7 size-6 shrink-0 text-primary"
          aria-hidden="true"
        />
        <div class="min-w-0 text-right">
          <p :class="label">To</p>
          <p
            :class="[
              'font-mono text-4xl leading-tight font-bold',
              to ? 'text-primary-text' : 'text-muted-foreground',
            ]"
          >
            {{ to?.identifier ?? '····' }}
          </p>
          <p class="truncate text-sm text-foreground-2">
            {{ to?.name ?? 'Pick a destination' }}
          </p>
        </div>
      </div>

      <span
        v-if="issued"
        class="absolute top-16 right-4 -rotate-12 rounded-md border-2 border-good px-2 py-0.5 font-mono text-lg font-bold tracking-widest text-good uppercase opacity-90 motion-safe:animate-in motion-safe:fade-in motion-safe:zoom-in-125"
      >
        Issued
      </span>

      <dl class="mt-4 grid grid-cols-3 gap-3">
        <div>
          <dt :class="label">Passenger</dt>
          <dd class="font-mono text-sm">{{ passenger }}</dd>
        </div>
        <div>
          <dt :class="label">Distance</dt>
          <dd class="font-mono text-sm">{{ to ? nm(to.distance) : '—' }}</dd>
        </div>
        <div>
          <dt :class="label">Date</dt>
          <dd class="font-mono text-sm uppercase">{{ today }}</dd>
        </div>
      </dl>
    </div>

    <dl
      class="space-y-1 border-t-2 border-dashed bg-surface-2 px-5 py-4 text-sm"
    >
      <div class="flex items-baseline justify-between">
        <dt class="text-foreground-2">Fare</dt>
        <dd
          :class="[
            'font-mono text-lg font-semibold',
            ticket?.free && 'text-good',
          ]"
        >
          <template v-if="!ticket">—</template>
          <template v-else-if="ticket.free">Free</template>
          <template v-else>{{ cents(ticket.cost) }}</template>
        </dd>
      </div>
      <div class="flex items-baseline justify-between">
        <dt class="text-foreground-2">Your balance after</dt>
        <dd
          :class="[
            'font-mono font-semibold',
            ticket && !ticket.affordable && 'text-danger',
          ]"
        >
          {{ ticket ? cents(ticket.balanceAfter) : '—' }}
        </dd>
      </div>
    </dl>
  </section>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

import { Button } from '@/components/ui/button'
import { count, dayMonth, fpm, gal, hhmm, lb, money, nm } from '@/lib/format'
import { approve } from '@/routes/pireps'

import AdminSheet from './AdminSheet.vue'
import { type AdminPirep, pirepNumber } from './pireps'

/**
 * One PIREP's figures for a reviewer, with anything that looks wrong
 * called out, and Approve for PIREPs waiting for review.
 */
const props = defineProps<{ pirep: AdminPirep }>()
const open = defineModel<boolean>('open', { required: true })

const approving = ref(false)

function approvePirep() {
  router.post(
    approve.url(),
    { pirep_id: props.pirep.id },
    {
      preserveScroll: true,
      reset: ['pireps'],
      onStart: () => (approving.value = true),
      onFinish: () => (approving.value = false),
      onSuccess: () => (open.value = false),
    }
  )
}

const row = 'flex items-baseline justify-between gap-3 py-2 text-sm'
const value = 'font-mono text-right'
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="`Review ${pirepNumber(pirep.id)}`"
    :description="
      [
        pirep.pilot ? `${pirep.pilot.name} · ${pirep.pilot.pilotId}` : null,
        dayMonth(pirep.submittedAt),
        pirep.isManual ? 'Manual PIREP' : 'Bush Tracker',
      ]
        .filter(Boolean)
        .join(' · ')
    "
  >
    <dl class="divide-y">
      <div :class="row">
        <dt class="text-muted-foreground">Route</dt>
        <dd :class="[value, 'font-semibold']">
          {{ pirep.from }} → {{ pirep.to }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Aircraft</dt>
        <dd class="text-right">
          <span class="font-mono">{{
            pirep.aircraft?.registration ?? '—'
          }}</span>
          <span v-if="pirep.aircraft?.name" class="text-muted-foreground">
            · {{ pirep.aircraft.name }}</span
          >
          <span v-if="pirep.aircraft?.isRental" class="text-muted-foreground">
            (rental)</span
          >
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Direct / flown distance</dt>
        <dd
          :class="[
            value,
            pirep.checks.shortDistance && 'font-semibold text-warn',
          ]"
        >
          {{ pirep.directDistance === null ? '—' : nm(pirep.directDistance) }} /
          {{ nm(pirep.distance) }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Block time</dt>
        <dd :class="value">
          {{ pirep.flightTime === null ? '—' : hhmm(pirep.flightTime) }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Average / cruise speed</dt>
        <dd
          :class="[
            value,
            pirep.checks.speed.tooFast && 'font-semibold text-warn',
          ]"
        >
          {{
            pirep.checks.speed.average === null
              ? '—'
              : `${count(pirep.checks.speed.average)} kt`
          }}
          /
          {{
            pirep.checks.speed.cruise === null
              ? '—'
              : `${count(pirep.checks.speed.cruise)} kt`
          }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Fuel planned / used</dt>
        <dd :class="value">
          {{ gal(pirep.plannedFuel) }} /
          {{ pirep.fuelUsed === null ? '—' : gal(pirep.fuelUsed) }}
        </dd>
      </div>
      <div v-if="pirep.landingRate !== null" :class="row">
        <dt class="text-muted-foreground">Landing rate</dt>
        <dd :class="value">{{ fpm(pirep.landingRate) }}</dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Load</dt>
        <dd :class="value">
          {{ pirep.load.pax }} pax · {{ lb(pirep.load.payload) }}
        </dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Pilot pay, after costs</dt>
        <dd :class="[value, 'font-semibold']">{{ money(pirep.pay) }}</dd>
      </div>
    </dl>

    <div class="mt-3 space-y-2">
      <p
        v-if="pirep.checks.speed.tooFast"
        class="rounded-lg bg-warn-soft px-3 py-2 text-[13px] text-warn"
      >
        <strong class="block">Faster than the aircraft cruises</strong>
        The entered distance and time average more than a quarter over its
        cruise speed.
      </p>
      <p
        v-if="pirep.checks.shortDistance"
        class="rounded-lg bg-warn-soft px-3 py-2 text-[13px] text-warn"
      >
        <strong class="block">Shorter than the direct route</strong>
        The flown distance is well under the distance between the airports.
      </p>
    </div>

    <p
      v-if="pirep.state === 'review'"
      class="mt-4 text-[13px] text-muted-foreground"
    >
      Pay was made when this PIREP was filed. Approving marks it as checked.
    </p>

    <template v-if="pirep.state === 'review'" #footer>
      <Button :disabled="approving" @click="approvePirep">Approve</Button>
      <Button variant="outline" @click="open = false">Close</Button>
    </template>
  </AdminSheet>
</template>

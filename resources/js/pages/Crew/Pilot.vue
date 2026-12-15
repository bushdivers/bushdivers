<script setup lang="ts">
import { Lock, Pencil } from '@lucide/vue'
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

import AwardsCard from '@/components/profile/AwardsCard.vue'
import ProfileHeader from '@/components/profile/ProfileHeader.vue'
import {
  type Award,
  type Pilot,
  type PilotStats,
  type PilotSummary,
  type RankStep,
  type RecentFlight,
  initials,
} from '@/components/profile/profile'
import RankCard from '@/components/profile/RankCard.vue'
import { Button } from '@/components/ui/button'
import { dayMonth } from '@/lib/format'
import { logbook } from '@/routes'
import { detail } from '@/routes/logbook'
import { edit } from '@/routes/profile'

/**
 * A pilot's profile, visible to every member unless the pilot has hidden
 * it. On their own profile the pilot also gets Edit and links into their
 * logbook.
 */
const props = defineProps<{
  /** Only the summary when the profile is private. */
  pilot: PilotSummary | Pilot
  isOwn: boolean
  isPrivate: boolean
  stats?: PilotStats
  ranks?: RankStep[]
  awards?: Award[]
  recentFlights?: RecentFlight[]
}>()

interface FullProfile {
  pilot: Pilot
  stats: PilotStats
  ranks: RankStep[]
  awards: Award[]
  recentFlights: RecentFlight[]
}

/** Everything, when the viewer may see it. */
const full = computed(() =>
  props.isPrivate ? null : (props as unknown as FullProfile)
)

const details = computed(() => {
  if (!full.value) return []
  const p = full.value.pilot
  return [
    { label: 'Callsign', value: p.pilotId, mono: true },
    { label: 'Email', value: p.email, note: 'only you' },
    { label: 'Country', value: p.country },
    { label: 'Simulator', value: p.simulator },
    { label: 'Discord', value: p.discord },
    { label: 'MSFS', value: p.msfs },
    { label: 'Volanta', value: p.volanta },
  ].filter((d) => d.value)
})

const card = 'rounded-2xl border bg-card p-4 shadow-card'
const eyebrow =
  'text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
</script>

<template>
  <Head :title="pilot.name" />

  <div
    v-if="isPrivate"
    class="mx-auto mt-6 max-w-md rounded-2xl border bg-card p-8 text-center shadow-card"
  >
    <span
      class="mx-auto grid size-16 place-items-center rounded-full bg-primary-soft text-xl font-bold text-primary-text"
      aria-hidden="true"
      >{{ initials(pilot.name) }}</span
    >
    <h1 class="mt-3 text-[22px] font-bold">{{ pilot.name }}</h1>
    <p class="text-sm text-muted-foreground">
      <span class="font-mono">{{ pilot.pilotId }}</span>
      <template v-if="pilot.rank"> · {{ pilot.rank.name }}</template>
    </p>
    <p
      class="mt-5 flex items-center justify-center gap-2 rounded-xl bg-surface-2 p-3 text-sm text-foreground-2"
    >
      <Lock class="size-4" aria-hidden="true" />
      This pilot keeps their profile private.
    </p>
  </div>

  <div v-else-if="full" class="space-y-4">
    <ProfileHeader
      :name="full.pilot.name"
      :pilot-id="full.pilot.pilotId"
      :rank="full.pilot.rank"
      :country="full.pilot.country"
      :location="full.pilot.location?.icao"
      :member-since="full.pilot.memberSince"
      :bio="full.pilot.bio"
      :stats="full.stats"
    >
      <template v-if="isOwn" #action>
        <Button as-child variant="outline">
          <Link :href="edit()" prefetch="hover">
            <Pencil aria-hidden="true" /> Edit profile
          </Link>
        </Button>
      </template>
    </ProfileHeader>

    <p
      v-if="isOwn && !full.pilot.profilePublic"
      class="flex items-center gap-2 rounded-xl border bg-surface-2 px-4 py-2.5 text-sm text-foreground-2"
    >
      <Lock class="size-4 shrink-0" aria-hidden="true" />
      Your profile is private: other members only see your name and rank.
    </p>

    <div
      class="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,1fr)] xl:grid-cols-[19rem_minmax(0,1fr)_20rem]"
    >
      <RankCard
        :ranks="full.ranks"
        :rank-id="full.pilot.rank?.id ?? null"
        :minutes="full.stats.minutes"
        :points="full.stats.points"
      />

      <AwardsCard :awards="full.awards" />

      <div class="space-y-4 lg:col-span-2 xl:col-span-1">
        <section :class="card" aria-labelledby="details-title">
          <div class="flex items-center justify-between">
            <h2 id="details-title" :class="eyebrow">Details</h2>
            <Link
              v-if="isOwn"
              :href="edit()"
              class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
              >Edit</Link
            >
          </div>
          <dl class="mt-2 divide-y text-sm">
            <div
              v-for="d in details"
              :key="d.label"
              class="flex items-baseline justify-between gap-4 py-2"
            >
              <dt class="text-muted-foreground">{{ d.label }}</dt>
              <dd
                :class="[
                  'min-w-0 truncate text-right font-semibold',
                  d.mono && 'font-mono',
                ]"
              >
                {{ d.value }}
                <span
                  v-if="d.note"
                  class="ml-1 text-xs font-normal text-muted-foreground"
                  >{{ d.note }}</span
                >
              </dd>
            </div>
          </dl>
        </section>

        <section :class="card" aria-labelledby="recent-title">
          <div class="flex items-center justify-between">
            <h2 id="recent-title" :class="eyebrow">Recent flights</h2>
            <Link
              v-if="isOwn"
              :href="logbook()"
              prefetch="hover"
              class="text-sm font-semibold text-primary-text underline-offset-4 hover:underline"
              >Logbook →</Link
            >
          </div>
          <p
            v-if="!full.recentFlights.length"
            class="mt-2 text-sm text-muted-foreground"
          >
            No flights yet.
          </p>
          <ul v-else class="mt-2 divide-y text-sm">
            <li v-for="f in full.recentFlights" :key="f.id">
              <component
                :is="isOwn ? Link : 'div'"
                v-bind="isOwn ? { href: detail(f.id), prefetch: 'hover' } : {}"
                :class="[
                  'flex items-center gap-3 py-2',
                  isOwn && '-mx-2 rounded-lg px-2 hover:bg-sunken',
                ]"
              >
                <span class="flex-1 font-mono font-semibold"
                  >{{ f.from ?? '—' }} → {{ f.to ?? '—' }}</span
                >
                <span class="font-mono text-xs text-muted-foreground">{{
                  f.type
                }}</span>
                <span class="w-14 text-right font-mono text-xs">{{
                  dayMonth(f.submittedAt)
                }}</span>
              </component>
            </li>
          </ul>
        </section>
      </div>
    </div>
  </div>
</template>

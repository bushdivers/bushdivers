<script setup lang="ts">
import { Deferred } from '@inertiajs/vue3'
import { computed } from 'vue'

import { Badge } from '@/components/ui/badge'
import { count, deg, ft, nm, zulu } from '@/lib/format'

import {
  type Metar,
  categoryBadge,
  cloudsText,
  humidity,
  qnh,
  visibilityText,
  windText,
} from './airport'

/** The airport's full decoded METAR (the deferred `metar` prop). */
const props = defineProps<{ metar?: Metar | null; icao: string }>()

const rows = computed(() => {
  const m = props.metar
  if (!m) return []
  const t = m.temperature?.celsius
  const d = m.dewpoint?.celsius
  const pressure = m.barometer ?? m.pressure
  return [
    { label: 'Wind', value: windText(m) },
    {
      label: 'Variable',
      value: m.wind?.variable
        ? `${deg(m.wind.variable.from)} to ${deg(m.wind.variable.to)}`
        : '—',
    },
    { label: 'Visibility', value: visibilityText(m) },
    {
      label: 'Ceiling',
      value: m.ceiling?.feet ? ft(m.ceiling.feet) : 'None',
    },
    { label: 'Clouds', value: cloudsText(m) },
    {
      label: 'Conditions',
      value: m.conditions?.length
        ? m.conditions.map((c) => c.text ?? c.code).join(', ')
        : '—',
    },
    {
      label: 'Temp / dew',
      value: t === undefined ? '—' : `${t}° / ${d ?? '—'}°C`,
    },
    {
      label: 'Humidity',
      value: humidity(m) === null ? '—' : `${humidity(m)}%`,
    },
    {
      label: 'QNH',
      value:
        qnh(m) === null
          ? '—'
          : `${count(qnh(m))} hPa${pressure?.hg ? ` · ${pressure.hg.toFixed(2)} inHg` : ''}`,
    },
  ]
})
</script>

<template>
  <section aria-labelledby="weather-heading" class="space-y-3">
    <header class="flex items-center justify-between gap-3">
      <h2 id="weather-heading" class="text-sm font-bold">
        Weather at <span class="font-mono">{{ icao }}</span>
      </h2>
      <Badge
        v-if="metar?.flight_category"
        :class="['border-transparent', categoryBadge(metar.flight_category)]"
      >
        {{ metar.flight_category }}
      </Badge>
    </header>

    <Deferred data="metar">
      <template #fallback>
        <p class="text-sm text-muted-foreground">Loading weather…</p>
      </template>

      <template v-if="metar">
        <p
          v-if="metar.distance && metar.bearing !== undefined"
          class="text-xs text-muted-foreground"
        >
          Nearest report: <span class="font-mono">{{ metar.icao }}</span>,
          <span class="font-mono">{{ nm(metar.distance) }}</span> on
          <span class="font-mono">{{ deg(metar.bearing) }}</span>
          <template v-if="metar.observed">
            at <span class="font-mono">{{ zulu(metar.observed) }}</span>
          </template>
        </p>

        <dl class="divide-y text-sm">
          <div
            v-for="row in rows"
            :key="row.label"
            class="flex justify-between gap-4 py-1.5"
          >
            <dt class="text-muted-foreground">{{ row.label }}</dt>
            <dd class="text-right font-mono">{{ row.value }}</dd>
          </div>
        </dl>

        <p
          v-if="metar.raw_text"
          class="rounded-lg bg-sunken px-3 py-2 font-mono text-xs leading-relaxed break-words text-foreground-2"
        >
          {{ metar.raw_text }}
        </p>
        <p v-if="metar.remarks?.length" class="text-xs text-muted-foreground">
          Remarks: {{ metar.remarks.join(' ') }}
        </p>
      </template>
      <p v-else class="text-sm text-muted-foreground">
        No weather report near here.
      </p>
    </Deferred>
  </section>
</template>

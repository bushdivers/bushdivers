<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { Plane } from '@lucide/vue'
import { computed } from 'vue'

import { dispatch } from '@/routes'

/**
 * Shown only while the pilot has a flight filed or in the air; opens
 * Dispatch, which shows the active flight. Below `sm` it's the icon and
 * the word.
 */
const flight = computed(() => usePage().props.activeFlight)
const flying = computed(() => flight.value?.state === 'flying')
</script>

<template>
  <Link
    v-if="flight"
    :href="dispatch()"
    prefetch="click"
    :class="[
      'inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
      flying
        ? 'bg-primary-soft text-primary-text hover:bg-primary-soft/70'
        : 'bg-info-soft text-info hover:bg-info-soft/70',
    ]"
  >
    <span v-if="flying" class="relative flex size-2" aria-hidden="true">
      <span
        class="absolute inline-flex size-full animate-ping rounded-full bg-current opacity-60 motion-reduce:animate-none"
      />
      <span class="relative inline-flex size-2 rounded-full bg-current" />
    </span>
    <Plane v-else class="size-3.5" aria-hidden="true" />
    {{ flying ? 'Flying' : 'Filed' }}
    <span
      v-if="flight.from && flight.to"
      class="hidden font-mono font-normal sm:inline"
    >
      <span aria-hidden="true">·</span> {{ flight.from }}
      <span aria-hidden="true">→</span><span class="sr-only">to</span>
      {{ flight.to }}
    </span>
  </Link>
</template>

<script setup lang="ts">
import { router, useHttp } from '@inertiajs/vue3'
import { Search } from '@lucide/vue'
import { watchDebounced } from '@vueuse/core'
import { ComboboxInput, ComboboxLabel } from 'reka-ui'
import { computed, ref } from 'vue'

import {
  Combobox,
  ComboboxAnchor,
  ComboboxEmpty,
  ComboboxGroup,
  ComboboxItem,
  ComboboxList,
  ComboboxViewport,
} from '@/components/ui/combobox'
import { search } from '@/routes'

import { MIN_QUERY, type SearchResults, hrefFor, noResults } from './search'

/**
 * Search airports, aircraft and pilots. Typing is debounced; picking a
 * result (Enter, or a click) opens its page.
 *
 * Nothing stays selected: the top bar outlives the page, so the box is
 * cleared once a result is picked.
 *
 * Reka's own ComboboxInput is used, not the shadcn one, which is styled
 * for command menus (search icon, bottom border).
 */
defineProps<{ shortcut?: string }>()
const emit = defineEmits<{ done: [] }>()

const query = ref('')
const open = ref(false)
const results = ref<SearchResults>(noResults())
const failed = ref(false)
/** The search the shown results are for. */
const searchedFor = ref('')
const lookup = useHttp<Record<string, never>, SearchResults>({})

const trimmed = computed(() => query.value.trim())

watchDebounced(
  trimmed,
  async (q) => {
    lookup.cancel()
    failed.value = false
    if (q.length < MIN_QUERY) {
      results.value = noResults()
      searchedFor.value = ''
      return
    }
    try {
      const found = await lookup.get(search.url({ query: { q } }))
      if (trimmed.value !== q) return
      results.value = found
      searchedFor.value = q
    } catch {
      if (trimmed.value === q) failed.value = true
    }
  },
  { debounce: 250 }
)

const emptyText = computed(() => {
  if (trimmed.value.length < MIN_QUERY) return 'Type 2 or more characters'
  if (failed.value) return 'Couldn’t search. Try again.'
  if (searchedFor.value !== trimmed.value) return 'Searching…'
  return 'No matches'
})

function go(href: unknown) {
  if (typeof href !== 'string') return
  open.value = false
  query.value = ''
  emit('done')
  router.visit(href)
}

const input = ref<InstanceType<typeof ComboboxInput> | null>(null)
defineExpose({ focus: () => input.value?.$el?.focus() })

const label =
  'px-2 pt-2 pb-1 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase'
const code = 'w-16 shrink-0 font-mono font-semibold'
</script>

<template>
  <Combobox
    v-model:open="open"
    ignore-filter
    :model-value="null"
    :reset-search-term-on-blur="false"
    @update:model-value="go"
  >
    <ComboboxAnchor
      class="flex h-8 w-full cursor-text items-center gap-2 rounded-lg border bg-surface px-2.5 shadow-card focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/50"
    >
      <Search
        class="size-4 shrink-0 text-muted-foreground"
        aria-hidden="true"
      />
      <ComboboxInput
        ref="input"
        v-model="query"
        aria-label="Search airports, aircraft and pilots"
        autocomplete="off"
        spellcheck="false"
        maxlength="40"
        placeholder="Search airports, aircraft, pilots"
        class="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
        @focus="open = trimmed.length > 0"
      />
      <kbd
        v-if="shortcut"
        class="hidden shrink-0 rounded border bg-surface-2 px-1.5 font-mono text-[11px] text-muted-foreground xl:inline"
        aria-hidden="true"
        >{{ shortcut }}</kbd
      >
    </ComboboxAnchor>

    <ComboboxList
      align="start"
      class="w-(--reka-combobox-trigger-width) min-w-80"
    >
      <ComboboxViewport class="max-h-[min(28rem,70dvh)] p-1">
        <ComboboxEmpty
          class="px-2 py-3 text-left text-sm text-muted-foreground"
        >
          {{ emptyText }}
        </ComboboxEmpty>

        <ComboboxGroup v-if="results.airports.length">
          <ComboboxLabel :class="label">Airports</ComboboxLabel>
          <ComboboxItem
            v-for="a in results.airports"
            :key="a.identifier"
            :value="hrefFor.airport(a)"
            class="items-baseline"
          >
            <span :class="code">{{ a.identifier }}</span>
            <span class="sr-only">, </span>
            <span class="min-w-0 flex-1 truncate">{{ a.name }}</span>
            <span class="sr-only">, </span>
            <span class="shrink-0 text-xs text-muted-foreground">
              {{
                [a.isHub ? 'Hub' : null, a.country].filter(Boolean).join(' · ')
              }}
            </span>
          </ComboboxItem>
        </ComboboxGroup>

        <ComboboxGroup v-if="results.aircraft.length">
          <ComboboxLabel :class="label">Aircraft</ComboboxLabel>
          <ComboboxItem
            v-for="a in results.aircraft"
            :key="a.id"
            :value="hrefFor.aircraft(a)"
            class="items-baseline"
          >
            <span :class="code">{{ a.registration }}</span>
            <span class="sr-only">, </span>
            <span class="min-w-0 flex-1 truncate">{{ a.type }}</span>
            <span class="sr-only">, </span>
            <span class="shrink-0 text-xs text-muted-foreground">
              {{
                [
                  a.isMine ? 'Yours' : null,
                  a.location ? `at ${a.location}` : null,
                ]
                  .filter(Boolean)
                  .join(' · ')
              }}
            </span>
          </ComboboxItem>
        </ComboboxGroup>

        <ComboboxGroup v-if="results.pilots.length">
          <ComboboxLabel :class="label">Pilots</ComboboxLabel>
          <ComboboxItem
            v-for="p in results.pilots"
            :key="p.id"
            :value="hrefFor.pilot(p)"
            class="items-baseline"
          >
            <span :class="code">{{ p.pilotId }}</span>
            <span class="sr-only">, </span>
            <span class="min-w-0 flex-1 truncate">{{ p.name }}</span>
          </ComboboxItem>
        </ComboboxGroup>
      </ComboboxViewport>
    </ComboboxList>
  </Combobox>
</template>

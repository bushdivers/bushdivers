<script setup lang="ts">
import { ComboboxInput } from 'reka-ui'
import { computed, ref } from 'vue'

import {
  Combobox,
  ComboboxAnchor,
  ComboboxEmpty,
  ComboboxItem,
  ComboboxList,
  ComboboxViewport,
} from '@/components/ui/combobox'

import { type Suggestion, matchSuggestions } from './dispatch'

/**
 * The destination ICAO: type any airport, or pick a suggestion (your
 * cargo's destinations first). Enter takes the highlighted item; what you
 * typed is the first item whenever it isn't a suggestion itself.
 *
 * Reka's own ComboboxInput is used, not the shadcn one, which is styled
 * for command menus (search icon, bottom border).
 */
const props = defineProps<{ suggestions: Suggestion[]; error: string | null }>()
const emit = defineEmits<{ commit: [icao: string] }>()

const typed = ref('')
const open = ref(false)
const highlighted = ref<string | null>(null)
const found = computed(() => matchSuggestions(props.suggestions, typed.value))

const label: Record<Suggestion['type'], string> = {
  cargo: 'Your cargo',
  previous: 'Where you came from',
  hub: 'Nearest base',
  tour: 'Tour checkpoint',
  fuel: 'Fuel',
}

function commit(icao: string | null | undefined) {
  const code = (icao ?? '').trim().toUpperCase()
  if (!code) return
  open.value = false
  emit('commit', code)
}

// Enter with nothing highlighted (list closed, or no match) takes what's typed.
function onEnter() {
  if (!open.value || !highlighted.value) commit(typed.value)
}

defineExpose({ focus: () => input.value?.$el?.focus() })
const input = ref<InstanceType<typeof ComboboxInput> | null>(null)
</script>

<template>
  <div class="space-y-1">
    <label
      for="destination"
      class="block text-xs font-medium text-muted-foreground"
    >
      Destination
    </label>
    <Combobox
      v-model:open="open"
      ignore-filter
      open-on-focus
      :reset-search-term-on-blur="false"
      :reset-search-term-on-select="false"
      @update:model-value="(v) => commit(v as string)"
      @highlight="(h) => (highlighted = (h?.value as string) ?? null)"
    >
      <ComboboxAnchor
        :class="[
          'flex h-10 w-52 cursor-text items-center rounded-lg border border-dashed bg-surface-2 px-3 focus-within:border-solid focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/50',
          error ? 'border-danger' : 'border-border-strong',
        ]"
      >
        <ComboboxInput
          id="destination"
          ref="input"
          v-model="typed"
          autocomplete="off"
          spellcheck="false"
          maxlength="7"
          placeholder="ICAO"
          :aria-invalid="error ? true : undefined"
          :aria-describedby="error ? 'destination-error' : undefined"
          class="h-full w-full bg-transparent font-mono text-lg uppercase outline-none placeholder:font-sans placeholder:text-base placeholder:text-muted-foreground placeholder:normal-case"
          @keydown.enter="onEnter"
        />
      </ComboboxAnchor>

      <ComboboxList align="end" class="w-72">
        <ComboboxViewport class="p-1">
          <ComboboxEmpty class="px-2 py-3 text-left text-muted-foreground">
            Type an airport's ICAO
          </ComboboxEmpty>
          <ComboboxItem v-if="found.typed" :value="found.typed">
            Use
            <span class="font-mono font-semibold">{{ found.typed }}</span>
          </ComboboxItem>
          <ComboboxItem
            v-for="s in found.matches"
            :key="s.identifier"
            :value="s.identifier"
            class="items-baseline"
          >
            <span class="w-12 shrink-0 font-mono font-semibold">
              {{ s.identifier }}
            </span>
            <span class="sr-only">, </span>
            <span class="min-w-0 flex-1 truncate">{{ s.name }}</span>
            <span class="sr-only">, </span>
            <span class="shrink-0 text-xs text-muted-foreground">
              {{ label[s.type] }}
            </span>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxList>
    </Combobox>
    <p v-if="error" id="destination-error" class="text-sm text-danger">
      {{ error }}
    </p>
  </div>
</template>

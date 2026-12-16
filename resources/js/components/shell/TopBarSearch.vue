<script setup lang="ts">
import { Search } from '@lucide/vue'
import { onKeyStroke, useMediaQuery } from '@vueuse/core'
import { nextTick, ref } from 'vue'

import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet'

import { shortcutLabel } from './search'
import SearchBox from './SearchBox.vue'

/**
 * The top bar's search. From `md` it's a field; below that, a button that
 * opens the same search in a sheet from the top. ⌘K / Ctrl K goes to it.
 */
const wide = useMediaQuery('(min-width: 768px)')
const sheetOpen = ref(false)
const inline = ref<InstanceType<typeof SearchBox> | null>(null)
const inSheet = ref<InstanceType<typeof SearchBox> | null>(null)
const shortcut = shortcutLabel()

async function openSearch() {
  if (wide.value) {
    inline.value?.focus()
    return
  }
  sheetOpen.value = true
  await nextTick()
  inSheet.value?.focus()
}

onKeyStroke('k', (e) => {
  if (!(e.metaKey || e.ctrlKey)) return
  e.preventDefault()
  openSearch()
})

const iconButton =
  'bg-surface shadow-card hover:bg-sunken focus-visible:ring-ring/50 grid size-8 place-items-center rounded-lg border text-foreground-2 outline-none focus-visible:ring-3'
</script>

<template>
  <div class="hidden w-full max-w-sm md:block">
    <SearchBox ref="inline" :shortcut="shortcut" />
  </div>

  <button
    type="button"
    :class="[iconButton, 'md:hidden']"
    aria-label="Search"
    @click="openSearch"
  >
    <Search class="size-4" aria-hidden="true" />
  </button>
  <Sheet v-model:open="sheetOpen">
    <SheetContent side="top" class="p-4">
      <SheetTitle class="sr-only">Search</SheetTitle>
      <SearchBox ref="inSheet" @done="sheetOpen = false" />
    </SheetContent>
  </Sheet>
</template>

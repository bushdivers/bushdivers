<script setup lang="ts">
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetTitle,
} from '@/components/ui/sheet'

/**
 * The panel an Admin row opens on the right: title and one line under it,
 * a scrolling body, and the actions pinned to the bottom.
 */
defineProps<{ title: string; description?: string }>()

const open = defineModel<boolean>('open', { required: true })
</script>

<template>
  <Sheet v-model:open="open">
    <SheetContent
      side="right"
      class="w-full gap-0 bg-card p-0 sm:max-w-[26rem]"
    >
      <div class="border-b px-5 pt-5 pr-12 pb-4">
        <SheetTitle class="text-lg font-bold">{{ title }}</SheetTitle>
        <SheetDescription
          v-if="description"
          class="text-[13px] text-muted-foreground"
        >
          {{ description }}
        </SheetDescription>
      </div>
      <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <slot />
      </div>
      <div
        v-if="$slots.footer"
        class="flex flex-wrap items-center gap-2 border-t px-5 py-4"
      >
        <slot name="footer" />
      </div>
    </SheetContent>
  </Sheet>
</template>

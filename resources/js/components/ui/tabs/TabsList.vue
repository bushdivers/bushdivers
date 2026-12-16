<script setup lang="ts">
import type { TabsListProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { reactiveOmit } from '@vueuse/core'
import { cn } from 'cn'
import { TabsList } from 'reka-ui'

/**
 * Underline tabs: a row of triggers over a hairline. The hairline is an
 * inset shadow, not a border, so the active underline covers it without
 * overhanging: the list scrolls sideways, and any overhang would let it
 * scroll vertically too.
 */
const props = defineProps<TabsListProps & { class?: HTMLAttributes['class'] }>()
const delegatedProps = reactiveOmit(props, 'class')
</script>

<template>
  <TabsList
    data-slot="tabs-list"
    v-bind="delegatedProps"
    :class="
      cn(
        'flex items-end gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--border)]',
        props.class
      )
    "
  >
    <slot />
  </TabsList>
</template>

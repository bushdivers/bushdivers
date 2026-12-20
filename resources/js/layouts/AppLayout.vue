<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { useWindowScroll } from '@vueuse/core'
import { computed, onBeforeUnmount, ref } from 'vue'

import AppSidebar from '@/components/shell/AppSidebar.vue'
import TopBar from '@/components/shell/TopBar.vue'
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet'

// Layout props (setLayoutProps): fullBleed drops the page padding and
// fills the viewport under the top bar; fitViewport keeps the padding but
// trims the bottom, for pages sized to the window (Dispatch).
defineProps<{ fullBleed?: boolean; fitViewport?: boolean }>()

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null)

// Small screens: the sidebar opens as a sheet and closes on navigation.
const navigationOpen = ref(false)
const stopListening = router.on('navigate', () => {
  navigationOpen.value = false
})
onBeforeUnmount(stopListening)

// The sticky top bar gets a shadow once content scrolls under it.
const { y: scrollY } = useWindowScroll()
const scrolled = computed(() => scrollY.value > 0)
</script>

<template>
  <div v-if="user" class="min-h-dvh">
    <aside class="fixed inset-y-0 left-0 hidden w-[232px] lg:block">
      <AppSidebar :user="user" />
    </aside>

    <Sheet v-model:open="navigationOpen">
      <SheetContent
        side="left"
        class="w-[232px] border-none bg-sidebar p-0 text-white"
      >
        <SheetTitle class="sr-only">Navigation</SheetTitle>
        <AppSidebar :user="user" />
      </SheetContent>
    </Sheet>

    <div class="lg:pl-[232px]">
      <!-- Sticky top bar: page-coloured, with a shadow only once scrolled. -->
      <div
        :class="[
          'sticky top-0 z-30 bg-background px-5 transition-shadow lg:px-8',
          scrolled && 'shadow-bar',
        ]"
      >
        <div class="mx-auto max-w-[1340px]">
          <TopBar :user="user" @open-navigation="navigationOpen = true" />
        </div>
      </div>
      <main v-if="fullBleed" id="main" class="relative h-[calc(100dvh-3rem)]">
        <slot />
      </main>
      <div v-else :class="['px-5 lg:px-8', fitViewport ? 'pb-4' : 'pb-12']">
        <main id="main" class="mx-auto max-w-[1340px]">
          <slot />
        </main>
      </div>
    </div>
  </div>

  <!-- Signed-out pages that use the default layout get a plain frame. -->
  <main v-else class="min-h-dvh px-5">
    <slot />
  </main>
</template>

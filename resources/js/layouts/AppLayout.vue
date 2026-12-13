<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'

import AppSidebar from '@/components/shell/AppSidebar.vue'
import TopBar from '@/components/shell/TopBar.vue'
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet'

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null)

// Small screens: the sidebar opens as a sheet and closes on navigation.
const navigationOpen = ref(false)
const stopListening = router.on('navigate', () => {
  navigationOpen.value = false
})
onBeforeUnmount(stopListening)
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
      <!-- Sticky top bar. Same colour as the page, so it reads as unfilled. -->
      <div class="sticky top-0 z-30 bg-background px-5 lg:px-8">
        <div class="mx-auto max-w-[1340px]">
          <TopBar :user="user" @open-navigation="navigationOpen = true" />
        </div>
      </div>
      <div class="px-5 pb-12 lg:px-8">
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

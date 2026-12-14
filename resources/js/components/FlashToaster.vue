<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { onBeforeUnmount } from 'vue'
import { toast } from 'vue-sonner'

import { Toaster } from '@/components/ui/sonner'
import type { SharedProps } from '@/types/inertia'

// Shows the server's flash messages (session `success` / `error`) as toasts:
// once for the page we start on, then once per Inertia response. Watching
// `page.props.flash` missed some partial reloads (Take contract's optimistic
// post on Find contracts), so it listens for responses instead.
function show(flash: SharedProps['flash'] | undefined) {
  if (flash?.success) toast.success(flash.success)
  if (flash?.error) toast.error(flash.error)
}

show(usePage().props.flash)
const stop = router.on('success', (event) =>
  show(event.detail.page.props.flash as SharedProps['flash'] | undefined)
)
onBeforeUnmount(stop)
</script>

<template>
  <Toaster
    position="top-right"
    :toast-options="{
      classes: {
        toast: 'group',
        icon: 'group-data-[type=success]:text-good group-data-[type=error]:text-danger',
      },
    }"
  />
</template>

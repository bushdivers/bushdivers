<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { onBeforeUnmount } from 'vue'
import { toast } from 'vue-sonner'

import { Toaster } from '@/components/ui/sonner'

// Shows the server's flash messages (session `success` / `error`) as toasts.
// They come as Inertia flash data, which is sent once and never kept in the
// page's props, so the `flash` event fires once per message: for the page we
// start on (this mounts with the app, before that first event) and after
// each visit, but not for partial or deferred reloads that follow.
const stop = router.on('flash', (event) => {
  const flash = event.detail.flash
  if (flash.success) toast.success(flash.success)
  if (flash.error) toast.error(flash.error)
})
onBeforeUnmount(stop)
</script>

<template>
  <Toaster
    position="bottom-right"
    :toast-options="{
      classes: {
        toast: 'group',
        icon: 'group-data-[type=success]:text-good group-data-[type=error]:text-danger',
      },
    }"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { watch } from 'vue'
import { toast } from 'vue-sonner'

import { Toaster } from '@/components/ui/sonner'

// Shows the server's flash messages (session `success` / `error`) as toasts.
// Each visit gives a new flash object, so the same message shown twice in a
// row still toasts twice.
const page = usePage()

watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success)
    if (flash?.error) toast.error(flash.error)
  },
  { immediate: true }
)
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

<script setup lang="ts">
import { dashboard, home } from '@/routes'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

// Production error page for 403, 404, 500 and 503 (app/Exceptions/Handler.php).
// It keeps the default layout: the app shell when signed in, bare otherwise.
const props = withDefaults(defineProps<{ status?: number }>(), {
  status: 500,
})

const copy: Record<number, { title: string; message: string }> = {
  403: {
    title: 'Not allowed',
    message: "Sorry, you don't have access to this page.",
  },
  404: {
    title: 'Page not found',
    message: "Sorry, we couldn't find the page you're looking for.",
  },
  500: {
    title: 'Something went wrong',
    message:
      'Something went wrong on our side. Our maintenance crew have been notified.',
  },
  503: {
    title: 'Down for maintenance',
    message: 'Bush Divers is unavailable right now. Please try again shortly.',
  },
}

const content = computed(() => copy[props.status] ?? copy[500])
const page = usePage()
const isSignedIn = computed(() => page.props.auth?.user != null)
</script>

<template>
  <Head :title="content.title" />
  <div class="mx-auto max-w-md px-5 py-20 text-center">
    <img
      v-if="!isSignedIn"
      src="/img/logo.png"
      alt=""
      class="mx-auto size-14"
    />
    <p class="mt-6 font-mono text-sm text-primary-text">Error {{ status }}</p>
    <h1 class="mt-2 text-2xl font-bold">{{ content.title }}</h1>
    <p class="mt-3 text-muted-foreground">{{ content.message }}</p>
    <p class="mt-2 text-muted-foreground">
      If it keeps happening, let us know on Discord.
    </p>
    <Link
      :href="isSignedIn ? dashboard() : home()"
      class="mt-6 inline-block font-semibold text-primary-text underline-offset-4 hover:underline"
    >
      {{ isSignedIn ? 'Back to Home' : 'Go to the start page' }}
    </Link>
  </div>
</template>

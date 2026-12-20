<script setup lang="ts">
import { dashboard } from '@/routes'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

// Shown for any Inertia page that doesn't have a Vue version yet.
const page = usePage()
const isSignedIn = computed(() => page.props.auth?.user != null)
</script>

<template>
  <Head title="Not redesigned yet" />
  <div class="mx-auto max-w-lg py-24 text-center">
    <p class="font-mono text-sm text-primary-text">{{ page.component }}</p>
    <h1 class="mt-2 text-2xl font-bold">
      This page hasn't been redesigned yet
    </h1>
    <p class="mt-3 text-muted-foreground">
      It's part of the Vue upgrade and will be rebuilt before release.
    </p>
    <Link
      v-if="isSignedIn"
      :href="dashboard()"
      class="mt-6 inline-block font-semibold text-primary-text underline-offset-4 hover:underline"
    >
      Back to Home
    </Link>
  </div>
</template>

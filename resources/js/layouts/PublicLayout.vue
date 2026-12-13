<script setup lang="ts">
import { dashboard, home, privacy } from '@/routes'
import { index as loginPage } from '@/routes/login'
import { index as registerPage } from '@/routes/register'
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import ThemeToggle from '@/components/ThemeToggle.vue'
import { Button } from '@/components/ui/button'

// Frame for the signed-out pages (landing, Privacy): a slim header with
// sign-in actions, the page, and a footer. Pages using it set `layout: []`.
const year = new Date().getFullYear()

// Signed-in pilots reach Privacy from links too: offer them a way back.
const page = usePage()
const isSignedIn = computed(() => page.props.auth?.user != null)
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <header class="border-b bg-background">
      <div
        class="mx-auto flex h-14 max-w-[1140px] items-center gap-3 px-5 lg:px-8"
      >
        <Link
          :href="home()"
          class="flex items-center gap-2.5 rounded-lg font-bold outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
        >
          <img src="/img/logo.png" alt="" class="size-8" />
          Bush Divers
        </Link>
        <div class="ml-auto flex items-center gap-2">
          <ThemeToggle />
          <Button v-if="isSignedIn" as-child size="sm" class="font-semibold">
            <Link :href="dashboard()" prefetch="hover">Back to Home</Link>
          </Button>
          <template v-else>
            <Button as-child variant="ghost" size="sm" class="font-semibold">
              <Link :href="loginPage()" prefetch="hover">Log in</Link>
            </Button>
            <Button as-child size="sm" class="font-semibold">
              <Link :href="registerPage()" prefetch="hover">Join</Link>
            </Button>
          </template>
        </div>
      </div>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <footer class="border-t">
      <div
        class="mx-auto flex max-w-[1140px] flex-wrap items-center gap-x-5 gap-y-2 px-5 py-6 text-sm text-muted-foreground lg:px-8"
      >
        <span>© {{ year }} Bush Divers</span>
        <nav aria-label="Footer" class="flex flex-wrap gap-x-5 gap-y-2">
          <Link :href="privacy()" class="hover:text-foreground">Privacy</Link>
          <a
            href="https://www.bushdivers.com/"
            target="_blank"
            rel="noopener"
            class="hover:text-foreground"
          >
            About Bush Divers
          </a>
          <a
            href="https://bush-divers-1.gitbook.io/bush-divers/"
            target="_blank"
            rel="noopener"
            class="hover:text-foreground"
          >
            Docs
          </a>
        </nav>
      </div>
    </footer>
  </div>
</template>

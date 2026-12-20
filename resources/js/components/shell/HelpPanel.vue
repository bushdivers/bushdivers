<script setup lang="ts">
import { router, useHttp, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ChevronRight } from '@lucide/vue'
import { watchDebounced } from '@vueuse/core'
import {
  computed,
  nextTick,
  onBeforeUnmount,
  ref,
  useTemplateRef,
  watch,
} from 'vue'

import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetTitle,
  SheetTrigger,
} from '@/components/ui/sheet'
import { help } from '@/routes'
import { search as searchHelp } from '@/routes/help'

import { type HelpTopic, type HelpTopicSummary, helpSlug } from './help'

/**
 * The Help panel: the help topic for the page the pilot is on, its related
 * topics, and every topic. Topics are markdown files in resources/help.
 *
 * A sheet on the right without the dark overlay (non-modal), so the page
 * stays in view while reading. It loads when opened, starting from the
 * current page each time, and closes on Esc, a click outside or when a
 * link in it opens another page.
 */
const open = defineModel<boolean>('open', { required: true })

const page = usePage()
const topic = ref<HelpTopic | null>(null)
const failed = ref(false)
const showAll = ref(false)
/** Topics opened before this one, for Back. */
const history = ref<string[]>([])
const request = useHttp<Record<string, never>, HelpTopic>({})

async function load(query: { page: string } | { topic: string }) {
  request.cancel()
  failed.value = false
  showAll.value = false
  try {
    topic.value = await request.get(help.url({ query }))
  } catch {
    failed.value = true
  }
}

const loadForPage = () => load({ page: page.component })

// A new topic, or the list of all topics, starts at the top.
const scroller = useTemplateRef<HTMLElement>('scroller')
watch(
  [topic, showAll],
  () => {
    if (scroller.value) scroller.value.scrollTop = 0
  },
  { flush: 'post' }
)

// Search in All topics: titles and text, on the server.
const query = ref('')
const results = ref<HelpTopicSummary[] | null>(null)
const searchFailed = ref(false)
const searchRequest = useHttp<
  Record<string, never>,
  { topics: HelpTopicSummary[] }
>({})
const searchInput = useTemplateRef<InstanceType<typeof Input>>('searchInput')

watchDebounced(
  () => query.value.trim(),
  async (q) => {
    searchRequest.cancel()
    searchFailed.value = false
    if (!q) {
      results.value = null
      return
    }
    try {
      const found = await searchRequest.get(searchHelp.url({ query: { q } }))
      if (query.value.trim() === q) results.value = found.topics
    } catch {
      if (query.value.trim() === q) searchFailed.value = true
    }
  },
  { debounce: 250 }
)

const listed = computed(() => results.value ?? topic.value?.topics ?? [])

async function showAllTopics() {
  query.value = ''
  results.value = null
  showAll.value = true
  await nextTick()
  ;(searchInput.value?.$el as HTMLInputElement | undefined)?.focus()
}

watch(open, (isOpen) => {
  if (!isOpen) return
  history.value = []
  topic.value = null
  loadForPage()
})

function openTopic(slug: string) {
  if (topic.value) history.value.push(topic.value.slug)
  load({ topic: slug })
}

function back() {
  if (showAll.value) {
    showAll.value = false
    return
  }
  const slug = history.value.pop()
  if (slug) load({ topic: slug })
}

/** Topic links open in the panel; links to the app's pages visit them. */
function onContentClick(event: MouseEvent) {
  const link = (event.target as Element).closest('a')
  if (!link) return
  const href = link.getAttribute('href')
  const slug = helpSlug(href)
  if (slug) {
    event.preventDefault()
    openTopic(slug)
  } else if (href?.startsWith('/') && !link.target) {
    event.preventDefault()
    router.visit(href)
  }
}

const stopListening = router.on('navigate', () => {
  open.value = false
})
onBeforeUnmount(stopListening)

const row =
  'flex w-full items-center justify-between gap-2 px-5 py-2.5 text-left text-sm hover:bg-sunken focus-visible:bg-sunken outline-none'
</script>

<template>
  <Sheet v-model:open="open" :modal="false">
    <!-- The Help button: as the trigger it toggles the panel, and a click on it isn't a click outside. -->
    <SheetTrigger as-child><slot /></SheetTrigger>
    <SheetContent
      side="right"
      class="w-full gap-0 bg-card p-0 sm:max-w-[26rem]"
    >
      <div class="border-b px-5 pt-5 pr-12 pb-4">
        <div class="flex h-6 items-center gap-1">
          <Button
            v-if="showAll || history.length"
            variant="ghost"
            size="icon-xs"
            class="-ml-1.5"
            aria-label="Back"
            @click="back"
          >
            <ArrowLeft aria-hidden="true" />
          </Button>
          <p class="eyebrow">Help</p>
        </div>
        <SheetTitle class="text-lg font-bold">
          {{ showAll ? 'All topics' : (topic?.title ?? 'Help') }}
        </SheetTitle>
        <SheetDescription class="sr-only">
          Help for the page you're on, and related topics.
        </SheetDescription>
      </div>

      <div ref="scroller" class="min-h-0 flex-1 overflow-y-auto">
        <div v-if="failed" class="space-y-3 px-5 py-4 text-sm" role="alert">
          <p>Couldn’t load help.</p>
          <Button variant="outline" size="sm" @click="loadForPage"
            >Try again</Button
          >
        </div>

        <div v-else-if="!topic" class="space-y-3 px-5 py-4" aria-busy="true">
          <div class="h-4 w-3/4 animate-pulse rounded bg-sunken" />
          <div class="h-4 w-full animate-pulse rounded bg-sunken" />
          <div class="h-4 w-5/6 animate-pulse rounded bg-sunken" />
        </div>

        <div v-else-if="showAll" class="py-2">
          <div class="px-5 pt-2 pb-3">
            <label for="help-search" class="sr-only">Search help</label>
            <Input
              id="help-search"
              ref="searchInput"
              v-model="query"
              type="search"
              placeholder="Search help"
              autocomplete="off"
            />
          </div>
          <p
            v-if="searchFailed"
            class="px-5 py-2 text-sm text-muted-foreground"
            role="alert"
          >
            Couldn’t search. Try again.
          </p>
          <p
            v-else-if="results && !results.length"
            class="px-5 py-2 text-sm text-muted-foreground"
            role="status"
          >
            No topics match “{{ query.trim() }}”.
          </p>
          <ul v-else class="divide-y border-t">
            <li v-for="t in listed" :key="t.slug">
              <button type="button" :class="row" @click="openTopic(t.slug)">
                {{ t.title }}
                <ChevronRight
                  class="size-4 text-muted-foreground"
                  aria-hidden="true"
                />
              </button>
            </li>
          </ul>
        </div>

        <template v-else>
          <!-- eslint-disable vue/no-v-html -- our markdown, rendered on the server with raw HTML stripped -->
          <div
            class="help-prose px-5 py-4"
            @click="onContentClick"
            v-html="topic.html"
          />
          <!-- eslint-enable vue/no-v-html -->

          <section v-if="topic.related.length" class="border-t py-3">
            <h3 class="px-5 pb-1 eyebrow">Related</h3>
            <ul class="divide-y">
              <li v-for="r in topic.related" :key="r.slug">
                <button type="button" :class="row" @click="openTopic(r.slug)">
                  {{ r.title }}
                  <ChevronRight
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                  />
                </button>
              </li>
            </ul>
          </section>
        </template>
      </div>

      <div v-if="topic && !showAll" class="border-t px-5 py-3">
        <Button variant="ghost" size="sm" class="-ml-2" @click="showAllTopics">
          All topics
        </Button>
      </div>
    </SheetContent>
  </Sheet>
</template>

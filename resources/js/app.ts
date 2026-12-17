import '@fontsource-variable/inter'
import '@fontsource-variable/jetbrains-mono'
import { createInertiaApp, router } from '@inertiajs/vue3'
// Global, before app.css, which restyles the map controls. The JS loads
// with the map pages (BaseMap).
import 'maplibre-gl/dist/maplibre-gl.css'
import { type DefineComponent, createApp, h } from 'vue'
import 'vue-sonner/style.css'

import '../css/app.css'
import FlashToaster from './components/FlashToaster.vue'
import NotRedesigned from './components/NotRedesigned.vue'
import AppLayout from './layouts/AppLayout.vue'
import { postError } from './lib/errors'

// Prefetched pages carry a snapshot of shared data (balance, location...).
// After anything that may change data, drop the prefetch cache so the next
// page is fetched fresh.
router.on('finish', (event) => {
  if (event.detail.visit.method !== 'get') router.flushAll()
})

type PageModule = { default: DefineComponent }

// Each page is its own chunk, loaded when it's first visited, so a page only
// downloads what it uses (maplibre comes with the map pages).
const pages = import.meta.glob<PageModule>('./pages/**/*.vue')

createInertiaApp({
  title: (title) => (title ? `${title} - Bush Divers` : 'Bush Divers'),
  resolve: (name) => {
    // Pages that haven't been redesigned yet show a placeholder (see CLAUDE.md).
    const page = pages[`./pages/${name}.vue`]

    return page
      ? page().then((module) => module.default)
      : (NotRedesigned as PageModule['default'])
  },
  // Every page gets the app shell unless it sets its own layout; pages with
  // their own frame (the Auth pages) set `layout: []` for none.
  layout: () => AppLayout,
  setup({ el, App, props, plugin }) {
    const app = createApp({
      render: () => [h(App, props), h(FlashToaster)],
    })
    app.config.errorHandler = (error, _instance, info) => {
      console.error(error)
      postError(error, info)
    }
    app.use(plugin).mount(el)
  },
  progress: { color: 'var(--accent)' },
})

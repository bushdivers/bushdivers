import '@fontsource-variable/inter'
import '@fontsource-variable/jetbrains-mono'
import { createInertiaApp } from '@inertiajs/vue3'
import axios from 'axios'
import { setWorkerUrl } from 'maplibre-gl'
import maplibreWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'
import 'maplibre-gl/dist/maplibre-gl.css'
import { type DefineComponent, createApp, h } from 'vue'
import 'vue-sonner/style.css'

import '../css/app.css'
import FlashToaster from './components/FlashToaster.vue'
import NotRedesigned from './components/NotRedesigned.vue'
import AppLayout from './layouts/AppLayout.vue'
import { postError } from './lib/errors'

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
setWorkerUrl(maplibreWorkerUrl)

type PageModule = { default: DefineComponent & { layout?: unknown } }

const pages = import.meta.glob<PageModule>('./pages/**/*.vue', { eager: true })

createInertiaApp({
  title: (title) => (title ? `${title} - Bush Divers` : 'Bush Divers'),
  resolve: (name) => {
    // Pages that haven't been redesigned yet show a placeholder (see CLAUDE.md).
    const page = pages[`./pages/${name}.vue`] ?? {
      default: NotRedesigned as PageModule['default'],
    }

    // Pages use the app shell unless they set their own layout (or `null`).
    if (page.default.layout === undefined) {
      page.default.layout = AppLayout
    }
    return page
  },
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

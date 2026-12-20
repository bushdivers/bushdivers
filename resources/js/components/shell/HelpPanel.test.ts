import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h, nextTick } from 'vue'

import HelpPanel from './HelpPanel.vue'
import type { HelpTopic, HelpTopicSummary } from './help'
import { helpSlug } from './help'

const get =
  vi.fn<(url: string) => Promise<HelpTopic | { topics: HelpTopicSummary[] }>>()
const visit = vi.fn()
let navigate: () => void = () => {}

vi.mock('@inertiajs/vue3', () => ({
  router: {
    visit: (url: string) => visit(url),
    on: (_event: string, callback: () => void) => {
      navigate = callback
      return () => {}
    },
  },
  usePage: () => ({ component: 'Dispatch/Dispatch' }),
  useHttp: () => ({ get, cancel: () => {} }),
}))

const all = [
  { slug: 'dispatch', title: 'Dispatching a flight' },
  { slug: 'trips', title: 'Planning a trip' },
]
const topics: Record<string, HelpTopic> = {
  dispatch: {
    slug: 'dispatch',
    title: 'Dispatching a flight',
    html: '<p>See <a href="help:trips">trips</a> or <a href="/jumpseat">the jumpseat</a>.</p>',
    related: [{ slug: 'trips', title: 'Planning a trip' }],
    topics: all,
  },
  trips: {
    slug: 'trips',
    title: 'Planning a trip',
    html: '<p>Trips.</p>',
    related: [],
    topics: all,
  },
}
const forPage: Record<string, string> = {
  'Dispatch/Dispatch': 'dispatch',
  'Trips/Load': 'trips',
}

// The sheet is portalled to the body.
const body = () => document.body
const title = () => body().querySelector('h2')?.textContent?.trim()
const button = (text: string) =>
  [...body().querySelectorAll('button')].find(
    (b) =>
      b.textContent?.trim() === text || b.getAttribute('aria-label') === text
  )!

let wrapper: ReturnType<typeof mount>
/** The panel's open state, as it last reported it. */
let isOpen = false

async function mountPanel() {
  isOpen = false
  wrapper = mount(HelpPanel, {
    props: {
      open: false,
      'onUpdate:open': (v: boolean) => {
        isOpen = v
        wrapper.setProps({ open: v })
      },
    },
    slots: { default: () => h('button', { 'aria-label': 'Help' }) },
    attachTo: document.body,
  })
}

async function openPanel() {
  await mountPanel()
  button('Help').click()
  await flushPromises()
}

beforeEach(() => {
  get.mockImplementation(async (url) => {
    const { pathname, searchParams: query } = new URL(url, 'http://x')
    if (pathname.endsWith('/search')) {
      const q = query.get('q')!.toLowerCase()
      return { topics: all.filter((t) => t.title.toLowerCase().includes(q)) }
    }
    return topics[query.get('topic') ?? forPage[query.get('page')!]]
  })
})

afterEach(() => {
  wrapper?.unmount()
  document.body.innerHTML = ''
  get.mockReset()
  visit.mockReset()
})

describe('helpSlug', () => {
  it('reads help: links only', () => {
    expect(helpSlug('help:trips')).toBe('trips')
    expect(helpSlug('help:')).toBeNull()
    expect(helpSlug('/trips')).toBeNull()
    expect(helpSlug(null)).toBeNull()
  })
})

describe('HelpPanel', () => {
  it('opens from the Help button on the topic for the page, without an overlay', async () => {
    await openPanel()
    expect(isOpen).toBe(true)
    expect(get.mock.calls[0][0]).toContain('page=Dispatch%2FDispatch')
    expect(title()).toBe('Dispatching a flight')
    expect(body().textContent).toContain('Related')
    expect(body().querySelector('[data-slot="sheet-overlay"]')).toBeNull()
  })

  it('closes from the Help button too', async () => {
    await openPanel()
    button('Help').click()
    await nextTick()
    expect(isOpen).toBe(false)
  })

  it('follows topic links in the panel, with Back', async () => {
    await openPanel()
    body().querySelector<HTMLAnchorElement>('a[href="help:trips"]')!.click()
    await flushPromises()
    expect(title()).toBe('Planning a trip')

    button('Back').click()
    await flushPromises()
    expect(title()).toBe('Dispatching a flight')
  })

  it('opens related topics and lists all topics', async () => {
    await openPanel()
    button('Planning a trip').click()
    await flushPromises()
    expect(title()).toBe('Planning a trip')

    button('All topics').click()
    await nextTick()
    expect(title()).toBe('All topics')
    button('Back').click()
    await nextTick()
    expect(title()).toBe('Planning a trip')
  })

  it('starts each topic at the top', async () => {
    await openPanel()
    const scroller = body().querySelector<HTMLElement>('.overflow-y-auto')!
    scroller.scrollTop = 300
    button('Planning a trip').click()
    await flushPromises()
    expect(scroller.scrollTop).toBe(0)
  })

  it('searches all topics', async () => {
    vi.useFakeTimers()
    await openPanel()
    button('All topics').click()
    await nextTick()
    const input = body().querySelector<HTMLInputElement>('#help-search')!
    expect(document.activeElement).toBe(input)

    input.value = 'trip'
    input.dispatchEvent(new Event('input'))
    await vi.advanceTimersByTimeAsync(300)
    await flushPromises()
    expect(get.mock.lastCall![0]).toContain('/api/help/search?q=trip')
    expect(button('Planning a trip')).toBeTruthy()
    expect(button('Dispatching a flight')).toBeUndefined()

    input.value = 'zzz'
    input.dispatchEvent(new Event('input'))
    await vi.advanceTimersByTimeAsync(300)
    await flushPromises()
    expect(body().querySelector('[role="status"]')?.textContent).toContain(
      'No topics match “zzz”.'
    )
    vi.useRealTimers()
  })

  it('visits app links and closes when the page changes', async () => {
    await openPanel()
    body().querySelector<HTMLAnchorElement>('a[href="/jumpseat"]')!.click()
    expect(visit).toHaveBeenCalledWith('/jumpseat')

    navigate()
    await nextTick()
    expect(isOpen).toBe(false)
  })

  it('offers a retry when loading fails', async () => {
    get.mockRejectedValueOnce(new Error('offline'))
    await openPanel()
    expect(body().querySelector('[role="alert"]')?.textContent).toContain(
      'Couldn’t load help.'
    )

    button('Try again').click()
    await flushPromises()
    expect(title()).toBe('Dispatching a flight')
  })
})

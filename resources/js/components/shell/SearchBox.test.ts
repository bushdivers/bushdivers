import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest'

import SearchBox from './SearchBox.vue'
import TopBarSearch from './TopBarSearch.vue'
import type { SearchResults } from './search'
import { shortcutLabel } from './search'

const visit = vi.fn()
const get = vi.fn<(url: string) => Promise<SearchResults>>()

vi.mock('@inertiajs/vue3', () => ({
  router: { visit: (url: string) => visit(url) },
  useHttp: () => ({ get, cancel: () => {}, processing: false }),
}))

const found: SearchResults = {
  airports: [
    { identifier: 'AYMH', name: 'Mount Hagen', country: 'PG', isHub: true },
  ],
  aircraft: [
    {
      id: 7,
      registration: 'P2-BDA',
      type: 'Cessna Caravan',
      location: 'AYPY',
      isMine: true,
    },
  ],
  pilots: [{ id: 12, pilotId: 'BDV0012', name: 'Amelia E' }],
}

// The list is portalled to the body.
const text = (el: Element) => el.textContent?.replace(/\s+/g, ' ').trim()
const options = () =>
  [...document.body.querySelectorAll('[role="option"]')].map(text)
const groups = () =>
  [...document.body.querySelectorAll('[role="group"]')].map(
    (g) => text(g.firstElementChild!) // the group's heading
  )
const listText = () =>
  text(document.body.querySelector('[role="listbox"]') ?? document.body)

beforeAll(() => {
  // jsdom has no layout, so Reka's scrolling to the highlighted option is a no-op.
  Element.prototype.scrollIntoView = () => {}
})

afterEach(() => {
  document.body.innerHTML = ''
  visit.mockReset()
  get.mockReset()
})

async function typeInto(wrapper: ReturnType<typeof mount>, value: string) {
  const input = wrapper.get('input')
  await input.trigger('focus')
  await input.setValue(value)
  // Past the debounce.
  await vi.waitFor(() => expect(get).toHaveBeenCalled(), { timeout: 1000 })
  await flushPromises()
}

describe('SearchBox', () => {
  it('asks for two characters before searching', async () => {
    const wrapper = mount(SearchBox, { attachTo: document.body })
    const input = wrapper.get('input')
    await input.trigger('focus')
    await input.setValue('a')
    await new Promise((r) => setTimeout(r, 300))
    await flushPromises()

    expect(get).not.toHaveBeenCalled()
    expect(listText()).toContain('Type 2 or more characters')
    wrapper.unmount()
  })

  it('groups results into airports, aircraft and pilots', async () => {
    get.mockResolvedValue(found)
    const wrapper = mount(SearchBox, { attachTo: document.body })
    await typeInto(wrapper, 'aym')

    expect(get.mock.calls[0]![0]).toBe('/api/search?q=aym')
    expect(groups()).toEqual(['Airports', 'Aircraft', 'Pilots'])
    expect(options()).toEqual([
      'AYMH, Mount Hagen, Hub · PG',
      'P2-BDA, Cessna Caravan, Yours · at AYPY',
      'BDV0012, Amelia E',
    ])
    wrapper.unmount()
  })

  it('says when nothing matches', async () => {
    get.mockResolvedValue({ airports: [], aircraft: [], pilots: [] })
    const wrapper = mount(SearchBox, { attachTo: document.body })
    await typeInto(wrapper, 'zzzz')

    expect(listText()).toContain('No matches')
    wrapper.unmount()
  })

  it('opens the picked result from the keyboard', async () => {
    get.mockResolvedValue(found)
    const wrapper = mount(SearchBox, { attachTo: document.body })
    await typeInto(wrapper, 'aym')

    // The first result is highlighted; one down is the aircraft.
    const input = wrapper.get('input')
    await input.trigger('keydown', { key: 'ArrowDown' })
    await input.trigger('keydown', { key: 'Enter' })

    await vi.waitFor(() => expect(visit).toHaveBeenCalledWith('/aircraft/7'))
    expect((input.element as HTMLInputElement).value).toBe('')
    expect(wrapper.emitted('done')).toHaveLength(1)
    wrapper.unmount()
  })
})

describe('TopBarSearch', () => {
  it('focuses the search on Ctrl K', async () => {
    window.matchMedia = ((query: string) => ({
      matches: true,
      media: query,
      addEventListener: () => {},
      removeEventListener: () => {},
    })) as unknown as typeof window.matchMedia
    const wrapper = mount(TopBarSearch, { attachTo: document.body })
    await flushPromises()

    window.dispatchEvent(
      new KeyboardEvent('keydown', { key: 'k', ctrlKey: true })
    )
    await flushPromises()

    expect(document.activeElement).toBe(wrapper.get('input').element)
    wrapper.unmount()
  })
})

describe('shortcutLabel', () => {
  it('shows ⌘K on Apple devices and Ctrl K elsewhere', () => {
    expect(shortcutLabel('MacIntel')).toBe('⌘K')
    expect(shortcutLabel('Win32')).toBe('Ctrl K')
  })
})

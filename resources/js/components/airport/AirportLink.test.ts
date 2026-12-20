import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { type Slots, h } from 'vue'

import AirportLink from './AirportLink.vue'
import AirportSummary from './AirportSummary.vue'
import type { AirportInfo } from './airport'

vi.mock('@inertiajs/vue3', () => ({
  // Like Inertia's Link: its own click handler replaces any passed in, and
  // it visits without the browser navigating.
  Link: {
    props: ['href'],
    inheritAttrs: false,
    render(this: { $slots: Slots; $attrs: object; href: string }) {
      const onClick = (e: Event) => e.preventDefault()
      return h(
        'a',
        { ...this.$attrs, href: this.href, onClick },
        this.$slots.default?.()
      )
    },
  },
}))

const strip = (over: Partial<AirportInfo> = {}): AirportInfo => ({
  id: 1,
  identifier: 'AYMH',
  name: 'Mount Hagen',
  country: 'Papua New Guinea',
  flag: 'https://flags.example/pg.png',
  lat: -5.8,
  lon: 144.3,
  altitude: 5388,
  size: 2,
  is_hub: false,
  is_thirdparty: false,
  sim_type: ['fs24'],
  longest_runway_length: 7180,
  longest_runway_width: 98,
  longest_runway_surface: 'A',
  avgas_price: '5.10',
  avgas_qty: 1200,
  jetfuel_price: null,
  jetfuel_qty: 0,
  ...over,
})

describe('AirportSummary', () => {
  it('shows the name, country, runway, sims and fuel', () => {
    const text = mount(AirportSummary, { props: { airport: strip() } }).text()
    expect(text).toContain('Mount Hagen')
    expect(text).toContain('AYMH · Papua New Guinea')
    expect(text).toMatch(/Asphalt 7,180 ft · elev 5,388 ft/)
    expect(text).toContain('MSFS 2024')
    expect(text).toContain('100LL')
    expect(text).not.toContain('Jet A')
  })

  it('tags water and hub airports', () => {
    const text = mount(AirportSummary, {
      props: { airport: strip({ is_hub: true, longest_runway_surface: 'W' }) },
    }).text()
    expect(text).toContain('Hub')
    expect(text).toContain('Water')
  })

  it('leaves out what it does not know', () => {
    const wrapper = mount(AirportSummary, {
      props: {
        airport: strip({
          country: null,
          flag: null,
          altitude: null,
          longest_runway_length: null,
          avgas_qty: 0,
          sim_type: null,
        }),
      },
    })
    expect(wrapper.find('img').exists()).toBe(false)
    expect(wrapper.text()).not.toContain('·')
    expect(wrapper.text()).not.toContain('100LL')
    expect(wrapper.text()).not.toContain('No fuel')
  })
})

describe('AirportLink', () => {
  afterEach(() => {
    document.body.innerHTML = ''
  })

  it("links the ICAO code to the airport's page", () => {
    const link = mount(AirportLink, { props: { airport: strip() } }).get('a')
    expect(link.text()).toBe('AYMH')
    expect(link.attributes('href')).toBe('/airports/AYMH')
  })

  it("doesn't pass clicks on to a clickable row", async () => {
    const onRowClick = vi.fn()
    const wrapper = mount({
      render: () =>
        h('div', { onClick: onRowClick }, [
          h(AirportLink, { airport: strip() }),
        ]),
    })
    await wrapper.get('a').trigger('click')
    expect(onRowClick).not.toHaveBeenCalled()
  })

  it('shows the profile when focused from the keyboard', async () => {
    const wrapper = mount(AirportLink, {
      props: { airport: strip() },
      attachTo: document.body,
    })
    await wrapper.get('a').trigger('focus')
    await vi.waitFor(() =>
      expect(document.body.textContent).toContain('Mount Hagen')
    )
    wrapper.unmount()
    await flushPromises()
  })
})

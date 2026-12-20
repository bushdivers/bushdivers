import type { ActiveFlight } from '@/types/inertia'
import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { type Slots, h } from 'vue'

import FlightStatusChip from './FlightStatusChip.vue'

let activeFlight: ActiveFlight | null = null

vi.mock('@inertiajs/vue3', () => ({
  Link: {
    props: ['href'],
    render(this: { $slots: Slots; href: { url: string } }) {
      return h('a', { href: this.href.url }, this.$slots.default?.())
    },
  },
  usePage: () => ({ props: { activeFlight } }),
}))

const render = (flight: ActiveFlight | null) => {
  activeFlight = flight
  return mount(FlightStatusChip)
}

describe('FlightStatusChip', () => {
  it('is hidden without a flight', () => {
    expect(render(null).find('a').exists()).toBe(false)
  })

  it('shows a filed flight and links to Dispatch', () => {
    const link = render({ state: 'filed', from: 'AYPY', to: 'AYMH' }).get('a')
    expect(link.attributes('href')).toBe('/dispatch')
    expect(link.text().replace(/\s+/g, ' ')).toBe('Filed · AYPY →to AYMH')
  })

  it('shows a flight in the air', () => {
    const link = render({ state: 'flying', from: 'AYPY', to: 'AYMH' }).get('a')
    expect(link.text()).toMatch(/^Flying/)
    expect(link.find('.animate-ping').exists()).toBe(true)
  })
})

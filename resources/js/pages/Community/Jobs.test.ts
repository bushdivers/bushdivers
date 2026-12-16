import type {
  Ferry,
  Mission,
  MissionAirport,
} from '@/components/community/community'
import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { type Slots, h } from 'vue'

import Jobs from './Jobs.vue'

let here = 'AYPY'

vi.mock('@inertiajs/vue3', () => ({
  Head: { render: () => null },
  Link: {
    props: ['href'],
    render(this: { $slots: Slots; href: { url: string } }) {
      return h('a', { href: this.href.url }, this.$slots.default?.())
    },
  },
  usePage: () => ({
    props: { auth: { user: { location: { identifier: here } } } },
  }),
}))
// maplibre needs WebGL; the map isn't what's under test.
vi.mock('@/components/community/MissionRouteMap.vue', () => ({
  default: { render: () => null },
}))

const ap = (icao: string): MissionAirport => ({
  id: 1,
  identifier: icao,
  icao,
  name: `${icao} strip`,
  country: 'PG',
  flag: null,
  lat: 0,
  lon: 0,
  altitude: 5000,
  size: 2,
  is_hub: false,
  is_thirdparty: false,
  sim_type: null,
  longest_runway_length: 1800,
  longest_runway_width: 60,
  longest_runway_surface: 'G',
  avgas_price: null,
  avgas_qty: null,
  jetfuel_price: null,
  jetfuel_qty: null,
})

const mission: Mission = {
  id: 1,
  name: 'Supply AYMR',
  description: '<p>Hello</p><script>alert(1)</script>',
  allowPrivate: false,
  hub: ap('AYMR'),
}

const ferry = (over: Partial<Ferry>): Ferry => ({
  id: 1,
  registration: 'P2-AAA',
  type: 'C208',
  name: 'Caravan',
  location: ap('AYPY'),
  distance: 120,
  pilot: null,
  isMe: false,
  ...over,
})

const render = (ferries: Ferry[]) =>
  mount(Jobs, {
    props: {
      mission,
      jobs: [],
      ferries,
      contributors: [],
      lastMission: null,
    },
  })

describe('Community jobs', () => {
  it('shows the last mission when none is live', () => {
    const w = mount(Jobs, {
      props: {
        mission: null,
        lastMission: {
          name: 'Coffee run',
          hub: null,
          completedAt: '2026-12-01T12:00:00+00:00',
          jobs: 4,
          pilots: 1,
        },
      },
    })
    expect(w.text()).toContain('No community mission running right now')
    expect(w.text()).toContain('Coffee run')
    expect(w.text()).toContain('1 Dec 2026')
    expect(w.text()).toContain('1 pilot')
  })

  it('sanitises the description and states the aircraft rule', () => {
    const w = render([])
    expect(w.html()).toContain('<p>Hello</p>')
    expect(w.html()).not.toContain('<script>')
    expect(w.text()).toContain('Fleet aircraft only.')
  })
})

describe('Ferry flights', () => {
  // Tabs render only the open panel, so open the ferries one.
  async function ferries(list: Ferry[]) {
    const w = render(list)
    const trigger = w
      .findAll('button')
      .find((b) => b.text().startsWith('Ferry flights'))!
    await trigger.trigger('mousedown', { button: 0 })
    return w
  }

  it("offers Dispatch with the aircraft when it's your ferry and you're with it", async () => {
    here = 'AYPY'
    const w = await ferries([
      ferry({ isMe: true, pilot: { pilotId: 'BDV0001', name: 'Me' } }),
    ])
    const a = w.findAll('a').find((l) => l.text() === 'Dispatch')
    expect(a?.attributes('href')).toBe('/dispatch?aircraft=P2-AAA')
  })

  it("offers the jumpseat when it's your ferry somewhere else", async () => {
    here = 'AYMH'
    const w = await ferries([
      ferry({ isMe: true, pilot: { pilotId: 'BDV0001', name: 'Me' } }),
    ])
    expect(w.text()).toContain('Jumpseat to AYPY')
    expect(w.findAll('a').some((l) => l.text() === 'Dispatch')).toBe(false)
  })

  it('shows nothing to do on other ferries', async () => {
    here = 'AYPY'
    const w = await ferries([ferry({})])
    expect(w.text()).toContain('Unassigned')
    expect(w.findAll('a').some((l) => l.text() === 'Dispatch')).toBe(false)
  })
})

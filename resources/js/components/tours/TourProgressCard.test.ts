import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { type Slots, h } from 'vue'

import TourProgressCard from './TourProgressCard.vue'
import type { MyTour, TourStop } from './tours'

const post = vi.fn()
let location = 'AYMH'

vi.mock('@inertiajs/vue3', () => ({
  Link: {
    props: ['href'],
    render(this: { $slots: Slots; href: { url: string } }) {
      return h('a', { href: this.href.url }, this.$slots.default?.())
    },
  },
  usePage: () => ({
    props: { auth: { user: { location: { identifier: location } } } },
  }),
  useForm: () => ({ processing: false, post }),
}))

const stop = (icao: string, distance: number | null): TourStop => ({
  icao,
  name: `${icao} strip`,
  lat: 0,
  lon: 0,
  runway: 1800,
  surface: 'Grass',
  altitude: 5000,
  distance,
})
const stops = [stop('AYPY', null), stop('AYMH', 60), stop('AYMR', 40)]

const render = (mine: MyTour | null) =>
  mount(TourProgressCard, { props: { tourId: 3, stops, mine, pilots: 9 } })

describe('TourProgressCard', () => {
  it('offers Join before joining', async () => {
    const card = render(null)
    expect(card.text()).toContain('Join to track your progress')
    await card.get('button').trigger('click')
    expect(post).toHaveBeenCalledWith('/tours/3/join', expect.anything())
  })

  it('shows the next leg and dispatches it on the tour', () => {
    location = 'AYMH'
    const card = render({
      done: 1,
      nextLeg: 2,
      rank: 4,
      joinedAt: '2026-11-02',
    })
    expect(card.text()).toContain('1 / 2 legs')
    expect(card.text()).toContain('60 nm flown')
    expect(card.text()).toContain('Ranked #4 of 9')
    expect(card.text()).toContain('AYMH → AYMR')
    expect(card.text()).not.toContain("You're at")
    expect(card.get('a').attributes('href')).toBe('/dispatch?tour=3')
    expect(card.get('a').text()).toBe('Dispatch leg 2')
  })

  it('says where the pilot is when they are away from the leg', () => {
    location = 'PATK'
    const card = render({
      done: 1,
      nextLeg: 2,
      rank: 4,
      joinedAt: '2026-11-02',
    })
    expect(card.text()).toContain("You're at PATK")
  })

  it('says the tour is complete once every leg is flown', () => {
    const card = render({
      done: 2,
      nextLeg: null,
      rank: 1,
      joinedAt: '2026-11-02',
    })
    expect(card.text()).toContain('Tour complete')
    expect(card.find('a').exists()).toBe(false)
  })
})

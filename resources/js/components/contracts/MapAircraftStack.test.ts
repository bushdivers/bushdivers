import type { AirportInfo } from '@/components/airport/airport'
import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'

import MapAircraftStack from './MapAircraftStack.vue'
import type { AircraftGroup, MapAircraft } from './contract'

vi.mock('@inertiajs/vue3', () => ({ Link: { template: '<a><slot /></a>' } }))

const AYMH = { id: 9, identifier: 'AYMH', lat: -5.8, lon: 144.3 } as AirportInfo
const plane = (id: number, registration: string): MapAircraft => ({
  id,
  registration,
  owner_id: 0,
  location: AYMH,
  fleet: { type: 'C172', manufacturer: 'Cessna', name: '172' },
})
const group = (...aircraft: MapAircraft[]): AircraftGroup => ({
  key: 'apt:9',
  position: AYMH,
  aircraft,
})

function stack(g: AircraftGroup) {
  return mount(MapAircraftStack, {
    props: { group: g, userId: 5, openKey: null },
    attachTo: document.body,
  })
}

describe('MapAircraftStack', () => {
  it('shows a lone aircraft as one button, with no count', () => {
    const w = stack(group(plane(1, 'P2-AAA')))
    expect(w.text()).not.toContain('+')
    expect(w.findAll('button')).toHaveLength(1)
    expect(w.find('[aria-label="P2-AAA, Cessna 172"]').exists()).toBe(true)
    w.unmount()
  })

  it('folds several aircraft into one marker with +n until opened', async () => {
    const w = stack(
      group(plane(1, 'P2-AAA'), plane(2, 'P2-BBB'), plane(3, 'P2-CCC'))
    )
    const toggle = w.get('[aria-label="3 aircraft at AYMH"]')
    expect(toggle.text()).toContain('+2')
    expect(toggle.attributes('aria-expanded')).toBe('false')

    await toggle.trigger('click')
    expect(toggle.attributes('aria-expanded')).toBe('true')
    const first = w.get('[aria-label="P2-AAA, Cessna 172"]')
    expect(first.classes()).not.toContain('invisible')
    expect(first.attributes('style')).toContain('translate: 0px -34px')

    // Esc folds it again.
    await first.trigger('keydown', { key: 'Escape' })
    expect(toggle.attributes('aria-expanded')).toBe('false')
    expect(first.classes()).toContain('invisible')
    w.unmount()
  })
})

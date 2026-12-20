import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { type Slots, h } from 'vue'

import Stepper, { type Step } from './Stepper.vue'

vi.mock('@inertiajs/vue3', () => ({
  Link: {
    props: ['href'],
    render(this: { $slots: Slots; href: string }) {
      return h('a', { href: this.href }, this.$slots.default?.())
    },
  },
}))

const steps: Step[] = [
  { label: 'Aircraft', detail: 'P2-BDA', href: '/trips/1/aircraft' },
  { label: 'Load', href: '/trips/1/load' },
  { label: 'Review', href: '/trips/1' },
]

const render = (current: number, list = steps) =>
  mount(Stepper, { props: { steps: list, current, label: 'Trip steps' } })

describe('Stepper', () => {
  it('marks the current step and the done ones', () => {
    const items = render(1).findAll('li')
    expect(items[1].attributes('aria-current')).toBe('step')
    expect(items[0].attributes('aria-current')).toBeUndefined()
    expect(items[0].text()).toContain('(done)')
    expect(items[0].find('svg').exists()).toBe(true)
    expect(items[1].text()).not.toContain('(done)')
    expect(items[2].text()).toContain('3')
  })

  it('links every step with an href except the current one', () => {
    const links = render(1)
      .findAll('a')
      .map((a) => a.attributes('href'))
    expect(links).toEqual(['/trips/1/aircraft', '/trips/1'])
  })

  it('leaves steps without an href as plain text', () => {
    const wrapper = render(0, [
      { label: 'Aircraft', href: '/trips/new' },
      { label: 'Load' },
      { label: 'Review' },
    ])
    expect(wrapper.findAll('a')).toHaveLength(0)
  })

  it('shows a step detail beside its label', () => {
    expect(render(1).findAll('li')[0].text()).toContain('P2-BDA')
  })

  it('names the steps for assistive tech', () => {
    expect(render(0).get('nav').attributes('aria-label')).toBe('Trip steps')
  })
})

import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeAll, describe, expect, it } from 'vitest'

import DestinationField from './DestinationField.vue'
import type { Suggestion } from './dispatch'

const suggestions: Suggestion[] = [
  { type: 'cargo', identifier: 'AYGD', name: 'Gimi Airstrip' },
  { type: 'hub', identifier: 'AYMH', name: 'Mount Hagen' },
]

function setup() {
  return mount(DestinationField, {
    props: { suggestions, error: null },
    attachTo: document.body,
  })
}

// The list is portalled to the body.
const options = () =>
  [...document.body.querySelectorAll('[role="option"]')].map((o) =>
    o.textContent?.replace(/\s+/g, ' ').trim()
  )

// jsdom has no layout, so Reka's scrolling to the highlighted option is a no-op.
beforeAll(() => {
  Element.prototype.scrollIntoView = () => {}
})

afterEach(() => {
  document.body.innerHTML = ''
})

describe('DestinationField', () => {
  it('filters the suggestions as you type, offering what you typed first', async () => {
    const wrapper = setup()
    const input = wrapper.get('input')

    await input.trigger('focus')
    await input.setValue('ayg')
    await flushPromises()
    expect(options()).toEqual(['Use AYG', 'AYGD, Gimi Airstrip, Your cargo'])

    await input.setValue('hagen')
    await flushPromises()
    expect(options()).toEqual(['Use HAGEN', 'AYMH, Mount Hagen, Nearest base'])
    wrapper.unmount()
  })

  it('takes what was typed on Enter', async () => {
    const wrapper = setup()
    const input = wrapper.get('input')

    await input.setValue('aygn')
    await input.trigger('keydown', { key: 'Enter' })
    await flushPromises()

    expect(wrapper.emitted('commit')?.at(-1)).toEqual(['AYGN'])
    wrapper.unmount()
  })

  it('shows the lookup error with the field', () => {
    const wrapper = mount(DestinationField, {
      props: { suggestions, error: "ZZZZ isn't an airport you can fly to" },
    })
    const input = wrapper.get('input')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(wrapper.get(`#${input.attributes('aria-describedby')}`).text()).toBe(
      "ZZZZ isn't an airport you can fly to"
    )
  })
})

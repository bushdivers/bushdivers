import { process } from '@/routes/pireps'
import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { type Slots, h, reactive } from 'vue'

import Submission from './Submission.vue'

const submit = vi.fn()

vi.mock('@inertiajs/vue3', () => ({
  // Plain stubs: no head tags, and links as anchors.
  Head: { render: () => null },
  Link: {
    render(this: { $slots: Slots }) {
      return h('a', this.$slots.default?.())
    },
  },
  useForm: (data: object) =>
    reactive({
      ...data,
      errors: {},
      processing: false,
      submit,
      clearErrors: vi.fn(),
    }),
}))

const airport = (identifier: string, lat: number) => ({
  id: lat,
  identifier,
  name: `${identifier} airport`,
  lat,
  lon: 0,
})

function render() {
  return mount(Submission, {
    props: {
      pirep: {
        id: 'abc',
        planned_fuel: '101',
        // One degree of latitude apart: 60 nm.
        dep_airport: airport('AYMH', 0),
        arr_airport: airport('AYOW', 1),
      },
      aircraft: {
        registration: 'P2-LNS',
        fleet: { manufacturer: 'Beechcraft', name: 'King Air', fuel_type: 2 },
      },
    } as never,
  })
}

const hint = (wrapper: ReturnType<typeof render>, id: string) =>
  wrapper.find(`#${id}-hint`).text()

describe('Submission', () => {
  it('hints at the fuel loaded and the direct distance', () => {
    const wrapper = render()
    expect(hint(wrapper, 'fuel_used')).toBe('You loaded 101 gal of Jet A.')
    expect(hint(wrapper, 'distance')).toBe(
      "Direct, it's 60 nm. Enter what you flew."
    )
    // The hint is announced with its field.
    expect(wrapper.find('#distance').attributes('aria-describedby')).toBe(
      'distance-hint'
    )
  })

  it('reads the flight time back in hours', async () => {
    const wrapper = render()
    expect(hint(wrapper, 'flight_time_mins')).toBe(
      'Minutes from block off to block on.'
    )
    await wrapper.find('#flight_time_mins').setValue('85')
    expect(hint(wrapper, 'flight_time_mins')).toBe("That's 1:25 h.")
  })

  it('submits this pirep for review', async () => {
    const wrapper = render()
    await wrapper.find('form').trigger('submit')
    expect(submit).toHaveBeenCalledWith(process())
  })
})

import { cancel } from '@/routes/dispatch'
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { type Slots, h, ref } from 'vue'

import ActiveDispatch from './ActiveDispatch.vue'

const submit = vi.fn()

vi.mock('@inertiajs/vue3', () => ({
  // Plain stubs: no head tags, and links as anchors.
  Head: { render: () => null },
  Link: {
    render(this: { $slots: Slots }) {
      return h('a', this.$slots.default?.())
    },
  },
  usePage: () => ({ props: { auth: { user: { id: 1 } } } }),
  useForm: (data: object) => ({ ...data, processing: false, submit }),
}))
vi.mock('@/composables/useMetar', () => ({ useMetar: () => ref(null) }))

const airport = (identifier: string, lat: number) => ({
  id: lat,
  identifier,
  name: `${identifier} airport`,
  lat,
  lon: 147,
})

function render() {
  return mount(ActiveDispatch, {
    attachTo: document.body,
    props: {
      pirep: {
        id: 'abc',
        state: 1,
        planned_fuel: '40',
        is_empty: false,
        tour: null,
        variant: null,
        dep_airport: airport('AYMH', -5.8),
        arr_airport: airport('AYGD', -6.5),
      },
      aircraft: {
        id: 1,
        registration: 'P2-KDE',
        fleet: {
          manufacturer: 'Cessna',
          name: '172',
          type: 'C172',
          fuel_type: 1,
        },
      },
      cargo: [],
      cargoWeight: 0,
      passengerCount: 0,
    } as never,
  })
}

const button = (name: string) =>
  [...document.body.querySelectorAll('button')].find(
    (b) => b.textContent?.trim() === name
  )

describe('ActiveDispatch', () => {
  beforeEach(() => submit.mockClear())
  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('asks before cancelling, and cancels this pirep once confirmed', async () => {
    const wrapper = render()
    button('Cancel dispatch')!.click()
    await flushPromises()

    const dialog = document.body.querySelector('[role="alertdialog"]')
    expect(dialog?.textContent).toContain('Cancel this dispatch?')
    expect(submit).not.toHaveBeenCalled()

    // The dialog's own button is the second "Cancel dispatch".
    const confirm = [...dialog!.querySelectorAll('button')].find(
      (b) => b.textContent?.trim() === 'Cancel dispatch'
    )
    confirm!.click()
    await flushPromises()

    expect(submit).toHaveBeenCalledWith(cancel())
    wrapper.unmount()
  })

  it('keeps the flight when the pilot backs out', async () => {
    const wrapper = render()
    button('Cancel dispatch')!.click()
    await flushPromises()
    button('Keep flight')!.click()
    await flushPromises()

    expect(submit).not.toHaveBeenCalled()
    expect(document.body.querySelector('[role="alertdialog"]')).toBeNull()
    wrapper.unmount()
  })
})

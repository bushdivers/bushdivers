import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'

import LoanCard from './LoanCard.vue'
import type { Credit, Loan, LoanTerms } from './finances'

const patch = vi.fn()
const toastError = vi.fn()

vi.mock('@inertiajs/vue3', () => ({
  router: { patch: (...args: unknown[]) => patch(...args) },
}))
vi.mock('vue-sonner', () => ({
  toast: { error: (message: string) => toastError(message) },
}))
vi.mock('@/routes/loans', () => ({
  autoPay: { url: () => '/loans/auto-pay' },
}))

// The real Switch and dialog bring in Reka UI portals; the card's behaviour
// is all in how it answers the switch.
const SwitchStub = defineComponent({
  props: { modelValue: Boolean },
  emits: ['update:modelValue'],
  setup(props, { emit }) {
    return () =>
      h('button', {
        id: 'auto-pay',
        'data-on': String(props.modelValue),
        onClick: () => emit('update:modelValue', !props.modelValue),
      })
  },
})

const loan: Loan = {
  borrowed: 20000,
  owed: 12000,
  monthlyPayment: 900,
  nextPaymentAt: '2027-01-01T00:00:00Z',
  dueAtNextPayment: 900,
  interestSoFar: 640,
  autoPay: false,
  arrears: 0,
  paidOffBy: '2028-03-01T00:00:00Z',
}
const credit: Credit = {
  limit: 50000,
  owed: 12000,
  available: 38000,
  nextRank: null,
}
const terms: LoanTerms = { apr: 0.065, termMonths: 24, lateFee: 150 }

type PatchOptions = {
  optimistic: (current: Record<string, unknown>) => Record<string, unknown>
  onHttpException: () => void
  onNetworkError: () => void
  only: string[]
}

function flipAutoPay() {
  const wrapper = mount(LoanCard, {
    props: { loan, credit, terms, balance: 5000 },
    global: { stubs: { Switch: SwitchStub, LoanDialog: true } },
  })
  wrapper.get('#auto-pay').trigger('click')
  const [url, data, options] = patch.mock.calls[0] as [
    string,
    Record<string, unknown>,
    PatchOptions,
  ]
  return { url, data, options }
}

describe('LoanCard auto-pay', () => {
  beforeEach(() => {
    patch.mockReset()
    toastError.mockReset()
  })

  it('sends the new setting and reloads only the loan and upcoming costs', () => {
    const { url, data, options } = flipAutoPay()
    expect(url).toBe('/loans/auto-pay')
    expect(data).toEqual({ autoPay: true })
    expect(options.only).toEqual(['loan', 'comingUp'])
  })

  it('flips the switch at once without touching the rest of the loan', () => {
    const { options } = flipAutoPay()
    const next = options.optimistic({ loan, balance: 5000 })
    expect(next).toEqual({ loan: { ...loan, autoPay: true } })
    // Only the loan prop is replaced; Inertia restores it if the request fails.
    expect(Object.keys(next)).toEqual(['loan'])
  })

  it('says so when the server refuses', () => {
    flipAutoPay().options.onHttpException()
    expect(toastError).toHaveBeenCalledWith(
      'Couldn’t change auto-pay. Try again.'
    )
  })

  it('says so when the network fails', () => {
    flipAutoPay().options.onNetworkError()
    expect(toastError).toHaveBeenCalledWith(
      'Couldn’t reach Bush Divers. Try again.'
    )
  })
})

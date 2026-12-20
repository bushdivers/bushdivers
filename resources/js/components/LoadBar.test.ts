import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import LoadBar, { type LoadPart } from './LoadBar.vue'

const render = (parts: LoadPart[], max: number) =>
  mount(LoadBar, { props: { parts, max, label: 'Payload' } })

const widths = (wrapper: ReturnType<typeof render>) =>
  wrapper.findAll('[role="img"] > div').map((d) => d.attributes('style'))

describe('LoadBar', () => {
  it('scales each part against the limit', () => {
    const bar = render(
      [
        { label: 'Cargo', value: 500, class: 'bg-info' },
        { label: 'Fuel', value: 250, class: 'bg-warn' },
      ],
      1000
    )
    expect(widths(bar)).toEqual(['width: 50%;', 'width: 25%;'])
    expect(bar.get('[role="img"]').attributes('aria-label')).toBe(
      'Payload: 750 lb of 1,000 lb'
    )
    expect(bar.get('[role="img"]').classes()).not.toContain('ring-danger')
  })

  it('scales to the total and flags the edge when over the limit', () => {
    const bar = render(
      [
        { label: 'Cargo', value: 1200, class: 'bg-info' },
        { label: 'Fuel', value: 400, class: 'bg-warn' },
      ],
      1000
    )
    expect(widths(bar)).toEqual(['width: 75%;', 'width: 25%;'])
    expect(bar.get('[role="img"]').attributes('aria-label')).toBe(
      'Payload: 1,600 lb of 1,000 lb, over the limit'
    )
    expect(bar.get('[role="img"]').classes()).toContain('ring-danger')
  })

  it('treats negative parts as empty and copes with a zero limit', () => {
    const bar = render([{ label: 'Cargo', value: -50, class: 'bg-info' }], 0)
    expect(widths(bar)).toEqual(['width: 0%;'])
    expect(bar.get('[role="img"]').classes()).not.toContain('ring-danger')
  })
})

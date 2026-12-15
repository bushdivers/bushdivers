import { describe, expect, it } from 'vitest'

import { lookupError } from './airports'

describe('lookupError', () => {
  it("uses the server's message", () => {
    expect(lookupError('{"error":"Airport not found"}', 'x')).toBe(
      'Airport not found'
    )
  })
  it('falls back when the body is not a message', () => {
    expect(lookupError('<html>', 'Lookup failed')).toBe('Lookup failed')
    expect(lookupError(undefined, 'Lookup failed')).toBe('Lookup failed')
    expect(lookupError('{"message":1}', 'Lookup failed')).toBe('Lookup failed')
  })
})

import { describe, expect, it } from 'vitest'

import { fileSize } from './fleet'

describe('fileSize', () => {
  it('reads as KB under a megabyte and MB above', () => {
    expect(fileSize(200)).toBe('1 KB')
    expect(fileSize(312 * 1024)).toBe('312 KB')
    expect(fileSize(2.44 * 1024 * 1024)).toBe('2.4 MB')
  })
})

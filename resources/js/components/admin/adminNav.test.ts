import { describe, expect, it } from 'vitest'

import { adminNav, isStaff } from './adminNav'

const keys = (user: { is_admin: boolean; user_roles: string[] }) =>
  adminNav(user).flatMap((g) => g.items.map((i) => i.key))

describe('admin nav', () => {
  it('gives admins every section', () => {
    expect(keys({ is_admin: true, user_roles: [] })).toEqual([
      'dashboard',
      'contracts',
      'cargo-types',
      'missions',
      'tours',
      'aircraft',
      'airports',
      'hubs',
      'users',
      'pireps',
    ])
  })

  it('gives a role its own sections and the dashboard', () => {
    expect(keys({ is_admin: false, user_roles: ['tour_admin'] })).toEqual([
      'dashboard',
      'missions',
      'tours',
    ])
    expect(
      adminNav({ is_admin: false, user_roles: ['tour_admin'] }).map(
        (g) => g.label
      )
    ).toEqual(['Overview', 'Operations'])
  })

  it('treats roles without an admin page as not staff', () => {
    expect(isStaff({ is_admin: false, user_roles: ['fleet_manager'] })).toBe(
      false
    )
    expect(keys({ is_admin: false, user_roles: ['fleet_manager'] })).toEqual([])
    expect(isStaff({ is_admin: false, user_roles: ['airport_manager'] })).toBe(
      true
    )
  })
})

import { describe, expect, it } from 'vitest'
import { routes } from '@/router'

function flattenPaths(records: typeof routes, prefix = ''): string[] {
  return records.flatMap((record) => {
    const full = record.path.startsWith('/')
      ? record.path
      : `${prefix.replace(/\/$/, '')}/${record.path}`.replace(/\/+/g, '/')
    const childPaths = record.children ? flattenPaths(record.children, full) : []
    return [full, ...childPaths]
  })
}

describe('application router security boundaries', () => {
  it('exposes zero public registration routes', () => {
    const allPaths = flattenPaths(routes)
    expect(allPaths.some((p) => p.includes('register') || p.includes('signup'))).toBe(false)
  })

  it('protects /admin routes with requiresOwnerAuth meta', () => {
    const adminRoute = routes.find((r) => r.path === '/admin')
    expect(adminRoute?.meta?.requiresOwnerAuth).toBe(true)
  })

  it('lazy-loads admin layout and every admin page so public visitors do not download admin chunks', () => {
    const adminLogin = routes.find((r) => r.path === '/admin/login')
    const adminRoute = routes.find((r) => r.path === '/admin')

    expect(typeof adminLogin?.component).toBe('function')
    expect(typeof adminRoute?.component).toBe('function')
    expect(adminRoute?.children?.length).toBeGreaterThan(0)
    for (const child of adminRoute?.children ?? []) {
      expect(typeof child.component).toBe('function')
    }
  })
})

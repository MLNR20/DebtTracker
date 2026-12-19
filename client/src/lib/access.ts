import type { Access } from '../types/access'

const ACCESS_KEY = 'auth_access'

export function getStoredAccess(): Access | null {
  const raw = localStorage.getItem(ACCESS_KEY)
  if (!raw) return null
  try {
    return JSON.parse(raw) as Access
  } catch {
    return null
  }
}

export function saveAccess(access: Access) {
  localStorage.setItem(ACCESS_KEY, JSON.stringify(access))
}

export function clearAccess() {
  localStorage.removeItem(ACCESS_KEY)
}

export function canOpenPath(access: Access | null, path: string): boolean {
  if (!access) return false
  return access.pages.some((page) => page.page_path === path)
}

/**
 * Whether the role may do `permission` on the page at `path`, used to hide
 * actions. The API enforces the same rule, so unknown permissions are allowed.
 */
export function canDo(access: Access | null, path: string, permission: string): boolean {
  const permissions = access?.pages.find((page) => page.page_path === path)?.permissions
  return permissions ? permissions.includes(permission) : true
}

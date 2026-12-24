import type { AuthUser } from '../types/auth'

/** The signed-in user as saved at login, or null. */
export function getStoredUser(): AuthUser | null {
  const raw = localStorage.getItem('auth_user')
  if (!raw) return null
  try {
    return JSON.parse(raw) as AuthUser
  } catch {
    return null
  }
}

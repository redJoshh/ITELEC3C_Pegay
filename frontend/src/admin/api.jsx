import { ADMIN_TOKEN, BASE, clearToken, getToken, http, setToken } from '../api/http'

// The admin app keeps its own token, so an admin and a normal account can be signed in side by side.
const call = (path, options = {}) => http(path, { ...options, tokenKey: ADMIN_TOKEN })

export const hasToken = () => Boolean(getToken(ADMIN_TOKEN))

export function login(email, password) {
  return call('/auth/login', { method: 'POST', body: { email, password } })
}

// Only an admin account may use this app: any other role is signed straight back out.
export async function verifyOtp(email, code) {
  const { token, user } = await call('/auth/otp/verify', { method: 'POST', body: { email, code } })
  setToken(token, ADMIN_TOKEN)
  if (user.role_name !== 'admin') {
    await logout()
    throw new Error('This account is not an admin account.')
  }
  return user
}

export function resendOtp(email) {
  return call('/auth/otp/resend', { method: 'POST', body: { email } })
}

export function me() {
  return call('/me')
}

export async function logout() {
  try {
    await call('/auth/logout', { method: 'POST' })
  } catch {
    // Signing out locally is what matters.
  } finally {
    clearToken(ADMIN_TOKEN)
  }
}

// A7: { stats, listings_over_time, outcomes, top_vendors }
export function dashboard() {
  return call('/admin/dashboard')
}

// A5: paginated { data: [user], meta: { current_page, last_page, total, stats } }
export function listUsers({ role, status, search, page = 1 }) {
  const query = new URLSearchParams({ page: String(page), per_page: '15' })
  if (role) query.set('role', role)
  if (status) query.set('status', status)
  if (search) query.set('search', search)
  return call(`/admin/users?${query}`, { raw: true })
}

export const approve = (id) => call(`/admin/users/${id}/approve`, { method: 'POST' })
export const reject = (id) => call(`/admin/users/${id}/reject`, { method: 'POST' })
export const activate = (id) => call(`/admin/users/${id}/activate`, { method: 'POST' })
export const deactivate = (id) => call(`/admin/users/${id}/deactivate`, { method: 'POST' })

// The ID and permit are on a private disk behind an admin-only route, so the file is fetched
// with the token and opened from a blob URL.
export async function openDocument(userId, type) {
  const tab = window.open('', '_blank')
  if (!tab) throw new Error('Allow pop-ups for this site to view the file.')
  const res = await fetch(`${BASE}/admin/users/${userId}/documents/${type}`, {
    headers: { Authorization: `Bearer ${getToken(ADMIN_TOKEN)}` },
  })
  if (!res.ok) {
    tab.close()
    const body = await res.json().catch(() => ({}))
    throw new Error(body.message || 'Could not open the file.')
  }
  const url = URL.createObjectURL(await res.blob())
  tab.location.href = url
}

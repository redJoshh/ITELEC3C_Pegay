// The one place that talks to the Laravel API (backend/routes/api). Every client in src/api
// and src/admin/api.jsx goes through http().
export const BASE = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/$/, '')

export const APP_TOKEN = 'pegay-token'
export const ADMIN_TOKEN = 'pegay-admin-token'

export const getToken = (key = APP_TOKEN) => localStorage.getItem(key)
export const setToken = (token, key = APP_TOKEN) => localStorage.setItem(key, token)
export const clearToken = (key = APP_TOKEN) => localStorage.removeItem(key)

function firstError(errors) {
  const first = errors && Object.values(errors)[0]
  return Array.isArray(first) ? first[0] : first
}

/**
 * http('/listings'), http('/listings/1/claim', { method: 'POST' }), http('/auth/register', { form }).
 * Resolves to `body.data ?? body` (or the whole body with `raw`), or null for 204.
 * Rejects with an Error carrying `status`, `errors` (Laravel validation) and `body`.
 */
export async function http(path, { method = 'GET', body, form, raw = false, tokenKey = APP_TOKEN } = {}) {
  const headers = { Accept: 'application/json' }
  const token = getToken(tokenKey)
  if (token) headers.Authorization = `Bearer ${token}`

  let payload
  if (form) payload = form
  else if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
    payload = JSON.stringify(body)
  }

  let res
  try {
    res = await fetch(`${BASE}${path}`, { method, headers, body: payload })
  } catch {
    throw Object.assign(new Error('Cannot reach the Pegay server. Is the backend running?'), { status: 0 })
  }

  if (res.status === 204) return null

  const data = await res.json().catch(() => ({}))

  if (!res.ok) {
    if (res.status === 401 && token) {
      clearToken(tokenKey)
      window.dispatchEvent(new CustomEvent('pegay:logout', { detail: { tokenKey } }))
    }
    const message = res.status === 422 && data.errors ? firstError(data.errors) || data.message : data.message || 'Something went wrong. Please try again.'
    throw Object.assign(new Error(message), { status: res.status, errors: data.errors || {}, body: data })
  }

  return raw ? data : (data.data ?? data)
}

/** Builds FormData from a plain object, skipping null/undefined/'' values. */
export function toForm(values) {
  const form = new FormData()
  for (const [key, value] of Object.entries(values)) {
    if (value === null || value === undefined || value === '') continue
    form.append(key, value)
  }
  return form
}

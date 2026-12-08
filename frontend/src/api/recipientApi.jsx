import { cancelClaim, claimListing, getListing, getListings, submitPickupCode } from './listings'

const BASE = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'
const USE_MOCK = import.meta.env.VITE_USE_MOCK !== 'false'

async function http(path, opts = {}) {
  const res = await fetch(`${BASE}${path}`, {
    ...opts,
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${localStorage.getItem('pegay-token') || ''}`,
      ...opts.headers,
    },
  })
  const body = await res.json().catch(() => ({}))
  if (!res.ok) throw Object.assign(new Error(body.message || 'Request failed'), { status: res.status })
  return body.data ?? body
}

export const api = {
  listings: () => (USE_MOCK ? getListings() : http('/listings')),
  listing: (id) => (USE_MOCK ? getListing(id) : http(`/listings/${id}`)),
  myClaims: () => (USE_MOCK ? getListings().then((list) => list.filter((l) => l.claim?.is_mine)) : http('/my-claims')),
  claim: (id) => (USE_MOCK ? claimListing(id) : http(`/listings/${id}/claim`, { method: 'POST' })),
  cancel: (id) => (USE_MOCK ? cancelClaim(id) : http(`/listings/${id}/cancel`, { method: 'POST' })),
  verifyCode: (id, code) =>
    USE_MOCK ? submitPickupCode(id, code) : http(`/listings/${id}/verify-code`, { method: 'POST', body: JSON.stringify({ pickup_code: code }) }),
}

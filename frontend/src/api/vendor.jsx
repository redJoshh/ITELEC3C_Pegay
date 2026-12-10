import { clearToken, http, toForm } from './http'

// Every vendor screen reads the dashboard payload (A8 + A9):
// { vendor, listings, claims, partners, requests, other_charities, followers, meals, stats }.
// Every vendor action answers with the same payload, so pages can setData(fresh).
function dashboard(body) {
  const vendor = body.vendor ? { ...body.vendor, lat: body.vendor.lat == null ? null : Number(body.vendor.lat), lng: body.vendor.lng == null ? null : Number(body.vendor.lng) } : body.vendor
  return { ...body, vendor, listings: (body.listings || []).map(withCharityWindow) }
}

// "Charities first for N minutes", shown in the listing panel: the head start the vendor chose.
function withCharityWindow(listing) {
  const start = new Date(listing.pickup_start).getTime()
  const end = listing.priority_ends_at ? new Date(listing.priority_ends_at).getTime() : start
  return { ...listing, charity_window: Math.max(0, Math.round((end - start) / 60000)) }
}

const post = (path) => http(path, { method: 'POST' }).then(dashboard)

export function getVendor() {
  return http('/vendor/dashboard').then(dashboard)
}

// Vendor Settings: { business, contact, is_verified, partners, notifications, stats }
export function getVendorSettings() {
  return http('/me/vendor-settings')
}

// Returns the updated user.
export function saveBusiness(form) {
  return http('/me/vendor/business', { method: 'PUT', body: form })
}

export function saveVendorContact(form) {
  return http('/me/vendor/contact', { method: 'PUT', body: form })
}

export async function deactivateVendor() {
  await http('/me/deactivate', { method: 'POST' })
  clearToken()
  return null
}

// The form asks "closes in N minutes" and "charities first for M minutes"; the API wants times.
export function addListing(form) {
  const now = Date.now()
  const closesIn = Number(form.closes_in)
  const charityWindow = Number(form.charity_window)

  return http('/vendor/listings', {
    method: 'POST',
    form: toForm({
      food_name: form.food_name?.trim(),
      food_description: form.food_description?.trim() || form.food_name?.trim(),
      notes: form.notes?.trim(),
      quantity: Number(form.quantity),
      photo: form.photo || null,
      pickup_start: new Date(now).toISOString(),
      pickup_end: new Date(now + closesIn * 60000).toISOString(),
      priority_ends_at: charityWindow > 0 ? new Date(now + charityWindow * 60000).toISOString() : null,
    }),
  }).then(dashboard)
}

export function cancelListings(ids) {
  return http('/vendor/listings/cancel', { method: 'POST', body: { listing_ids: ids } }).then(dashboard)
}

export const acceptClaim = (id) => post(`/vendor/claims/${id}/accept`)
export const declineClaim = (id) => post(`/vendor/claims/${id}/decline`)
export const confirmPickup = (id) => post(`/vendor/claims/${id}/confirm-pickup`)
export const excuseNoShow = (id) => post(`/vendor/claims/${id}/excuse`)

export const linkCharity = (charityId) => post(`/vendor/partners/${charityId}`)
export const approveCharity = (charityId) => post(`/vendor/partners/${charityId}/approve`)
export const declineCharity = (charityId) => post(`/vendor/partners/${charityId}/decline`)
export const moveCharityUp = (charityId) => post(`/vendor/partners/${charityId}/move-up`)
export const unlinkCharity = (charityId) => http(`/vendor/partners/${charityId}`, { method: 'DELETE' }).then(dashboard)

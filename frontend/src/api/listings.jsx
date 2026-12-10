import { http } from './http'

// Vendor coordinates arrive as decimal strings; the map and distance maths want numbers.
export function normalizeListing(listing) {
  if (!listing?.vendor) return listing
  const { lat, lng } = listing.vendor
  return { ...listing, vendor: { ...listing.vendor, lat: lat == null ? null : Number(lat), lng: lng == null ? null : Number(lng) } }
}

const many = (list) => (Array.isArray(list) ? list.map(normalizeListing) : [])

// Available Now: every listing this user may still claim (B2).
export function getListings() {
  return http('/listings?per_page=50&sort=closing').then(many)
}

// Listing detail with the stage tracker (B3).
export function getListing(id) {
  return http(`/listings/${id}`, { raw: true }).then((body) => ({
    ...normalizeListing(body.data),
    current_stage: body.current_stage,
    stages: body.stages,
    server_time: body.server_time,
  }))
}

// My pickups (B6): waiting first, then picked up.
export function getMyClaims() {
  return http('/my-claims').then(many)
}

export function claimListing(id) {
  return http(`/listings/${id}/claim`, { method: 'POST' }).then(normalizeListing)
}

export function cancelClaim(id) {
  return http(`/listings/${id}/cancel`, { method: 'POST' }).then(normalizeListing)
}

export function submitPickupCode(id, code) {
  return http(`/listings/${id}/verify-code`, { method: 'POST', body: { pickup_code: code } }).then(normalizeListing)
}

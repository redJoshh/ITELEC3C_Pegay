import { http } from './http'

// Saved vendors: [{ follow_id, vendor, listings: [{ listing_id, food_name, pickup_end }] }]
export function getFollows() {
  return http('/follows')
}

// Saves or unsaves a vendor: { vendor_id, is_followed }
export function toggleFollow(vendorId) {
  return http(`/vendors/${vendorId}/follow`, { method: 'POST' })
}

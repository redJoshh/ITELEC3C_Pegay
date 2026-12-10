import { http } from './http'

// Charity Settings page: { organization, contact, links, notifications, stats }
export function getCharitySettings() {
  return http('/me/charity-settings')
}

export function saveOrganization(form) {
  return http('/me/charity/organization', { method: 'PUT', body: form })
}

// Returns the updated user.
export function saveContact(form) {
  return http('/me/charity/contact', { method: 'PUT', body: form })
}

// Standing or manual pickup per linked vendor (B8). Returns the approved links.
export function saveLinks(links) {
  return http('/partners/pickup-settings', {
    method: 'PUT',
    body: links.map((link) => ({
      vendor_id: link.vendor_id,
      pick_up_mode: link.pick_up_mode,
      days: link.pick_up_mode === 'standing' ? link.days : [],
      standing_pickup_start: link.pick_up_mode === 'standing' ? link.standing_pickup_start : null,
      standing_pickup_end: link.pick_up_mode === 'standing' ? link.standing_pickup_end : null,
    })),
  })
}

export function saveNotifications(notifications) {
  return http('/me/notifications', {
    method: 'PUT',
    body: notifications.map(({ notification_id, is_subscribed }) => ({ notification_id, is_subscribed })),
  })
}

// Partners page (B7): { charity_name, organization_type, service_area, is_verified, full_name, links, other_vendors }
export function getPartners() {
  return http('/partners')
}

export function linkVendor(vendorId) {
  return http(`/partners/${vendorId}`, { method: 'POST' })
}

export function unlinkVendor(vendorId) {
  return http(`/partners/${vendorId}`, { method: 'DELETE' })
}

import { charityOf, currentUser, db, fail, nextId, respond } from './fakeDb'
import { activeClaim, toUser } from './rules'

function myCharity() {
  const user = currentUser()
  return user && charityOf(user)
}

function linksOf(charity) {
  return db()
    .vendor_charity_links.filter((link) => link.charity_id === charity.charity_id)
    .map((link) => {
      const vendor = db().vendor_profiles.find((item) => item.vendor_id === link.vendor_id)
      const pickup = db().pick_ups.find((item) => item.pick_up_id === link.pick_up_id)
      return {
        vendor_id: link.vendor_id,
        vendor_name: vendor.vendor_name,
        address: vendor.address,
        priority_order: link.priority_order,
        pending: Boolean(link.pending),
        food_ready: db().listings.filter((item) => item.vendor_id === link.vendor_id && item.listing_status !== 'cancelled' && new Date(item.pickup_end) > Date.now() && !activeClaim(item)).length,
        pick_up_mode: pickup.pick_up_mode,
        days: pickup.days,
        standing_pickup_start: pickup.standing_pickup_start,
        standing_pickup_end: pickup.standing_pickup_end,
      }
    })
}

export function getCharitySettings() {
  const user = currentUser()
  const charity = myCharity()
  if (!charity) return fail('Only charity partners have these settings.', 403)

  const links = linksOf(charity).filter((link) => !link.pending)
  const startOfMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1)
  const mealsThisMonth = db()
    .claims.filter((claim) => claim.user_id === user.user_id && claim.picked_up_at && new Date(claim.picked_up_at) >= startOfMonth)
    .reduce((total, claim) => total + db().listings.find((item) => item.listing_id === claim.listing_id).quantity, 0)

  const preferences = db().notification_preferences.filter((pref) => pref.user_id === user.user_id)

  return respond({
    organization: {
      charity_name: charity.charity_name,
      registration_number: charity.registration_number,
      organization_type: charity.organization_type,
      service_area: charity.service_area,
    },
    contact: {
      full_name: user.full_name,
      contact_role: charity.contact_role,
      email: user.email,
      phone_number: user.phone_number,
    },
    links,
    notifications: db()
      .notifications.filter((notification) => !notification.role)
      .map((notification) => ({
      notification_id: notification.notification_id,
      notification_name: notification.notification_name,
      is_subscribed: preferences.some((pref) => pref.notification_id === notification.notification_id && pref.is_subscribed),
    })),
    stats: {
      linked_vendors: links.length,
      standing_pickups: links.filter((link) => link.pick_up_mode === 'standing').length,
      meals_this_month: mealsThisMonth,
    },
  })
}

export function saveOrganization(form) {
  const charity = myCharity()
  if (!charity) return fail('Only charity partners have these settings.', 403)

  charity.charity_name = form.charity_name.trim()
  charity.registration_number = form.registration_number.trim()
  charity.organization_type = form.organization_type
  charity.service_area = form.service_area.trim()
  return respond(form)
}

export function saveContact(form) {
  const user = currentUser()
  const charity = myCharity()
  if (!charity) return fail('Only charity partners have these settings.', 403)

  user.full_name = form.full_name.trim()
  user.email = form.email.trim()
  user.phone_number = form.phone_number.trim()
  charity.contact_role = form.contact_role.trim()
  return respond(toUser(user))
}

export function saveLinks(links) {
  const charity = myCharity()
  if (!charity) return fail('Only charity partners have these settings.', 403)

  links.forEach((item) => {
    const link = db().vendor_charity_links.find((row) => row.charity_id === charity.charity_id && row.vendor_id === item.vendor_id)
    const pickup = db().pick_ups.find((row) => row.pick_up_id === link.pick_up_id)
    pickup.pick_up_mode = item.pick_up_mode
    pickup.days = item.days
    pickup.standing_pickup_start = item.standing_pickup_start
    pickup.standing_pickup_end = item.standing_pickup_end
  })

  return respond(linksOf(charity))
}

export function saveNotifications(notifications) {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  notifications.forEach((item) => {
    let pref = db().notification_preferences.find((row) => row.user_id === user.user_id && row.notification_id === item.notification_id)
    if (!pref) {
      pref = { preference_id: nextId('notification_preferences', 'preference_id'), user_id: user.user_id, notification_id: item.notification_id }
      db().notification_preferences.push(pref)
    }
    pref.is_subscribed = item.is_subscribed
  })

  return respond(notifications)
}

export function getPartners() {
  const user = currentUser()
  const charity = myCharity()
  if (!charity) return fail('Only charity partners have partners.', 403)

  const links = linksOf(charity)
  const linkedIds = links.map((link) => link.vendor_id)

  return respond({
    charity_name: charity.charity_name,
    organization_type: charity.organization_type,
    service_area: charity.service_area,
    is_verified: charity.is_verified,
    full_name: user.full_name,
    links,
    other_vendors: db()
      .vendor_profiles.filter((vendor) => !linkedIds.includes(vendor.vendor_id))
      .map((vendor) => ({ vendor_id: vendor.vendor_id, vendor_name: vendor.vendor_name })),
  })
}

export function linkVendor(vendorId) {
  const charity = myCharity()
  if (!charity) return fail('Only charity partners can link vendors.', 403)
  if (!charity.is_verified) return fail('Your charity must be verified before you can ask a vendor to link.', 403)
  if (!db().vendor_profiles.some((vendor) => vendor.vendor_id === vendorId && vendor.is_active)) return fail('This vendor is not available.', 404)
  if (db().vendor_charity_links.some((link) => link.charity_id === charity.charity_id && link.vendor_id === vendorId)) return fail('You already asked or linked with this vendor.')

  const pickUpId = nextId('pick_ups', 'pick_up_id')
  db().pick_ups.push({ pick_up_id: pickUpId, pick_up_mode: 'manual', days: [], standing_pickup_start: null, standing_pickup_end: null })
  db().vendor_charity_links.push({
    id: nextId('vendor_charity_links', 'id'),
    vendor_id: vendorId,
    charity_id: charity.charity_id,
    pick_up_id: pickUpId,
    priority_order: null,
    pending: true,
  })
  return getPartners()
}

export function unlinkVendor(vendorId) {
  const charity = myCharity()
  if (!charity) return fail('Only charity partners can unlink vendors.', 403)

  const link = db().vendor_charity_links.find((row) => row.charity_id === charity.charity_id && row.vendor_id === vendorId)
  if (!link) return fail('You are not linked with this vendor.', 404)
  db().pick_ups = db().pick_ups.filter((row) => row.pick_up_id !== link.pick_up_id)
  db().vendor_charity_links = db().vendor_charity_links.filter((row) => row !== link)
  db()
    .vendor_charity_links.filter((row) => row.vendor_id === vendorId && !row.pending)
    .sort((a, b) => a.priority_order - b.priority_order)
    .forEach((row, i) => (row.priority_order = i + 1))
  return getPartners()
}

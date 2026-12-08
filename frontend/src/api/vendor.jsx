import { charityOf, currentUser, db, fail, nextId, respond, roleName } from './fakeDb'
import { activeClaim, isLinkedCharity, partnersOnlyUntil, toUser } from './rules'

function myVendor() {
  const user = currentUser()
  return user && db().vendor_profiles.find((vendor) => vendor.user_id === user.user_id)
}

function findListing(id) {
  return db().listings.find((listing) => listing.listing_id === id)
}

function statusOf(listing) {
  const claim = activeClaim(listing)
  if (listing.listing_status === 'cancelled') return 'cancelled'
  if (claim?.picked_up_at) return 'claimed'
  if (new Date(listing.pickup_end) < Date.now()) return 'expired'
  if (claim) return 'for_pickup'
  return 'active'
}

function toClaim(claim) {
  const listing = findListing(claim.listing_id)
  const user = db().users.find((item) => item.user_id === claim.user_id)
  const role = roleName(user)

  let priority = 'low'
  if (role === 'charity') priority = isLinkedCharity(user, listing.vendor_id) ? 'high' : 'med'

  let state = 'waiting'
  if (claim.rejected) state = 'cancelled'
  else if (claim.picked_up_at) state = 'picked_up'
  else if (new Date(listing.pickup_end) < Date.now()) state = 'no_show'

  return {
    claim_id: claim.claim_id,
    user_id: claim.user_id,
    listing_id: listing.listing_id,
    food_name: listing.food_name,
    quantity: listing.quantity,
    pickup_end: listing.pickup_end,
    claimer: charityOf(user)?.charity_name || user.full_name,
    full_name: charityOf(user)?.charity_name || user.full_name,
    area: charityOf(user)?.service_area || null,
    is_verified: user.is_verified,
    picked_up_at: claim.picked_up_at,
    phone_number: user.phone_number,
    role,
    priority,
    state,
    accepted: Boolean(claim.accepted),
    pickup_code: claim.pickup_code,
    claimed_at: claim.claimed_at,
  }
}

function myClaim(id) {
  const vendor = myVendor()
  const claim = db().claims.find((item) => item.claim_id === id)
  const listing = claim && findListing(claim.listing_id)
  const open = vendor && listing?.vendor_id === vendor.vendor_id && !claim.rejected && !claim.picked_up_at && new Date(listing.pickup_end) > Date.now()
  return open ? { claim, listing } : null
}

function build(vendor) {
  const listings = db()
    .listings.filter((listing) => listing.vendor_id === vendor.vendor_id)
    .map((listing) => {
      const claim = activeClaim(listing)
      return { ...listing, status: statusOf(listing), priority_ends_at: partnersOnlyUntil(listing), claim: claim ? toClaim(claim) : null }
    })
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))

  const claims = db()
    .claims.filter((claim) => findListing(claim.listing_id).vendor_id === vendor.vendor_id)
    .map(toClaim)
    .sort((a, b) => new Date(b.claimed_at) - new Date(a.claimed_at))

  const partners = db()
    .vendor_charity_links.filter((link) => link.vendor_id === vendor.vendor_id && !link.pending)
    .map((link) => {
      const charity = db().charity_profiles.find((item) => item.charity_id === link.charity_id)
      const pickup = db().pick_ups.find((item) => item.pick_up_id === link.pick_up_id)
      const contact = db().users.find((item) => item.user_id === charity.user_id)
      const given = claims.filter((claim) => claim.user_id === charity.user_id && claim.state === 'picked_up')
      return {
        ...pickup,
        registration_number: charity.registration_number,
        contact_name: contact.full_name,
        contact_role: charity.contact_role,
        phone_number: contact.phone_number,
        servings: given.reduce((total, claim) => total + claim.quantity, 0),
        last_pickup: given[0]?.picked_up_at || null,
        charity_id: charity.charity_id,
        charity_name: charity.charity_name,
        organization_type: charity.organization_type,
        service_area: charity.service_area,
        is_verified: charity.is_verified,
        priority_order: link.priority_order,
        donations: claims.filter((claim) => claim.user_id === charity.user_id && claim.state === 'picked_up').length,
      }
    })
    .sort((a, b) => a.priority_order - b.priority_order)

  const requests = db()
    .vendor_charity_links.filter((link) => link.vendor_id === vendor.vendor_id && link.pending)
    .map((link) => {
      const charity = db().charity_profiles.find((item) => item.charity_id === link.charity_id)
      return {
        charity_id: charity.charity_id,
        charity_name: charity.charity_name,
        organization_type: charity.organization_type,
        service_area: charity.service_area,
        registration_number: charity.registration_number,
      }
    })

  const pickedUp = claims.filter((claim) => claim.state === 'picked_up')
  const meals = (list) => list.reduce((total, claim) => total + claim.quantity, 0)

  return {
    vendor,
    listings,
    claims,
    partners,
    requests,
    other_charities: db()
      .charity_profiles.filter((charity) => charity.is_verified && charity.is_active && ![...partners, ...requests].some((item) => item.charity_id === charity.charity_id))
      .map((charity) => ({ charity_id: charity.charity_id, charity_name: charity.charity_name, service_area: charity.service_area })),
    followers: db().follows.filter((follow) => follow.vendor_id === vendor.vendor_id).length,
    meals: {
      charity: meals(pickedUp.filter((claim) => claim.role === 'charity')),
      others: meals(pickedUp.filter((claim) => claim.role !== 'charity')),
    },
    stats: {
      active: listings.filter((listing) => listing.status === 'active').length,
      redirected: listings.filter((listing) => listing.status === 'claimed').length,
      by_charity: claims.filter((claim) => claim.role === 'charity' && claim.state === 'picked_up').length,
      pending: listings.filter((listing) => listing.status === 'for_pickup').length,
    },
  }
}

export function getVendor() {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can open this page.', 403)
  return respond(build(vendor))
}

export function getVendorSettings() {
  const user = currentUser()
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors have these settings.', 403)

  const { partners, claims } = build(vendor)
  const startOfMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1)
  const preferences = db().notification_preferences.filter((pref) => pref.user_id === user.user_id)

  return respond({
    business: { vendor_name: vendor.vendor_name, phone: vendor.phone, address: vendor.address, description: vendor.description },
    contact: { full_name: user.full_name, email: user.email, phone_number: user.phone_number },
    is_verified: vendor.is_verified,
    partners,
    notifications: db()
      .notifications.filter((notification) => notification.role === 'vendor')
      .map((notification) => ({
        notification_id: notification.notification_id,
        notification_name: notification.notification_name,
        is_subscribed: preferences.some((pref) => pref.notification_id === notification.notification_id && pref.is_subscribed),
      })),
    stats: {
      linked_charities: partners.length,
      standing_pickups: partners.filter((partner) => partner.pick_up_mode === 'standing').length,
      meals_this_month: claims
        .filter((claim) => claim.state === 'picked_up' && new Date(claim.picked_up_at) >= startOfMonth)
        .reduce((total, claim) => total + claim.quantity, 0),
    },
  })
}

export function saveBusiness(form) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors have these settings.', 403)

  vendor.vendor_name = form.vendor_name.trim()
  vendor.phone = form.phone.trim()
  vendor.address = form.address.trim()
  vendor.description = form.description.trim()
  return respond(toUser(currentUser()))
}

export function saveVendorContact(form) {
  const user = currentUser()
  if (!myVendor()) return fail('Only vendors have these settings.', 403)
  if (db().users.some((item) => item.user_id !== user.user_id && item.email.toLowerCase() === form.email.trim().toLowerCase())) {
    return fail('That email is already used by another account.')
  }

  user.full_name = form.full_name.trim()
  user.email = form.email.trim()
  user.phone_number = form.phone_number.trim()
  return respond(toUser(user))
}

export function deactivateVendor() {
  const user = currentUser()
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors have these settings.', 403)

  user.is_active = false
  vendor.is_active = false
  db()
    .listings.filter((listing) => listing.vendor_id === vendor.vendor_id && ['active', 'for_pickup'].includes(statusOf(listing)))
    .forEach((listing) => {
      listing.listing_status = 'cancelled'
      db()
        .claims.filter((claim) => claim.listing_id === listing.listing_id && !claim.picked_up_at)
        .forEach((claim) => (claim.rejected = true))
    })
  db().vendor_charity_links = db().vendor_charity_links.filter((link) => link.vendor_id !== vendor.vendor_id)
  db().sessions = db().sessions.filter((session) => session.user_id !== user.user_id)
  localStorage.removeItem('pegay-token')
  return respond(null)
}

export function addListing(form) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can post listings.', 403)
  if (!vendor.is_verified) return fail('Your permit must be verified before you can post food.', 403)
  if (!form.food_name.trim()) return fail('Tell people what food it is.')
  if (Number(form.quantity) < 1) return fail('Quantity must be at least 1.')
  if (Number(form.charity_window) >= Number(form.closes_in)) return fail('The charity window must be shorter than the pickup time.')

  const now = Date.now()
  db().listings.push({
    listing_id: nextId('listings', 'listing_id'),
    vendor_id: vendor.vendor_id,
    food_name: form.food_name.trim(),
    food_description: form.food_description.trim() || form.food_name.trim(),
    notes: form.notes.trim(),
    quantity: Number(form.quantity),
    listing_photo_url: null,
    pickup_start: new Date(now).toISOString(),
    pickup_end: new Date(now + form.closes_in * 60000).toISOString(),
    charity_window: Number(form.charity_window),
    listing_status: 'active',
    created_at: new Date(now).toISOString(),
  })
  return getVendor()
}

export function cancelListings(ids) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can cancel listings.', 403)

  db()
    .listings.filter((listing) => listing.vendor_id === vendor.vendor_id && ids.includes(listing.listing_id))
    .filter((listing) => ['active', 'for_pickup'].includes(statusOf(listing)))
    .forEach((listing) => {
      listing.listing_status = 'cancelled'
      db()
        .claims.filter((claim) => claim.listing_id === listing.listing_id)
        .forEach((claim) => (claim.rejected = true))
    })
  return getVendor()
}

export function acceptClaim(id) {
  const found = myClaim(id)
  if (!found) return fail('This request is no longer waiting.', 404)

  found.claim.accepted = true
  return getVendor()
}

export function declineClaim(id) {
  const found = myClaim(id)
  if (!found) return fail('This request is no longer waiting.', 404)

  found.claim.rejected = true
  found.listing.listing_status = 'active'
  return getVendor()
}

export function confirmPickup(id) {
  const found = myClaim(id)
  if (!found) return fail('This request is no longer waiting.', 404)

  found.claim.picked_up_at = new Date().toISOString()
  found.listing.listing_status = 'picked_up'
  return getVendor()
}

export function excuseNoShow(id) {
  const vendor = myVendor()
  const claim = db().claims.find((item) => item.claim_id === id)
  const listing = claim && findListing(claim.listing_id)
  const missed = vendor && listing?.vendor_id === vendor.vendor_id && !claim.rejected && !claim.picked_up_at && new Date(listing.pickup_end) < Date.now()
  if (!missed) return fail('This is not a missed pickup.', 404)

  claim.rejected = true
  return getVendor()
}

function myLinks(vendor) {
  return db()
    .vendor_charity_links.filter((link) => link.vendor_id === vendor.vendor_id && !link.pending)
    .sort((a, b) => a.priority_order - b.priority_order)
}

export function linkCharity(charityId) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can link charities.', 403)
  if (!db().charity_profiles.some((charity) => charity.charity_id === charityId && charity.is_verified && charity.is_active)) return fail('Only verified charities can be linked.')
  if (db().vendor_charity_links.some((link) => link.vendor_id === vendor.vendor_id && link.charity_id === charityId)) return fail('This charity is already linked or waiting for your approval.')

  const pickUpId = nextId('pick_ups', 'pick_up_id')
  db().pick_ups.push({ pick_up_id: pickUpId, pick_up_mode: 'manual', days: [], standing_pickup_start: null, standing_pickup_end: null })
  db().vendor_charity_links.push({
    id: nextId('vendor_charity_links', 'id'),
    vendor_id: vendor.vendor_id,
    charity_id: charityId,
    pick_up_id: pickUpId,
    priority_order: myLinks(vendor).length + 1,
  })
  return getVendor()
}

export function unlinkCharity(charityId) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can unlink charities.', 403)

  const link = db().vendor_charity_links.find((row) => row.vendor_id === vendor.vendor_id && row.charity_id === charityId)
  if (!link) return fail('This charity is not linked with you.', 404)
  db().pick_ups = db().pick_ups.filter((row) => row.pick_up_id !== link.pick_up_id)
  db().vendor_charity_links = db().vendor_charity_links.filter((row) => row !== link)
  myLinks(vendor).forEach((row, i) => (row.priority_order = i + 1))
  return getVendor()
}

export function approveCharity(charityId) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can approve charities.', 403)

  const link = db().vendor_charity_links.find((row) => row.vendor_id === vendor.vendor_id && row.charity_id === charityId && row.pending)
  if (!link) return fail('This request is no longer waiting.', 404)

  link.priority_order = myLinks(vendor).length + 1
  link.pending = false
  return getVendor()
}

export function moveCharityUp(charityId) {
  const vendor = myVendor()
  if (!vendor) return fail('Only vendors can change priority.', 403)

  const links = myLinks(vendor)
  const index = links.findIndex((row) => row.charity_id === charityId)
  if (index > 0) [links[index - 1], links[index]] = [links[index], links[index - 1]]
  links.forEach((row, i) => (row.priority_order = i + 1))
  return getVendor()
}


import { charityOf, db, roleName } from './fakeDb'

const MAX_STRIKES = 3

export function activeClaim(listing) {
  return db().claims.find((claim) => claim.listing_id === listing.listing_id && !claim.rejected)
}

export function partnersOnlyUntil(listing) {
  return new Date(new Date(listing.created_at).getTime() + listing.charity_window * 60000).toISOString()
}

export function isLinkedCharity(user, vendorId) {
  const charity = charityOf(user)
  return Boolean(charity) && db().vendor_charity_links.some((link) => link.charity_id === charity.charity_id && link.vendor_id === vendorId && !link.pending)
}

export function canSee(user, listing) {
  if (listing.listing_status === 'cancelled') return false
  const claim = activeClaim(listing)
  if (claim) return claim.user_id === user.user_id || new Date(listing.pickup_end) > Date.now()
  return new Date(listing.pickup_end) > Date.now()
}

export function isLocked(user, listing) {
  return !activeClaim(listing) && new Date(partnersOnlyUntil(listing)) > Date.now() && !isLinkedCharity(user, listing.vendor_id)
}

export function toListing(listing, user) {
  if (isLocked(user, listing)) {
    return {
      listing_id: listing.listing_id,
      food_name: listing.food_name,
      quantity: listing.quantity,
      pickup_end: listing.pickup_end,
      created_at: listing.created_at,
      priority_ends_at: partnersOnlyUntil(listing),
      is_locked: true,
      is_partner: false,
      is_followed: false,
      vendor: null,
      claim: null,
    }
  }

  const vendor = db().vendor_profiles.find((item) => item.vendor_id === listing.vendor_id)
  const claim = activeClaim(listing)
  const claimer = claim && db().users.find((item) => item.user_id === claim.user_id)

  return {
    ...listing,
    priority_ends_at: partnersOnlyUntil(listing),
    is_locked: false,
    is_partner: isLinkedCharity(user, listing.vendor_id),
    is_followed: db().follows.some((follow) => follow.user_id === user.user_id && follow.vendor_id === listing.vendor_id),
    vendor,
    claim: claim
      ? {
          claim_id: claim.claim_id,
          user_id: claim.user_id,
          full_name: claimer.full_name,
          claimed_at: claim.claimed_at,
          picked_up_at: claim.picked_up_at,
          accepted: Boolean(claim.accepted),
          is_mine: claim.user_id === user.user_id,
        }
      : null,
  }
}

export function restrictionFor(user) {
  const noShows = db()
    .claims.filter((claim) => claim.user_id === user.user_id && !claim.rejected && !claim.picked_up_at)
    .map((claim) => ({ claim, listing: db().listings.find((item) => item.listing_id === claim.listing_id) }))
    .filter(({ listing }) => new Date(listing.pickup_end) < Date.now())
    .sort((a, b) => new Date(b.listing.pickup_end) - new Date(a.listing.pickup_end))

  if (noShows.length === 0) return null

  const latest = noShows[0]
  const vendor = db().vendor_profiles.find((item) => item.vendor_id === latest.listing.vendor_id)
  const strikes = noShows.length
  const until = strikes >= MAX_STRIKES ? null : new Date(new Date(latest.listing.pickup_end).getTime() + strikes * 24 * 3600000).toISOString()

  if (until && new Date(until) < Date.now()) return null

  return {
    reason: 'no_code',
    until,
    strikes,
    max_strikes: MAX_STRIKES,
    claim: {
      vendor_name: vendor.vendor_name,
      phone: vendor.phone,
      food_name: latest.listing.food_name,
      claimed_at: latest.claim.claimed_at,
    },
  }
}

export function toUser(user) {
  const charity = charityOf(user)
  const vendor = db().vendor_profiles.find((item) => item.user_id === user.user_id)

  return {
    user_id: user.user_id,
    role_id: user.role_id,
    role_name: roleName(user),
    full_name: user.full_name,
    email: user.email,
    phone_number: user.phone_number,
    avatar: user.avatar,
    is_verified: user.is_verified,
    is_active: user.is_active,
    created_at: user.created_at,
    restriction: restrictionFor(user),
    charity: charity
      ? { charity_id: charity.charity_id, charity_name: charity.charity_name, contact_role: charity.contact_role, is_verified: charity.is_verified }
      : null,
    vendor: vendor ? { vendor_id: vendor.vendor_id, vendor_name: vendor.vendor_name } : null,
  }
}

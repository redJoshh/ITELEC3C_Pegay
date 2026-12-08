import { currentUser, db, fail, nextId, respond } from './fakeDb'
import { activeClaim, canSee, isLinkedCharity, isLocked, partnersOnlyUntil, restrictionFor, toListing } from './rules'

function findListing(id) {
  return db().listings.find((listing) => listing.listing_id === Number(id))
}

export function getListings() {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  const visible = db().listings.filter((listing) => canSee(user, listing))
  return respond(visible.map((listing) => toListing(listing, user)))
}

export function getListing(id) {
  const user = currentUser()
  const listing = findListing(id)
  if (!user) return fail('Please log in.', 401)
  if (!listing || !canSee(user, listing)) return fail('This listing is no longer available.', 404)
  if (isLocked(user, listing)) return fail('This listing is for partner charities right now. Its details show when it opens to everyone.', 403)
  return respond(toListing(listing, user))
}

export function claimListing(id) {
  const user = currentUser()
  const listing = findListing(id)

  if (!user) return fail('Please log in.', 401)
  if (restrictionFor(user)) return fail('Your account is restricted, so you cannot claim right now.', 403)
  if (!listing) return fail('This listing is no longer available.', 404)
  if (activeClaim(listing)) return fail('Someone else claimed this listing first.', 409)
  if (new Date(listing.pickup_end) < Date.now()) return fail('This listing is already closed.')

  if (new Date(partnersOnlyUntil(listing)) > Date.now() && !isLinkedCharity(user, listing.vendor_id)) {
    return fail('This listing is for partner charities right now.', 403)
  }

  const claim = {
    claim_id: nextId('claims', 'claim_id'),
    user_id: user.user_id,
    listing_id: listing.listing_id,
    claimed_at: new Date().toISOString(),
    picked_up_at: null,
    rejected: false,
    pickup_code: String(Math.floor(1000 + Math.random() * 9000)),
    pickup_code_expiration: 0,
  }
  db().claims.push(claim)
  listing.listing_status = 'claimed'

  return respond({ ...toListing(listing, user), pickup_code: claim.pickup_code })
}

export function cancelClaim(id) {
  const user = currentUser()
  const listing = findListing(id)
  const claim = listing && activeClaim(listing)

  if (!claim || claim.user_id !== user?.user_id) return fail('You have no claim on this listing.', 404)
  if (claim.picked_up_at) return fail('This pickup is already done.')

  claim.rejected = true
  listing.listing_status = 'active'
  return respond(toListing(listing, user))
}

export function submitPickupCode(id, code) {
  const user = currentUser()
  const listing = findListing(id)
  const claim = listing && activeClaim(listing)

  if (!claim || claim.user_id !== user?.user_id) return fail('You have no claim on this listing.', 404)
  if (new Date(listing.pickup_end) < Date.now()) return fail('The pickup window has closed.')
  if (claim.pickup_code !== code) return fail('Wrong code. Ask the vendor for the 4-digit code again.')

  claim.picked_up_at = new Date().toISOString()
  listing.listing_status = 'picked_up'
  return respond(toListing(listing, user))
}

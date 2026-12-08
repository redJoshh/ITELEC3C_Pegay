import { charityOf, currentUser, db, fail, nextId, respond, roleName } from './fakeDb'
import { activeClaim, canSee, isLinkedCharity, isLocked, partnersOnlyUntil, restrictionFor, toListing } from './rules'

const MAX_HOLDING = { charity: 3, recipient: 1 }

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

  const limit = MAX_HOLDING[roleName(user)]
  const charity = charityOf(user)
  if (!limit) return fail('Only charities and individuals can claim food.', 403)
  if (!user.is_verified || (charity && !charity.is_verified)) return fail('Your account must be verified before you can claim food.', 403)
  if (restrictionFor(user)) return fail('Your account is restricted, so you cannot claim right now.', 403)
  if (!listing) return fail('This listing is no longer available.', 404)
  if (activeClaim(listing)) return fail('Someone else claimed this listing first.', 409)
  if (listing.listing_status === 'cancelled' || new Date(listing.pickup_end) < Date.now()) return fail('This listing is already closed.')
  if (db().claims.some((claim) => claim.listing_id === listing.listing_id && claim.user_id === user.user_id)) {
    return fail('You already had a claim on this listing, so you cannot claim it again.')
  }

  const holding = db().claims.filter((claim) => claim.user_id === user.user_id && !claim.rejected && !claim.picked_up_at && new Date(findListing(claim.listing_id).pickup_end) > Date.now())
  if (holding.length >= limit) return fail(limit === 1 ? 'Pick up or cancel the food you already claimed first.' : `You can hold ${limit} listings at a time. Pick one up or cancel it first.`)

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

  return respond(toListing(listing, user))
}

export function cancelClaim(id) {
  const user = currentUser()
  const listing = findListing(id)
  const claim = listing && activeClaim(listing)

  if (!claim || claim.user_id !== user?.user_id) return fail('You have no claim on this listing.', 404)
  if (claim.picked_up_at) return fail('This pickup is already done.')
  if (new Date(listing.pickup_end) < Date.now()) return fail('The pickup window has closed, so this claim can no longer be cancelled.')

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
  if (!claim.accepted) return fail('The vendor has not accepted your claim yet. Ask them at the counter.')
  if (claim.pickup_code !== code) return fail('Wrong code. Ask the vendor for the 4-digit code again.')

  claim.picked_up_at = new Date().toISOString()
  listing.listing_status = 'picked_up'
  return respond(toListing(listing, user))
}

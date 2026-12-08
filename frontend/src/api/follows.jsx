import { currentUser, db, fail, nextId, respond } from './fakeDb'
import { activeClaim, isLocked } from './rules'

export function getFollows() {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  const follows = db().follows.filter((follow) => follow.user_id === user.user_id)

  return respond(
    follows.map((follow) => {
      const vendor = db().vendor_profiles.find((item) => item.vendor_id === follow.vendor_id)
      const listings = db().listings.filter(
        (item) => item.vendor_id === follow.vendor_id && item.listing_status !== 'cancelled' && new Date(item.pickup_end) > Date.now() && !activeClaim(item) && !isLocked(user, item),
      )
      return {
        follow_id: follow.follow_id,
        vendor,
        listings: listings.map((item) => ({ listing_id: item.listing_id, food_name: item.food_name, pickup_end: item.pickup_end })),
      }
    }),
  )
}

export function toggleFollow(vendorId) {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  const existing = db().follows.find((follow) => follow.user_id === user.user_id && follow.vendor_id === vendorId)
  if (existing) db().follows = db().follows.filter((follow) => follow !== existing)
  else db().follows.push({ follow_id: nextId('follows', 'follow_id'), user_id: user.user_id, vendor_id: vendorId })

  return respond({ vendor_id: vendorId, is_followed: !existing })
}

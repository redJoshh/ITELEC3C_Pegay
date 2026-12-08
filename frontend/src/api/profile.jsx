import { charityOf, currentUser, db, fail, respond } from './fakeDb'
import { toUser } from './rules'

function myClaims(user) {
  return db()
    .claims.filter((claim) => claim.user_id === user.user_id && !claim.rejected)
    .map((claim) => ({ claim, listing: db().listings.find((item) => item.listing_id === claim.listing_id) }))
}

function timeAgo(date) {
  const hours = Math.floor((Date.now() - new Date(date)) / 3600000)
  if (hours < 1) return 'Just now'
  if (hours < 24) return `${hours}hrs ago`
  if (hours < 48) return 'Yesterday'
  return `${Math.floor(hours / 24)} days ago`
}

export function getProfileSummary() {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  const claims = myClaims(user)
  const pickedUp = claims.filter(({ claim }) => claim.picked_up_at)
  const noShows = claims.filter(({ claim, listing }) => !claim.picked_up_at && new Date(listing.pickup_end) < Date.now())
  const finished = pickedUp.length + noShows.length
  const meals = pickedUp.reduce((total, { listing }) => total + listing.quantity, 0)
  const months = Math.max(1, Math.round((Date.now() - new Date(user.created_at)) / (30 * 24 * 3600000)))
  const charity = charityOf(user)

  const activity = [...claims]
    .sort((a, b) => new Date(b.claim.claimed_at) - new Date(a.claim.claimed_at))
    .slice(0, 5)
    .map(({ claim, listing }) => {
      const vendor = db().vendor_profiles.find((item) => item.vendor_id === listing.vendor_id)
      let state = 'Awaiting pickup'
      if (claim.picked_up_at) state = 'Picked up on time'
      else if (new Date(listing.pickup_end) < Date.now()) state = 'Not picked up'

      return {
        claim_id: claim.claim_id,
        title: `Claimed surplus from ${vendor.vendor_name}`,
        detail: `${state} · ${listing.food_name}`,
        when: timeAgo(claim.claimed_at),
      }
    })

  return respond({
    stats: {
      claims_completed: pickedUp.length,
      on_time_rate: finished ? Math.round((pickedUp.length / finished) * 100) : 100,
      meals,
      no_shows: noShows.length,
      months_active: months,
    },
    organization: charity ? { charity_name: charity.charity_name, is_verified: charity.is_verified } : null,
    activity,
  })
}

export function updateProfile(form) {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)
  if (db().users.some((item) => item.user_id !== user.user_id && item.email.toLowerCase() === form.email.trim().toLowerCase())) {
    return fail('That email is already used by another account.')
  }

  user.full_name = form.full_name.trim()
  user.email = form.email.trim()
  user.phone_number = form.phone_number.trim()
  user.avatar = form.avatar
  return respond(toUser(user))
}

export function deactivateAccount() {
  const user = currentUser()
  if (!user) return fail('Please log in.', 401)

  user.is_active = false
  const charity = charityOf(user)
  if (charity) {
    charity.is_active = false
    db().vendor_charity_links = db().vendor_charity_links.filter((link) => link.charity_id !== charity.charity_id)
  }
  db().sessions = db().sessions.filter((session) => session.user_id !== user.user_id)
  localStorage.removeItem('pegay-token')
  return respond(null)
}

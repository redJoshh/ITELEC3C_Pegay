import { fmtCountdown, ms, phase, urgency } from './format'

export const listingStatus = {
  active: { label: 'Live', badge: 'pg-yellow', color: '#ece84f' },
  for_pickup: { label: 'Reserved', badge: 'pg-orange', color: '#ffbe45' },
  claimed: { label: 'Picked up', badge: 'pg-green', color: '#5fb336' },
  cancelled: { label: 'Cancelled', badge: 'pg-red', color: '#ff4444' },
  expired: { label: 'Expired', badge: 'text-bg-dark', color: '#111111' },
}

export const claimState = {
  waiting: { label: 'On the way', badge: 'pg-orange' },
  picked_up: { label: 'Picked up', badge: 'pg-green' },
  cancelled: { label: 'Cancelled', badge: 'pg-red' },
  no_show: { label: 'Did not come', badge: 'text-bg-dark' },
}

export const priorities = {
  high: { label: 'Partner', badge: 'pg-red', color: '#ff4444', hint: 'Your linked charity partner' },
  med: { label: 'Charity', badge: 'pg-orange', color: '#ffbe45', hint: 'A charity you have not linked yet' },
  low: { label: 'Individual', badge: 'pg-yellow', color: '#ece84f', hint: 'A student or individual' },
}

export const roleLabel = { charity: 'Charity', recipient: 'Individual' }

export function fmtDay(date) {
  const days = Math.round((new Date().setHours(0, 0, 0, 0) - new Date(date).setHours(0, 0, 0, 0)) / 86400000)
  if (days === 0) return 'Today'
  if (days === 1) return 'Yesterday'
  return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

export const leftTone = (time) => ({ green: 'green', yellow: 'orange', orange: 'orange', red: 'red' })[urgency(time)]

export const listingStats = (stats) => [
  { icon: 'broadcast', label: 'Live now', value: stats.active },
  { icon: 'bag-check-fill', label: 'Waiting for pickup', value: stats.pending },
  { icon: 'arrow-repeat', label: 'Listings given away', value: stats.redirected },
  { icon: 'heart-fill', label: 'Pickups by charities', value: stats.by_charity },
]

export function audience(l, now) {
  if (l.status === 'cancelled') return { icon: 'slash-circle', tone: 'red', text: 'Taken down' }

  const ph = phase(l, now)
  if (ph === 'picked_up') return { icon: 'check-lg', tone: 'green', text: `Picked up by ${l.claim.claimer}` }
  if (ph === 'expired') return { icon: 'x-lg', tone: 'red', text: l.claim ? `${l.claim.claimer} did not come` : 'Nobody claimed it' }
  if (ph === 'claimed') return { icon: 'person-walking', tone: 'orange', text: `Reserved by ${l.claim.claimer}` }
  if (ph === 'partners_only') return { icon: 'lock-fill', tone: 'orange', text: `Partners only for ${fmtCountdown(ms(l.priority_ends_at) - now)}` }
  return { icon: 'globe2', tone: 'green', text: 'Open to everyone' }
}

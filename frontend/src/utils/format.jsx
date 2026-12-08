export const ms = (date) => new Date(date).getTime()

export function fmtCountdown(time) {
  const s = Math.max(0, Math.floor(time / 1000))
  const h = Math.floor(s / 3600)
  const mm = String(Math.floor((s % 3600) / 60)).padStart(2, '0')
  const ss = String(s % 60).padStart(2, '0')
  return h > 0 ? `${h}:${mm}:${ss}` : `${mm}:${ss}`
}

export const fmtTime = (date) => new Date(date).toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' })

export const fmtDateTime = (date) => `${new Date(date).toLocaleDateString('en-US')} | ${fmtTime(date)}`

export function fmtAgo(date, now) {
  const m = Math.floor((now - ms(date)) / 60000)
  if (m < 1) return 'Just now'
  if (m < 60) return `${m}m ago`
  return `${Math.floor(m / 60)}hr ago`
}

export const fmtDistance = (m) => (m >= 1000 ? `${(m / 1000).toFixed(1)}km` : `${Math.round(m)}m`)

export const walkMinutes = (m) => Math.max(1, Math.round(m / 80))

export const initials = (name) => name.split(' ').slice(0, 2).map((word) => word[0]).join('').toUpperCase()

export function haversine(a, b) {
  const rad = (x) => (x * Math.PI) / 180
  const dLat = rad(b.lat - a.lat)
  const dLng = rad(b.lng - a.lng)
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2
  return 2 * 6371000 * Math.asin(Math.sqrt(h))
}

export function phase(l, now) {
  if (l.claim?.picked_up_at) return 'picked_up'
  if (now > ms(l.pickup_end)) return 'expired'
  if (l.claim) return 'claimed'
  if (now < ms(l.priority_ends_at)) return 'partners_only'
  return 'open'
}

export function urgency(time) {
  const minutes = time / 60000
  if (minutes > 60) return 'green'
  if (minutes > 30) return 'yellow'
  if (minutes > 10) return 'orange'
  return 'red'
}

export function formatClock(time) {
  const [hours, minutes] = time.split(':').map(Number)
  return `${hours % 12 || 12}:${String(minutes).padStart(2, '0')} ${hours < 12 ? 'AM' : 'PM'}`
}

export function pickupText(link) {
  if (link.pick_up_mode !== 'standing') return 'Not set'
  let days = link.days.join(', ')
  if (days === 'Mon, Tue, Wed, Thu, Fri') days = 'Weekdays'
  if (link.days.length === 7) days = 'Daily'
  return `${days} ${formatClock(link.standing_pickup_start)} to ${formatClock(link.standing_pickup_end)}`
}

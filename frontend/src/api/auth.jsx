import { commit, currentUser, db, fail, respond } from './fakeDb'
import { toUser } from './rules'

export function loginAs(email) {
  const user = db().users.find((item) => item.email === email)
  const token = crypto.randomUUID()
  db().sessions.push({ token, user_id: user.user_id })
  localStorage.setItem('pegay-token', token)
  return respond(toUser(user))
}

export function getMe() {
  const user = currentUser()
  if (!user || !user.is_active) return fail('Please log in.', 401)
  return respond(toUser(user))
}

export function logout() {
  const token = localStorage.getItem('pegay-token')
  db().sessions = db().sessions.filter((session) => session.token !== token)
  commit()
  localStorage.removeItem('pegay-token')
  return respond(null)
}

export function liftRestriction() {
  const user = currentUser()
  db()
    .claims.filter((claim) => claim.user_id === user.user_id && !claim.picked_up_at)
    .forEach((claim) => (claim.rejected = true))
  commit()
  return respond(toUser(user))
}

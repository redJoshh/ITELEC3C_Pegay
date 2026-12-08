import { commit, currentUser, db, fail, respond } from './fakeDb'
import { toUser } from './rules'

export function loginAs(email) {
  const user = db().users.find((item) => item.email === email)
  if (!user.is_active) return fail('This account was deactivated.', 403)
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

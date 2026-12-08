import { createSeed } from './seed'

const KEY = 'pegay-fake-db-v5'

let data = JSON.parse(localStorage.getItem(KEY)) || createSeed()
data.follows ??= []

export function db() {
  return data
}

export function commit() {
  localStorage.setItem(KEY, JSON.stringify(data))
}

export function resetDb() {
  data = createSeed()
  data.sessions = JSON.parse(localStorage.getItem(KEY))?.sessions || []
  commit()
}

export function nextId(table, key) {
  return Math.max(0, ...data[table].map((row) => row[key])) + 1
}

export function respond(value) {
  commit()
  return new Promise((resolve) => setTimeout(() => resolve(structuredClone(value)), 250))
}

export function fail(message, status = 422) {
  return new Promise((resolve, reject) =>
    setTimeout(() => reject(Object.assign(new Error(message), { status })), 250),
  )
}

export function currentUser() {
  const token = localStorage.getItem('pegay-token')
  const session = data.sessions.find((item) => item.token === token)
  return session ? data.users.find((user) => user.user_id === session.user_id) : null
}

export function roleName(user) {
  return data.roles.find((role) => role.role_id === user.role_id).role_name
}

export function charityOf(user) {
  return data.charity_profiles.find((charity) => charity.user_id === user.user_id)
}

import { clearToken, http } from './http'

// A10: { stats, organization, activity }
export function getProfileSummary() {
  return http('/me/profile-summary')
}

// A11: returns the updated user. `avatar` is a data URL from the file picker (or null to remove it).
export function updateProfile(form) {
  return http('/me', {
    method: 'PATCH',
    body: { full_name: form.full_name?.trim(), email: form.email?.trim(), phone_number: form.phone_number?.trim(), avatar: form.avatar },
  })
}

// A12: turns the account off and signs out everywhere.
export async function deactivateAccount() {
  await http('/me/deactivate', { method: 'POST' })
  clearToken()
  return null
}

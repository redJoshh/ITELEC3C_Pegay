import { clearToken, getToken, http, setToken } from './http'

// Step 1 of login: the backend emails a 6-digit code. Resolves to { message, otp_required, email, resend_in }.
export function login(email, password) {
  return http('/auth/login', { method: 'POST', body: { email, password } })
}

// Step 2: a valid code returns a Sanctum token, kept in localStorage, and the user.
export async function verifyOtp(email, code) {
  const { token, user } = await http('/auth/otp/verify', { method: 'POST', body: { email, code } })
  setToken(token)
  return user
}

export function resendOtp(email) {
  return http('/auth/otp/resend', { method: 'POST', body: { email } })
}

// Multipart sign-up (ID picture, and a permit for vendors and charities). The account starts pending.
export function register(form) {
  return http('/auth/register', { method: 'POST', form })
}

export function getMe() {
  if (!getToken()) return Promise.reject(Object.assign(new Error('Please log in.'), { status: 401 }))
  return http('/me')
}

export async function logout() {
  try {
    await http('/auth/logout', { method: 'POST' })
  } finally {
    clearToken()
  }
  return null
}

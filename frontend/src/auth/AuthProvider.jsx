import { useEffect, useState } from 'react'
import { getMe, logout as apiLogout } from '../api/auth'
import { APP_TOKEN, getToken } from '../api/http'
import { AuthContext } from './auth-context'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(Boolean(getToken()))

  useEffect(() => {
    if (getToken()) {
      getMe()
        .then(setUser)
        .catch(() => setUser(null))
        .finally(() => setLoading(false))
    }

    // Any request answered 401 (token revoked, account deactivated) signs the app out.
    const onLogout = (event) => {
      if (event.detail?.tokenKey === APP_TOKEN) setUser(null)
    }
    window.addEventListener('pegay:logout', onLogout)

    // Picks up changes made elsewhere, like a no-show restriction or a verification.
    const timer = setInterval(() => {
      if (getToken()) getMe().then(setUser).catch(() => {})
    }, 30000)

    return () => {
      clearInterval(timer)
      window.removeEventListener('pegay:logout', onLogout)
    }
  }, [])

  function refresh() {
    return getMe().then(setUser)
  }

  function logout() {
    return apiLogout().finally(() => setUser(null))
  }

  return <AuthContext.Provider value={{ user, setUser, loading, refresh, logout }}>{children}</AuthContext.Provider>
}

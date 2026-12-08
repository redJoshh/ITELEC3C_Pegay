import { useEffect, useState } from 'react'
import { getMe, logout as apiLogout } from '../api/auth'
import { AuthContext } from './auth-context'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    getMe()
      .then(setUser)
      .catch(() => setUser(null))
      .finally(() => setLoading(false))

    const timer = setInterval(() => {
      if (localStorage.getItem('pegay-token')) getMe().then(setUser).catch(() => setUser(null))
    }, 30000)
    return () => clearInterval(timer)
  }, [])

  function refresh() {
    return getMe().then(setUser)
  }

  function logout() {
    return apiLogout().then(() => setUser(null))
  }

  return <AuthContext.Provider value={{ user, setUser, loading, refresh, logout }}>{children}</AuthContext.Provider>
}

import { useEffect, useState } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { hasToken, me } from './api'
import { AdminContext } from './admin-context'

// Admin pages need a signed-in admin; anything else goes back to the login page.
export default function AdminGuard({ children }) {
  const location = useLocation()
  const [state, setState] = useState(hasToken() ? 'checking' : 'out')
  const [admin, setAdmin] = useState(null)

  useEffect(() => {
    if (!hasToken()) return
    me()
      .then((user) => {
        if (user.role_name !== 'admin') throw new Error('not admin')
        setAdmin(user)
        setState('in')
      })
      .catch(() => setState('out'))

    const onLogout = () => setState('out')
    window.addEventListener('pegay:logout', onLogout)
    return () => window.removeEventListener('pegay:logout', onLogout)
  }, [])

  if (state === 'out') return <Navigate to="/admin/login" replace state={{ from: location.pathname }} />
  if (state === 'checking') return <div className="p-5 text-center text-secondary">Loading...</div>

  return <AdminContext.Provider value={admin}>{children}</AdminContext.Provider>
}

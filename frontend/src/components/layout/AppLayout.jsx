import { useState } from 'react'
import { Outlet, useLocation, useNavigate } from 'react-router-dom'
import { resetDb } from '../../api/fakeDb'
import { getListings } from '../../api/listings'
import { useAuth } from '../../auth/auth-context'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtCountdown, ms, phase } from '../../utils/format'
import ConfirmModal from '../ui/ConfirmModal'
import { useToast } from '../ui/toast-context'
import AppNavbar from './AppNavbar'

export default function AppLayout() {
  const { user, logout } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const now = useNow()
  const listings = useLive(getListings, 15).data || []
  const [confirmLogout, setConfirmLogout] = useState(false)

  const alerts = []
  for (const l of listings) {
    const status = phase(l, now)
    const name = l.vendor?.vendor_name
    const closesIn = fmtCountdown(ms(l.pickup_end) - now)

    if (status === 'claimed' && l.claim.is_mine) alerts.push({ id: l.listing_id, icon: 'bag-check-fill', color: 'success', title: `Pick up your food at ${name}`, detail: `${closesIn} left` })
    if (status === 'open' && ms(l.pickup_end) - now < 20 * 60 * 1000) alerts.push({ id: l.listing_id, icon: 'alarm-fill', color: 'danger', title: `${name} closes soon`, detail: `${closesIn} left to claim` })
    if (status === 'open' && l.is_followed) alerts.push({ id: l.listing_id, icon: 'bookmark-heart-fill', color: 'success', title: `${name} has food now`, detail: l.food_name })
    if (status === 'partners_only' && l.is_partner) alerts.push({ id: l.listing_id, icon: 'lock-fill', color: 'warning', title: `${name} posted for partners`, detail: l.food_name })
  }

  function handleLogout() {
    setConfirmLogout(false)
    logout().then(() => {
      navigate('/')
      toast.success('Logged out', 'See you next time!')
    })
  }

  function resetDemo() {
    resetDb()
    window.location.href = '/available'
  }

  return (
    <div className="min-vh-100 d-flex flex-column">
      <AppNavbar
        user={user}
        count={listings.filter((l) => phase(l, now) === 'open').length}
        alerts={alerts}
        onLogout={() => setConfirmLogout(true)}
      />

      <main key={location.pathname} className="page container-fluid py-4 flex-grow-1 pg-enter">
        <Outlet />
      </main>

      <footer className="text-center small text-secondary py-3">
        Pegay is running on a fake database in your browser.{' '}
        <button className="btn btn-link btn-sm p-0 align-baseline" onClick={resetDemo}>
          Reset demo data
        </button>
      </footer>

      <ConfirmModal
        open={confirmLogout}
        title="Log out of Pegay?"
        message="You'll need your email, password and an OTP code to sign back in."
        confirmText="Log out"
        onConfirm={handleLogout}
        onCancel={() => setConfirmLogout(false)}
      />
    </div>
  )
}

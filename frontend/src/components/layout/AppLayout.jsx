import { useState } from 'react'
import { Outlet, useLocation, useNavigate } from 'react-router-dom'
import { getListings, getMyClaims } from '../../api/listings'
import { useAuth } from '../../auth/auth-context'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtCountdown, ms, phase } from '../../utils/format'
import ConfirmModal from '../ui/ConfirmModal'
import { useToast } from '../ui/toast-context'
import AppNavbar from './AppNavbar'

// Available Now leaves out food the user already claimed, so their own pickups are added back
// for the "Pick up your food" alert.
function loadAlertListings() {
  return Promise.all([getListings(), getMyClaims().catch(() => [])]).then(([open, mine]) => {
    const ids = new Set(open.map((l) => l.listing_id))
    return [...open, ...mine.filter((l) => !ids.has(l.listing_id))]
  })
}

export default function AppLayout() {
  const { user, logout } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const now = useNow()
  const listings = useLive(loadAlertListings, 15).data || []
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
        Pegay · Surplus food, shared before it goes to waste.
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

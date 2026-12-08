import { useState } from 'react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { resetDb } from '../../api/fakeDb'
import { getVendor } from '../../api/vendor'
import logo from '../../assets/pegay-logo.png'
import { useAuth } from '../../auth/auth-context'
import useLive from '../../hooks/useLive'
import Avatar from '../ui/Avatar'
import ConfirmModal from '../ui/ConfirmModal'
import { useToast } from '../ui/toast-context'

const links = [
  { to: '/vendor', icon: 'house-door-fill', label: 'Home', end: true },
  { to: '/vendor/listings', icon: 'basket2-fill', label: 'My Food' },
  { to: '/vendor/requests', icon: 'bag-check-fill', label: 'Pickups' },
  { to: '/vendor/partners', icon: 'patch-check-fill', label: 'Partners' },
  { to: '/vendor/history', icon: 'clock-history', label: 'History' },
]

const menu = [
  { to: '/vendor/settings', icon: 'gear-fill', label: 'Account Settings' },
  { to: '/vendor/profile', icon: 'person-fill', label: 'Profile' },
  { to: '/vendor/help', icon: 'life-preserver', label: 'Help & Policies' },
]

export default function VendorLayout() {
  const { user, logout } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const [confirmLogout, setConfirmLogout] = useState(false)
  const data = useLive(getVendor, 15).data
  const counts = { Pickups: data?.claims.filter((claim) => claim.state === 'waiting').length, Partners: data?.requests.length }

  function handleLogout() {
    setConfirmLogout(false)
    logout().then(() => {
      navigate('/')
      toast.success('Logged out', 'See you next time!')
    })
  }

  function resetDemo() {
    resetDb()
    window.location.href = '/vendor'
  }

  return (
    <div className="d-lg-flex min-vh-100">
      <aside className="pg-side bg-white border-end d-flex flex-lg-column align-items-center align-items-lg-stretch gap-2 p-2 p-lg-3">
        <div className="d-flex align-items-center gap-2 p-lg-2 mb-lg-3">
          <img src={logo} alt="Pegay" height="44" />
          <span className="d-none d-lg-block lh-1">
            <span className="d-block fs-5 pg-brand">PEGAY</span>
            <span className="d-block pg-tiny mt-1">Vendor</span>
          </span>
        </div>

        <nav className="nav nav-pills flex-lg-column flex-nowrap gap-1 flex-grow-1">
          {links.map((link) => (
            <NavLink key={link.to} to={link.to} end={link.end} title={link.label} className={({ isActive }) => `nav-link rounded-pill d-flex align-items-center text-nowrap px-3 ${isActive ? 'active' : ''}`}>
              <i className={`bi bi-${link.icon}`}></i>
              <span className="d-none d-md-inline ms-3 flex-grow-1">{link.label}</span>
              {counts[link.label] > 0 && <span className="pg-count position-static badge rounded-pill bg-danger ms-2">{counts[link.label]}</span>}
            </NavLink>
          ))}
        </nav>

        <div className="dropup">
          <button className="btn pg-profile rounded-pill w-100 d-flex align-items-center gap-2 text-start" data-bs-toggle="dropdown">
            <Avatar name={user.full_name} src={user.avatar} size={40} />
            <span className="d-none d-lg-block lh-sm flex-grow-1" style={{ minWidth: 0 }}>
              <span className="d-block small fw-bold text-truncate">{user.full_name}</span>
              <span className="d-block pg-tiny">Vendor</span>
            </span>
            <i className="bi bi-chevron-up small text-secondary d-none d-lg-inline"></i>
          </button>
          <ul className="dropdown-menu shadow">
            {menu.map((item) => (
              <li key={item.to}>
                <button className={`dropdown-item fw-bold small d-flex align-items-center gap-2 ${location.pathname === item.to ? 'active' : ''}`} onClick={() => navigate(item.to)}>
                  <span className="pg-icon-circle"><i className={`bi bi-${item.icon}`}></i></span>
                  {item.label}
                </button>
              </li>
            ))}
            <li>
              <button className="dropdown-item fw-bold small d-flex align-items-center gap-2" onClick={() => setConfirmLogout(true)}>
                <span className="pg-icon-circle"><i className="bi bi-box-arrow-left"></i></span>
                Logout
              </button>
            </li>
          </ul>
        </div>
      </aside>

      <div className="flex-grow-1" style={{ minWidth: 0 }}>
        <div className="pg-accent"></div>
        <main key={location.pathname} className="p-3 p-lg-5 pg-enter">
          <Outlet />
        </main>
        <footer className="text-center small text-secondary pb-3">
          Pegay is running on a fake database in your browser.{' '}
          <button className="btn btn-link btn-sm p-0 align-baseline" onClick={resetDemo}>
            Reset demo data
          </button>
        </footer>
      </div>

      <ConfirmModal
        open={confirmLogout}
        title="Log out of Pegay?"
        message="You will go back to the account chooser."
        confirmText="Log out"
        onConfirm={handleLogout}
        onCancel={() => setConfirmLogout(false)}
      />
    </div>
  )
}

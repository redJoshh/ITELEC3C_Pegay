import { useLocation, useNavigate } from 'react-router-dom'
import logo from '../../assets/pegay-logo.png'
import ProfileDropdown from './ProfileDropdown'

const tabs = [
  { page: 'available', icon: 'geo-alt-fill', label: 'Available Now' },
  { page: 'claims', icon: 'check2', label: 'My Claims' },
  { page: 'saved', icon: 'bookmark-heart', label: 'Saved', role: 'recipient' },
  { page: 'partners', icon: 'arrow-left-right', label: 'Partners', role: 'charity' },
]

export default function AppNavbar({ user, count, alerts, onLogout }) {
  const navigate = useNavigate()
  let active = useLocation().pathname.split('/')[1]
  if (active === 'listings') active = 'available'

  return (
    <header className="sticky-top bg-white shadow-sm">
      <nav className="page container-fluid navbar py-2 gap-2 gap-lg-3 flex-nowrap">
        <a
          href="#"
          className="navbar-brand d-flex align-items-center gap-2 m-0 p-0"
          onClick={(e) => {
            e.preventDefault()
            navigate('/available')
          }}
        >
          <img src={logo} alt="Pegay" height="44" />
          <span className="d-none d-lg-block lh-1">
            <span className="d-block fs-5 pg-brand">PEGAY</span>
            <span className="d-block pg-tiny mt-1">Sampaloc • Manila</span>
          </span>
        </a>

        <span className="pg-divider d-none d-lg-block"></span>

        <div className="nav nav-pills gap-1 flex-nowrap">
          {tabs
            .filter((tab) => !tab.role || tab.role === user.role_name)
            .map((tab) => (
              <button key={tab.page} className={`nav-link rounded-pill text-nowrap ${active === tab.page ? 'active' : ''}`} onClick={() => navigate(`/${tab.page}`)}>
                <i className={`bi bi-${tab.icon}`}></i>
                <span className="d-none d-lg-inline ms-2">{tab.label}</span>
                {tab.page === 'available' && <span className="badge rounded-pill ms-2">{count}</span>}
              </button>
            ))}
        </div>

        <div className="ms-auto d-flex align-items-center gap-2 gap-lg-3">
          <div className="d-flex align-items-center gap-2">
            <div className="dropdown">
              <button className="btn pg-round position-relative" data-bs-toggle="dropdown" title="Alerts">
                <i className="bi bi-bell-fill"></i>
                {alerts.length > 0 && <span className="pg-count badge rounded-pill bg-danger">{alerts.length}</span>}
              </button>
              <ul className="dropdown-menu dropdown-menu-end shadow mt-2" style={{ width: 300 }}>
                <li className="pg-tiny px-3 py-2">Alerts</li>
                {alerts.length === 0 && <li className="small text-secondary px-3 pb-2">Nothing needs your attention right now.</li>}
                {alerts.map((alert) => (
                  <li key={`${alert.icon}-${alert.id}`}>
                    <button className="dropdown-item d-flex align-items-start gap-2 py-2" onClick={() => navigate(`/listings/${alert.id}`)}>
                      <i className={`bi bi-${alert.icon} text-${alert.color} mt-1`}></i>
                      <span className="text-wrap">
                        <span className="d-block small fw-bold">{alert.title}</span>
                        <span className="d-block small text-secondary">{alert.detail}</span>
                      </span>
                    </button>
                  </li>
                ))}
              </ul>
            </div>
            <button className="btn btn-outline-danger rounded-pill text-nowrap px-lg-3" onClick={onLogout}>
              <i className="bi bi-box-arrow-right"></i>
              <span className="d-none d-lg-inline ms-2">Log Out</span>
            </button>
          </div>

          <span className="vr d-none d-lg-block"></span>

          <ProfileDropdown user={user} active={active} onLogout={onLogout} />
        </div>
      </nav>
      <div className="pg-accent"></div>
    </header>
  )
}

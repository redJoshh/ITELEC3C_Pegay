import { useNavigate } from 'react-router-dom'
import Avatar from '../ui/Avatar'

const roleLabels = { recipient: 'Recipient', charity: 'Charity Partner' }

export default function ProfileDropdown({ user, active, onLogout }) {
  const navigate = useNavigate()

  const charity = user.role_name === 'charity'

  const items = charity
    ? [
        { page: 'settings', icon: 'gear-fill', label: 'Account Settings', onClick: () => navigate('/settings') },
        { page: 'profile', icon: 'person-fill', label: 'Profile', onClick: () => navigate('/profile') },
        { page: 'help', icon: 'life-preserver', label: 'Help & Policies', onClick: () => navigate('/help') },
        { page: 'logout', icon: 'box-arrow-left', label: 'Logout', onClick: onLogout },
      ]
    : [
        { page: 'profile', icon: 'gear-fill', label: 'Account Settings', onClick: () => navigate('/profile') },
        { page: 'help', icon: 'life-preserver', label: 'Help & Policies', onClick: () => navigate('/help') },
        { page: 'logout', icon: 'box-arrow-left', label: 'Logout', onClick: onLogout },
      ]

  return (
    <div className="dropdown">
      <button className="btn pg-profile rounded-pill d-flex align-items-center gap-2 text-start" data-bs-toggle="dropdown">
        <Avatar name={user.full_name} src={user.avatar} size={40} />
        <span className="d-none d-lg-block lh-sm">
          <span className="d-block small fw-bold">{user.full_name}</span>
          <span className="d-block pg-tiny">{roleLabels[user.role_name]}</span>
        </span>
        <i className="bi bi-chevron-down small text-secondary"></i>
      </button>

      <ul className="dropdown-menu dropdown-menu-end shadow mt-2">
        {items.map((item) => (
          <li key={item.page}>
            <button className={`dropdown-item fw-bold small d-flex align-items-center gap-2 ${active === item.page ? 'active' : ''}`} onClick={item.onClick}>
              <span className="pg-icon-circle"><i className={`bi bi-${item.icon}`}></i></span>
              {item.label}
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}

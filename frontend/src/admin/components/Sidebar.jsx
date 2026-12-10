import { Link, useLocation, useNavigate } from 'react-router-dom'
import './Sidebar.css'
import logo from '../../assets/pegay_logo.png'
import { logout } from '../api'
import { useAdmin } from '../admin-context'

const Sidebar = () => {
  const location = useLocation()
  const navigate = useNavigate()
  const admin = useAdmin()

  const handleLogout = async () => {
    await logout()
    navigate('/admin/login', { replace: true })
  }
  
  const isActive = (path) => location.pathname === path

  return (
    <div className="sidebar">
      <div className="sidebar-logo">
        <img src={logo} alt="Pegay Logo" />
      </div>
      
      <nav className="sidebar-nav">
        <Link 
          to="/admin/dashboard" 
          className={`sidebar-link ${isActive('/admin/dashboard') ? 'active' : ''}`}
        >
          Dashboard
        </Link>
        <Link 
          to="/admin/charity" 
          className={`sidebar-link ${isActive('/admin/charity') ? 'active' : ''}`}
        >
          Charity Mgmt
        </Link>
        <Link 
          to="/admin/vendor" 
          className={`sidebar-link ${isActive('/admin/vendor') ? 'active' : ''}`}
        >
          Vendor Mgmt
        </Link>
        <Link 
          to="/admin/user" 
          className={`sidebar-link ${isActive('/admin/user') ? 'active' : ''}`}
        >
          User Mgmt
        </Link>
      </nav>
      
      <div className="sidebar-footer">
        <div className="admin-profile">
          <div className="admin-avatar"></div>
          <div className="admin-info">
            <div className="admin-name">{admin?.full_name || 'Admin'}</div>
            <div className="admin-role">Administrator</div>
          </div>
        </div>
        <button type="button" className="sidebar-link btn btn-link text-start w-100 mt-2" onClick={handleLogout}>
          Log out
        </button>
      </div>
    </div>
  )
}

export default Sidebar

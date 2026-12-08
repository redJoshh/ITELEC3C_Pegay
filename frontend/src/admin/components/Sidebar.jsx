import React from 'react'
import { Link, useLocation } from 'react-router-dom'
import './Sidebar.css'
import logo from '../../assets/pegay_logo.png'

const Sidebar = () => {
  const location = useLocation()
  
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
            <div className="admin-name">Admin Name</div>
            <div className="admin-role">Role</div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default Sidebar

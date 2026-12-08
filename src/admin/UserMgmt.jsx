import React, { useState, useMemo } from 'react'
import Sidebar from './components/Sidebar'
import StatsCard from './components/StatsCard'
import SearchBar from './components/SearchBar'
import TableFilters from './components/TableFilters'
import SidebarPanel from './components/SidebarPanel'
import ConfirmationModal from './components/ConfirmationModal'
import './ManagementPage.css'

const UserMgmt = () => {
  const [keyword, setKeyword] = useState('')
  const [filterValue, setFilterValue] = useState('')
  const [sortOrder, setSortOrder] = useState('asc')
  const [isPanelOpen, setIsPanelOpen] = useState(false)
  const [selectedUser, setSelectedUser] = useState(null)
  const [viewMode, setViewMode] = useState('active') // 'active' or 'archive'
  const [appliedFilters, setAppliedFilters] = useState({})
  const [modalConfig, setModalConfig] = useState({
    isOpen: false,
    type: 'default',
    title: '',
    message: '',
    onConfirm: null
  })

  const userFilterConfig = [
    {
      name: 'active',
      label: 'Status',
      options: [
        { value: 'Active', label: 'Active' },
        { value: 'Deactivated', label: 'Deactivated' }
      ]
    },
    {
      name: 'verified',
      label: 'Verification',
      options: [
        { value: 'verified', label: 'Verified' },
        { value: 'unverified', label: 'Unverified' }
      ]
    },
    {
      name: 'dateFrom',
      label: 'Date from',
      options: [
        { value: '2026-08-01', label: 'Aug 2026' },
        { value: '2026-07-01', label: 'Jul 2026' },
        { value: '2026-06-01', label: 'Jun 2026' }
      ]
    }
  ]

  const userCheckboxFilters = [
    { name: 'hasPhone', label: 'Has Phone' },
    { name: 'recentlyUpdated', label: 'Recently Updated' }
  ]

  const handleApplyFilters = (filterData) => {
    setAppliedFilters(filterData)
    setKeyword(filterData.keyword || '')
    // Apply filters logic here
    console.log('Applied filters:', filterData)
  }

  const handleEdit = (user) => {
    setSelectedUser(user)
    setIsPanelOpen(true)
  }

  const handleSave = () => {
    setModalConfig({
      isOpen: true,
      type: 'success',
      title: 'Save Changes?',
      message: 'Are you sure you want to save these changes?',
      onConfirm: () => {
        console.log('Saving user:', selectedUser)
        // Add save logic here
        closeModal()
        setIsPanelOpen(false)
      }
    })
  }

  const handleDelete = (user) => {
    setModalConfig({
      isOpen: true,
      type: 'danger',
      title: 'Delete User',
      message: `Are you sure you want to delete "${user.firstName} ${user.lastName}"? This action cannot be undone.`,
      onConfirm: () => {
        console.log('Delete user with ID:', user.id)
        // Add delete logic here
        closeModal()
      }
    })
  }

  const handlePermanentDelete = (user) => {
    setModalConfig({
      isOpen: true,
      type: 'danger',
      title: 'Permanently Delete User',
      message: `Are you sure you want to permanently delete "${user.firstName} ${user.lastName}"? This action cannot be undone and will delete all associated data.`,
      onConfirm: () => {
        console.log('Permanently delete user with ID:', user.id)
        // Add permanent delete logic here
        closeModal()
      }
    })
  }

  const handleRestore = (user) => {
    setModalConfig({
      isOpen: true,
      type: 'success',
      title: 'Restore User',
      message: `Are you sure you want to restore "${user.firstName} ${user.lastName}"?`,
      onConfirm: () => {
        console.log('Restore user with ID:', user.id)
        // Add restore logic here
        closeModal()
      }
    })
  }

  const closeModal = () => {
    setModalConfig({
      ...modalConfig,
      isOpen: false
    })
  }

  const handleInputChange = (field, value) => {
    setSelectedUser({
      ...selectedUser,
      [field]: value
    })
  }
  const users = [
    {
      id: 1,
      firstName: "Maria",
      lastName: "Santos",
      email: "maria.santos@example.com",
      phone: "+63 917 482 1356",
      active: "Active",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 5:00 PM",
      deletedAt: null
    },
    {
      id: 2,
      firstName: "Juan",
      lastName: "Dela Cruz",
      email: "juan.delacruz@example.com",
      phone: "+63 905 731 2849",
      active: "Deactivated",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 6:00 PM",
      deletedAt: null
    },
    {
      id: 3,
      firstName: "Sofia",
      lastName: "Reyes",
      email: "sofia.reyes@example.com",
      phone: "+63 918 654 7291",
      active: "Deactivated",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 7:00 PM",
      deletedAt: null
    },
    {
      id: 4,
      firstName: "Miguel",
      lastName: "Santos",
      email: "miguel.santos@example.com",
      phone: "+63 920 123 4567",
      active: "Active",
      createdAt: "08-15-2026 10:00 AM",
      updatedAt: "08-16-2026 2:00 PM",
      deletedAt: "08-18-2026 11:30 AM"
    },
    {
      id: 5,
      firstName: "Rosa",
      lastName: "Garcia",
      email: "rosa.garcia@example.com",
      phone: "+63 921 234 5678",
      active: "Active",
      createdAt: "08-10-2026 9:00 AM",
      updatedAt: "08-15-2026 3:00 PM",
      deletedAt: "08-19-2026 4:45 PM"
    }
  ]

  // Filter and sort data
  const filteredData = useMemo(() => {
    let result = [...users]

    // Filter by view mode (active or archive)
    if (viewMode === 'active') {
      result = result.filter(user => !user.deletedAt)
    } else {
      result = result.filter(user => user.deletedAt)
    }

    // Apply keyword filter
    if (keyword) {
      result = result.filter(user =>
        user.firstName.toLowerCase().includes(keyword.toLowerCase()) ||
        user.lastName.toLowerCase().includes(keyword.toLowerCase()) ||
        user.email.toLowerCase().includes(keyword.toLowerCase()) ||
        user.phone.toLowerCase().includes(keyword.toLowerCase())
      )
    }

    // Apply dropdown filters
    if (appliedFilters.filters) {
      const { active, verified, dateFrom } = appliedFilters.filters
      
      if (active) {
        result = result.filter(user => user.active === active)
      }
      
      if (verified) {
        // Add verification filter logic if needed
      }
      
      if (dateFrom) {
        // Add date filter logic if needed
      }
    }

    // Apply checkbox filters
    if (appliedFilters.checkboxes) {
      const { hasPhone, recentlyUpdated } = appliedFilters.checkboxes
      
      if (hasPhone) {
        result = result.filter(user => user.phone && user.phone.trim() !== '')
      }
      
      if (recentlyUpdated) {
        // Add recently updated logic if needed
      }
    }

    // Apply sorting
    result.sort((a, b) => {
      const aName = `${a.firstName} ${a.lastName}`
      const bName = `${b.firstName} ${b.lastName}`
      if (sortOrder === 'asc') {
        return aName.localeCompare(bName)
      } else {
        return bName.localeCompare(aName)
      }
    })

    return result
  }, [keyword, appliedFilters, sortOrder, viewMode])

  const filterOptions = [
    { value: 'Active', label: 'Active' },
    { value: 'Deactivated', label: 'Deactivated' }
  ]

  return (
    <div className="admin-layout">
      <Sidebar />
      <div className="main-content">
        <div className="page-header">
          <h1 className="page-title">Manage Users</h1>
          <SearchBar placeholder="Search..." />
        </div>
        
        <div className="stats-grid">
          <StatsCard title="Total Users" value="20" color="#67B044" />
          <StatsCard title="Total Verified Account" value="13" color="#FFA726" />
          <StatsCard title="Total Deactivated Account" value="10" color="#67B044" />
          <StatsCard title="Pending Account Verification" value="5" color="#FF6B6B" />
        </div>

        <TableFilters
          onKeywordChange={setKeyword}
          filterConfig={userFilterConfig}
          checkboxFilters={userCheckboxFilters}
          onApplyFilters={handleApplyFilters}
          viewMode={viewMode}
          onViewModeChange={setViewMode}
          placeholder="Enter User Name or Email"
          sortOrder={sortOrder}
          onSortChange={setSortOrder}
        />

        <div className="table-container">
          <div className="table-responsive">
            <table className="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>First Name</th>
                  <th>Last Name</th>
                  <th>Email</th>
                  <th>Phone Number</th>
                  <th>Active</th>
                  <th>Created At</th>
                  <th>Updated At</th>
                  {viewMode === 'archive' && <th>Deleted At</th>}
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {filteredData.map((user) => (
                  <tr key={user.id}>
                    <td>{user.id}</td>
                    <td>{user.firstName}</td>
                    <td>{user.lastName}</td>
                    <td>{user.email}</td>
                    <td>{user.phone}</td>
                    <td>{user.active}</td>
                    <td>{user.createdAt}</td>
                    <td>{user.updatedAt}</td>
                    {viewMode === 'archive' && <td>{user.deletedAt}</td>}
                    <td className="actions-cell">
                      {viewMode === 'active' ? (
                        <>
                          <button 
                            className="action-btn edit-btn" 
                            onClick={() => handleEdit(user)}
                            title="Edit"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                          </button>
                          <button 
                            className="action-btn delete-btn" 
                            onClick={() => handleDelete(user)}
                            title="Delete"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <polyline points="3 6 5 6 21 6" />
                              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                              <line x1="10" y1="11" x2="10" y2="17" />
                              <line x1="14" y1="11" x2="14" y2="17" />
                            </svg>
                          </button>
                        </>
                      ) : (
                        <>
                          <button 
                            className="action-btn restore-btn" 
                            onClick={() => handleRestore(user)}
                            title="Restore"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <path d="M3 7v6h6" />
                              <path d="M21 17a9 9 0 00-9-9 9 9 0 00-6 2.3L3 13" />
                            </svg>
                          </button>
                          <button 
                            className="action-btn permanent-delete-btn" 
                            onClick={() => handlePermanentDelete(user)}
                            title="Permanently Delete"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <polyline points="3 6 5 6 21 6" />
                              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                              <line x1="10" y1="11" x2="10" y2="17" />
                              <line x1="14" y1="11" x2="14" y2="17" />
                            </svg>
                          </button>
                        </>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        <SidebarPanel
          isOpen={isPanelOpen}
          onClose={() => setIsPanelOpen(false)}
          title="Edit User Profile"
          onSave={handleSave}
        >
          {selectedUser && (
            <>
              <div className="form-group">
                <label>First Name</label>
                <input
                  type="text"
                  value={selectedUser.firstName}
                  onChange={(e) => handleInputChange('firstName', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Last Name</label>
                <input
                  type="text"
                  value={selectedUser.lastName}
                  onChange={(e) => handleInputChange('lastName', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Email</label>
                <input
                  type="email"
                  value={selectedUser.email}
                  onChange={(e) => handleInputChange('email', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Phone Number</label>
                <input
                  type="tel"
                  value={selectedUser.phone}
                  onChange={(e) => handleInputChange('phone', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Active Status</label>
                <select
                  value={selectedUser.active}
                  onChange={(e) => handleInputChange('active', e.target.value)}
                >
                  <option value="Active">Active</option>
                  <option value="Deactivated">Deactivated</option>
                </select>
              </div>
            </>
          )}
        </SidebarPanel>

        <ConfirmationModal
          isOpen={modalConfig.isOpen}
          onClose={closeModal}
          onConfirm={modalConfig.onConfirm}
          title={modalConfig.title}
          message={modalConfig.message}
          type={modalConfig.type}
          confirmText={modalConfig.type === 'danger' ? 'Delete' : (modalConfig.type === 'success' ? 'Restore' : 'Save')}
        />
      </div>
    </div>
  )
}

export default UserMgmt

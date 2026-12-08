import React, { useState, useMemo } from 'react'
import Sidebar from './components/Sidebar'
import StatsCard from './components/StatsCard'
import SearchBar from './components/SearchBar'
import TableFilters from './components/TableFilters'
import SidebarPanel from './components/SidebarPanel'
import ConfirmationModal from './components/ConfirmationModal'
import './ManagementPage.css'

const CharityMgmt = () => {
  const [keyword, setKeyword] = useState('')
  const [filterValue, setFilterValue] = useState('')
  const [sortOrder, setSortOrder] = useState('asc')
  const [isPanelOpen, setIsPanelOpen] = useState(false)
  const [selectedCharity, setSelectedCharity] = useState(null)
  const [viewMode, setViewMode] = useState('active') // 'active' or 'archive'
  const [appliedFilters, setAppliedFilters] = useState({})
  const [modalConfig, setModalConfig] = useState({
    isOpen: false,
    type: 'default',
    title: '',
    message: '',
    onConfirm: null
  })

  const charityFilterConfig = [
    {
      name: 'active',
      label: 'Status',
      options: [
        { value: 'Active', label: 'Active' },
        { value: 'Deactivated', label: 'Deactivated' },
        { value: 'N/A', label: 'N/A' }
      ]
    },
    {
      name: 'verified',
      label: 'Verification',
      options: [
        { value: 'True', label: 'Verified' },
        { value: 'False', label: 'Unverified' }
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

  const charityCheckboxFilters = [
    { name: 'verified', label: 'Verified' },
    { name: 'active', label: 'Active Only' }
  ]

  const handleApplyFilters = (filterData) => {
    setAppliedFilters(filterData)
    setKeyword(filterData.keyword || '')
    console.log('Applied filters:', filterData)
  }

  const handleEdit = (charity) => {
    setSelectedCharity(charity)
    setIsPanelOpen(true)
  }

  const handleSave = () => {
    setModalConfig({
      isOpen: true,
      type: 'success',
      title: 'Save Changes?',
      message: 'Are you sure you want to save these changes?',
      onConfirm: () => {
        console.log('Saving charity:', selectedCharity)
        // Add save logic here
        closeModal()
        setIsPanelOpen(false)
      }
    })
  }

  const handleDelete = (charity) => {
    setModalConfig({
      isOpen: true,
      type: 'danger',
      title: 'Delete Charity',
      message: `Are you sure you want to delete "${charity.name}"? This action cannot be undone.`,
      onConfirm: () => {
        console.log('Delete charity with ID:', charity.id)
        // Add delete logic here
        closeModal()
      }
    })
  }

  const handlePermanentDelete = (charity) => {
    setModalConfig({
      isOpen: true,
      type: 'danger',
      title: 'Permanently Delete Charity',
      message: `Are you sure you want to permanently delete "${charity.name}"? This action cannot be undone and will delete all associated data.`,
      onConfirm: () => {
        console.log('Permanently delete charity with ID:', charity.id)
        // Add permanent delete logic here
        closeModal()
      }
    })
  }

  const handleRestore = (charity) => {
    setModalConfig({
      isOpen: true,
      type: 'success',
      title: 'Restore Charity',
      message: `Are you sure you want to restore "${charity.name}"?`,
      onConfirm: () => {
        console.log('Restore charity with ID:', charity.id)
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
    setSelectedCharity({
      ...selectedCharity,
      [field]: value
    })
  }
  const charities = [
    {
      id: 1,
      name: "Bayanihan Care Network",
      phone: "+63 917 482 1356",
      verified: "True",
      active: "Active",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 5:00 PM",
      deletedAt: null
    },
    {
      id: 2,
      name: "Helping Hands Philippines",
      phone: "+63 905 731 2849",
      verified: "False",
      active: "N/A",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 6:00 PM",
      deletedAt: null
    },
    {
      id: 3,
      name: "Project Kindness PH",
      phone: "+63 927 315 8462",
      verified: "True",
      active: "Deactivated",
      createdAt: "08-17-2026 4:00 PM",
      updatedAt: "08-17-2026 7:00 PM",
      deletedAt: null
    },
    {
      id: 4,
      name: "Luzon Children's Foundation",
      phone: "+63 920 789 0123",
      verified: "True",
      active: "Active",
      createdAt: "08-16-2026 3:00 PM",
      updatedAt: "08-17-2026 1:00 PM",
      deletedAt: "08-18-2026 9:30 AM"
    },
    {
      id: 5,
      name: "Hope and Healing Society",
      phone: "+63 921 890 1234",
      verified: "False",
      active: "N/A",
      createdAt: "08-15-2026 2:00 PM",
      updatedAt: "08-16-2026 4:00 PM",
      deletedAt: "08-19-2026 3:00 PM"
    }
  ]

  // Filter and sort data
  const filteredData = useMemo(() => {
    let result = [...charities]

    // Filter by view mode (active or archive)
    if (viewMode === 'active') {
      result = result.filter(charity => !charity.deletedAt)
    } else {
      result = result.filter(charity => charity.deletedAt)
    }

    // Apply keyword filter
    if (keyword) {
      result = result.filter(charity =>
        charity.name.toLowerCase().includes(keyword.toLowerCase()) ||
        charity.phone.toLowerCase().includes(keyword.toLowerCase())
      )
    }

    // Apply dropdown filters
    if (appliedFilters.filters) {
      const { active, verified } = appliedFilters.filters
      
      if (active) {
        result = result.filter(charity => charity.active === active)
      }
      
      if (verified) {
        result = result.filter(charity => charity.verified === verified)
      }
    }

    // Apply checkbox filters
    if (appliedFilters.checkboxes) {
      const { verified: verifiedCheckbox, active: activeCheckbox } = appliedFilters.checkboxes
      
      if (verifiedCheckbox) {
        result = result.filter(charity => charity.verified === 'True')
      }
      
      if (activeCheckbox) {
        result = result.filter(charity => charity.active === 'Active')
      }
    }

    // Apply sorting
    result.sort((a, b) => {
      if (sortOrder === 'asc') {
        return a.name.localeCompare(b.name)
      } else {
        return b.name.localeCompare(a.name)
      }
    })

    return result
  }, [keyword, appliedFilters, sortOrder, viewMode])

  const filterOptions = [
    { value: 'Active', label: 'Active' },
    { value: 'Deactivated', label: 'Deactivated' },
    { value: 'N/A', label: 'N/A' }
  ]

  return (
    <div className="admin-layout">
      <Sidebar />
      <div className="main-content">
        <div className="page-header">
          <h1 className="page-title">Manage Charity Profile</h1>
          <SearchBar placeholder="Search..." />
        </div>
        
        <div className="stats-grid">
          <StatsCard title="Total Charity" value="20" color="#67B044" />
          <StatsCard title="Total Verified Charity" value="13" color="#FFA726" />
          <StatsCard title="Total Deactivated Account" value="10" color="#67B044" />
          <StatsCard title="Pending Verification" value="5" color="#FF6B6B" />
        </div>

        <TableFilters
          onKeywordChange={setKeyword}
          filterConfig={charityFilterConfig}
          checkboxFilters={charityCheckboxFilters}
          onApplyFilters={handleApplyFilters}
          viewMode={viewMode}
          onViewModeChange={setViewMode}
          placeholder="Enter Charity Name"
          sortOrder={sortOrder}
          onSortChange={setSortOrder}
        />

        <div className="table-container">
          <div className="table-responsive">
            <table className="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Phone Number</th>
                  <th>Verified</th>
                  <th>Active</th>
                  <th>Created At</th>
                  <th>Updated At</th>
                  {viewMode === 'archive' && <th>Deleted At</th>}
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {filteredData.map((charity) => (
                  <tr key={charity.id}>
                    <td>{charity.id}</td>
                    <td>{charity.name}</td>
                    <td>{charity.phone}</td>
                    <td>{charity.verified}</td>
                    <td>{charity.active}</td>
                    <td>{charity.createdAt}</td>
                    <td>{charity.updatedAt}</td>
                    {viewMode === 'archive' && <td>{charity.deletedAt}</td>}
                    <td className="actions-cell">
                      {viewMode === 'active' ? (
                        <>
                          <button 
                            className="action-btn edit-btn" 
                            onClick={() => handleEdit(charity)}
                            title="Edit"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                          </button>
                          <button 
                            className="action-btn delete-btn" 
                            onClick={() => handleDelete(charity)}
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
                            onClick={() => handleRestore(charity)}
                            title="Restore"
                          >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                              <path d="M3 7v6h6" />
                              <path d="M21 17a9 9 0 00-9-9 9 9 0 00-6 2.3L3 13" />
                            </svg>
                          </button>
                          <button 
                            className="action-btn permanent-delete-btn" 
                            onClick={() => handlePermanentDelete(charity)}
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
          title="Edit Charity Profile"
          onSave={handleSave}
        >
          {selectedCharity && (
            <>
              <div className="form-group">
                <label>Charity Name</label>
                <input
                  type="text"
                  value={selectedCharity.name}
                  onChange={(e) => handleInputChange('name', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Phone Number</label>
                <input
                  type="tel"
                  value={selectedCharity.phone}
                  onChange={(e) => handleInputChange('phone', e.target.value)}
                />
              </div>
              <div className="form-group">
                <label>Verified Status</label>
                <select
                  value={selectedCharity.verified}
                  onChange={(e) => handleInputChange('verified', e.target.value)}
                >
                  <option value="True">True</option>
                  <option value="False">False</option>
                </select>
              </div>
              <div className="form-group">
                <label>Active Status</label>
                <select
                  value={selectedCharity.active}
                  onChange={(e) => handleInputChange('active', e.target.value)}
                >
                  <option value="Active">Active</option>
                  <option value="Deactivated">Deactivated</option>
                  <option value="N/A">N/A</option>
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

export default CharityMgmt

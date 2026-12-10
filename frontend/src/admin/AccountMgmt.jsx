import { useCallback, useEffect, useMemo, useState } from 'react'
import Sidebar from './components/Sidebar'
import StatsCard from './components/StatsCard'
import SearchBar from './components/SearchBar'
import TableFilters from './components/TableFilters'
import SidebarPanel from './components/SidebarPanel'
import ConfirmationModal from './components/ConfirmationModal'
import { activate, approve, deactivate, listUsers, openDocument, reject } from './api'
import './ManagementPage.css'

const verificationFilter = {
  name: 'verification',
  label: 'Verification',
  options: [
    { value: 'pending', label: 'Pending' },
    { value: 'verified', label: 'Verified' },
    { value: 'rejected', label: 'Rejected' },
  ],
}

const statusLabel = { pending: 'Pending', verified: 'Verified', rejected: 'Rejected' }

const fmtDate = (value) => {
  if (!value) return '—'
  const date = new Date(value)
  const day = date.toLocaleDateString('en-US', { month: '2-digit', day: '2-digit', year: 'numeric' }).replace(/\//g, '-')
  return `${day} ${date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}`
}

const nameOf = (user, role) => (role === 'vendor' ? user.vendor?.vendor_name : role === 'charity' ? user.charity?.charity_name : null) || user.full_name

/**
 * A5 + A6: the admin's Users, Vendors and Charities pages. The "Active" view lists active
 * accounts and "Archive" lists deactivated ones. Delete deactivates, Restore reactivates,
 * and the details panel shows the uploaded ID/permit with Approve and Reject.
 *
 * `columns`: [{ label, value(user) }] for the table, after the ID column.
 */
const AccountMgmt = ({ role, title, noun, placeholder, columns, stats }) => {
  const [keyword, setKeyword] = useState('')
  const [search, setSearch] = useState('')
  const [verification, setVerification] = useState('')
  const [sortOrder, setSortOrder] = useState('asc')
  const [viewMode, setViewMode] = useState('active')
  const [page, setPage] = useState(1)
  const [result, setResult] = useState(null)
  const [error, setError] = useState('')
  const [reloadKey, setReloadKey] = useState(0)
  const [selected, setSelected] = useState(null)
  const [busy, setBusy] = useState(false)
  const [modalConfig, setModalConfig] = useState({ isOpen: false, type: 'default', title: '', message: '', confirmText: 'Confirm', onConfirm: null })

  // Wait for the admin to stop typing before searching.
  useEffect(() => {
    const timer = setTimeout(() => {
      setSearch(keyword.trim())
      setPage(1)
    }, 350)
    return () => clearTimeout(timer)
  }, [keyword])

  // Archive = deactivated accounts. The verification filter only applies to the active view.
  const status = viewMode === 'archive' ? 'deactivated' : verification || 'active'

  useEffect(() => {
    let current = true
    listUsers({ role, status, search, page })
      .then((body) => {
        if (!current) return
        setResult(body)
        setError('')
      })
      .catch((err) => current && setError(err.message))
    return () => {
      current = false
    }
  }, [role, status, search, page, reloadKey])

  const reload = useCallback(() => setReloadKey((key) => key + 1), [])

  const rows = useMemo(() => {
    const list = [...(result?.data || [])]
    list.sort((a, b) => {
      const order = nameOf(a, role).localeCompare(nameOf(b, role))
      return sortOrder === 'asc' ? order : -order
    })
    return viewMode === 'active' && !verification ? list.filter((user) => user.is_active) : list
  }, [result, role, sortOrder, viewMode, verification])

  const meta = result?.meta || {}
  const counts = meta.stats || {}

  const handleApplyFilters = (filterData) => {
    setKeyword(filterData.keyword || '')
    setVerification(filterData.filters?.verification || '')
    setPage(1)
  }

  const changeView = (mode) => {
    setViewMode(mode)
    setPage(1)
  }

  const closeModal = () => setModalConfig((config) => ({ ...config, isOpen: false }))

  const confirm = (config, action) =>
    setModalConfig({
      isOpen: true,
      ...config,
      onConfirm: async () => {
        closeModal()
        setBusy(true)
        try {
          const updated = await action()
          if (selected && updated?.id === selected.id) setSelected(updated)
          reload()
        } catch (err) {
          setError(err.message)
        } finally {
          setBusy(false)
        }
      },
    })

  const handleDeactivate = (user) =>
    confirm(
      { type: 'danger', title: `Deactivate ${noun}`, message: `Deactivate "${nameOf(user, role)}"? They are signed out everywhere and cannot log in until restored.`, confirmText: 'Deactivate' },
      () => deactivate(user.id),
    )

  const handleRestore = (user) =>
    confirm(
      { type: 'success', title: `Restore ${noun}`, message: `Reactivate "${nameOf(user, role)}"? They can log in again.`, confirmText: 'Restore' },
      () => activate(user.id),
    )

  const handleApprove = (user) =>
    confirm(
      { type: 'success', title: `Approve ${noun}`, message: `Mark "${nameOf(user, role)}" as verified? They can then ${role === 'vendor' ? 'post food' : 'claim food'}.`, confirmText: 'Approve' },
      () => approve(user.id),
    )

  const handleReject = (user) =>
    confirm(
      { type: 'danger', title: `Reject ${noun}`, message: `Reject the documents of "${nameOf(user, role)}"? They stay unverified.`, confirmText: 'Reject' },
      () => reject(user.id),
    )

  const viewDocument = (user, type) => openDocument(user.id, type).catch((err) => setError(err.message))

  const icon = {
    view: (
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
      </svg>
    ),
    remove: (
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
        <polyline points="3 6 5 6 21 6" />
        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
        <line x1="10" y1="11" x2="10" y2="17" />
        <line x1="14" y1="11" x2="14" y2="17" />
      </svg>
    ),
    restore: (
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
        <path d="M3 7v6h6" />
        <path d="M21 17a9 9 0 00-9-9 9 9 0 00-6 2.3L3 13" />
      </svg>
    ),
  }

  const detail = (label, value) => (
    <div className="form-group">
      <label>{label}</label>
      <input type="text" value={value ?? '—'} readOnly />
    </div>
  )

  return (
    <div className="admin-layout">
      <Sidebar />
      <div className="main-content">
        <div className="page-header">
          <h1 className="page-title">{title}</h1>
          <SearchBar placeholder="Search..." value={keyword} onChange={setKeyword} />
        </div>

        <div className="stats-grid">
          <StatsCard title={stats[0]} value={counts.total ?? '—'} color="#67B044" />
          <StatsCard title={stats[1]} value={counts.verified ?? '—'} color="#FFA726" />
          <StatsCard title={stats[2]} value={counts.deactivated ?? '—'} color="#67B044" />
          <StatsCard title={stats[3]} value={counts.pending ?? '—'} color="#FF6B6B" />
        </div>

        <TableFilters
          onKeywordChange={setKeyword}
          filterConfig={viewMode === 'active' ? [verificationFilter] : []}
          checkboxFilters={[]}
          onApplyFilters={handleApplyFilters}
          viewMode={viewMode}
          onViewModeChange={changeView}
          placeholder={placeholder}
          sortOrder={sortOrder}
          onSortChange={setSortOrder}
        />

        {error && <div className="alert alert-danger py-2 small">{error}</div>}

        <div className="table-container">
          <div className="table-responsive">
            <table className="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  {columns.map((column) => (
                    <th key={column.label}>{column.label}</th>
                  ))}
                  <th>Active</th>
                  <th>Created At</th>
                  <th>Updated At</th>
                  {viewMode === 'archive' && <th>Deleted At</th>}
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {!result && !error && (
                  <tr>
                    <td colSpan={columns.length + 6} className="text-center text-secondary py-4">Loading...</td>
                  </tr>
                )}
                {result && rows.length === 0 && (
                  <tr>
                    <td colSpan={columns.length + 6} className="text-center text-secondary py-4">No {noun.toLowerCase()} accounts match.</td>
                  </tr>
                )}
                {rows.map((user) => (
                  <tr key={user.id}>
                    <td>{user.id}</td>
                    {columns.map((column) => (
                      <td key={column.label}>{column.value(user) ?? '—'}</td>
                    ))}
                    <td>{user.is_active ? 'Active' : 'Deactivated'}</td>
                    <td>{fmtDate(user.created_at)}</td>
                    <td>{fmtDate(user.updated_at)}</td>
                    {viewMode === 'archive' && <td>{fmtDate(user.updated_at)}</td>}
                    <td className="actions-cell">
                      <button className="action-btn edit-btn" onClick={() => setSelected(user)} title="View details and documents">
                        {icon.view}
                      </button>
                      {user.is_active ? (
                        <button className="action-btn delete-btn" onClick={() => handleDeactivate(user)} title="Deactivate" disabled={busy}>
                          {icon.remove}
                        </button>
                      ) : (
                        <button className="action-btn restore-btn" onClick={() => handleRestore(user)} title="Restore" disabled={busy}>
                          {icon.restore}
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        {meta.last_page > 1 && (
          <div className="d-flex justify-content-end align-items-center gap-2 mt-3">
            <button className="btn btn-outline-secondary btn-sm" disabled={page <= 1} onClick={() => setPage(page - 1)}>
              Previous
            </button>
            <span className="small text-secondary">
              Page {meta.current_page} of {meta.last_page}
            </span>
            <button className="btn btn-outline-secondary btn-sm" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>
              Next
            </button>
          </div>
        )}

        <SidebarPanel
          isOpen={Boolean(selected)}
          onClose={() => setSelected(null)}
          title={`${noun} Details`}
          footer={
            selected && (
              <>
                <button className="btn btn-secondary" onClick={() => setSelected(null)}>
                  Close
                </button>
                {selected.verification_status !== 'rejected' && !selected.is_verified && (
                  <button className="btn btn-danger" onClick={() => handleReject(selected)} disabled={busy}>
                    Reject
                  </button>
                )}
                {!selected.is_verified && (
                  <button className="btn btn-primary" onClick={() => handleApprove(selected)} disabled={busy}>
                    Approve
                  </button>
                )}
              </>
            )
          }
        >
          {selected && (
            <>
              {role === 'vendor' && detail('Business Name', selected.vendor?.vendor_name)}
              {role === 'charity' && detail('Organization Name', selected.charity?.charity_name)}
              {detail(role === 'recipient' ? 'Full Name' : 'Contact Person', selected.full_name)}
              {detail('Email', selected.email)}
              {detail('Phone Number', selected.phone_number)}
              {detail('Verification', statusLabel[selected.verification_status] || selected.verification_status)}
              {detail('Active Status', selected.is_active ? 'Active' : 'Deactivated')}
              {role === 'recipient' && detail('No-shows', selected.no_show_count)}
              <div className="form-group">
                <label>Documents</label>
                <div className="d-flex gap-2 flex-wrap">
                  <button type="button" className="btn btn-outline-secondary btn-sm" disabled={!selected.documents?.id} onClick={() => viewDocument(selected, 'id')}>
                    View ID
                  </button>
                  {role !== 'recipient' && (
                    <button type="button" className="btn btn-outline-secondary btn-sm" disabled={!selected.documents?.permit} onClick={() => viewDocument(selected, 'permit')}>
                      View Permit
                    </button>
                  )}
                </div>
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
          confirmText={modalConfig.confirmText}
        />
      </div>
    </div>
  )
}

export default AccountMgmt

import './SidebarPanel.css'

const SidebarPanel = ({ isOpen, onClose, title, children, onSave, footer }) => {
  if (!isOpen) return null

  return (
    <>
      <div className="sidebar-overlay" onClick={onClose}></div>
      <div className={`sidebar-panel ${isOpen ? 'open' : ''}`}>
        <div className="sidebar-panel-header">
          <h2>{title}</h2>
          <button className="close-btn" onClick={onClose}>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>
        <div className="sidebar-panel-content">
          {children}
        </div>
        <div className="sidebar-panel-footer">
          {footer ?? (
            <>
              <button className="btn btn-secondary" onClick={onClose}>
                Cancel
              </button>
              <button className="btn btn-primary" onClick={onSave}>
                Save Changes
              </button>
            </>
          )}
        </div>
      </div>
    </>
  )
}

export default SidebarPanel

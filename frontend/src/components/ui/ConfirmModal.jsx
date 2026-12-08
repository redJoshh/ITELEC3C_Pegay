export default function ConfirmModal({ open, title, message, confirmText = 'Confirm', cancelText = 'Cancel', color = 'danger', loading, onConfirm, onCancel }) {
  if (!open) return null

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block">
        <div className="modal-dialog modal-dialog-centered modal-sm">
          <div className="modal-content text-center p-4">
            <h5 className="fw-bold">{title}</h5>
            {message && <p className="text-secondary small">{message}</p>}
            <div className="d-flex justify-content-center gap-2">
              <button className="btn btn-outline-dark rounded-pill" onClick={onCancel} disabled={loading}>
                {cancelText}
              </button>
              <button className={`btn btn-${color} rounded-pill`} onClick={onConfirm} disabled={loading}>
                {loading && <span className="spinner-border spinner-border-sm me-2"></span>}
                {confirmText}
              </button>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}

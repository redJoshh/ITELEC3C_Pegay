export default function SaveBar({ changed, saving, discard }) {
  return (
    <div className="d-flex justify-content-end gap-3 mt-4">
      <button type="button" className="btn btn-outline-dark rounded-pill px-5" onClick={discard} disabled={!changed || saving}>
        Discard
      </button>
      <button type="submit" className="btn btn-success rounded-pill px-4" disabled={!changed || saving}>
        {saving && <span className="spinner-border spinner-border-sm me-2"></span>}
        Save Changes
      </button>
    </div>
  )
}

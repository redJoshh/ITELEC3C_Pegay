import { useState } from 'react'

const allDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']

export default function StandingPickupForm({ links, initial, onCancel, onDone }) {
  const [vendorId, setVendorId] = useState(initial.vendor_id || links[0].vendor_id)
  const [days, setDays] = useState(initial.days || [])
  const [start, setStart] = useState(initial.standing_pickup_start || '19:00')
  const [end, setEnd] = useState(initial.standing_pickup_end || '19:30')
  const [error, setError] = useState('')

  function toggleDay(day) {
    if (days.includes(day)) setDays(days.filter((d) => d !== day))
    else setDays(allDays.filter((d) => d === day || days.includes(d)))
  }

  function handleDone() {
    if (days.length === 0) return setError('Pick at least one day.')
    if (end <= start) return setError('End time must be after start time.')
    onDone(vendorId, { pick_up_mode: 'standing', days, standing_pickup_start: start, standing_pickup_end: end })
  }

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block">
        <div className="modal-dialog modal-dialog-centered">
          <div className="modal-content">
            <div className="modal-header">
              <h5 className="modal-title fw-bold">Standing pickup</h5>
              <button type="button" className="btn-close" onClick={onCancel}></button>
            </div>

            <div className="modal-body">
              <label className="form-label">Vendor</label>
              <select
                className="form-select mb-3"
                value={vendorId}
                onChange={(e) => setVendorId(Number(e.target.value))}
                disabled={Boolean(initial.vendor_id)}
              >
                {links.map((link) => (
                  <option key={link.vendor_id} value={link.vendor_id}>
                    {link.vendor_name}
                  </option>
                ))}
              </select>

              <label className="form-label">Days</label>
              <div className="d-flex flex-wrap gap-2 mb-3">
                {allDays.map((day) => (
                  <button
                    type="button"
                    key={day}
                    className={`btn btn-sm rounded-pill ${days.includes(day) ? 'btn-success' : 'btn-outline-secondary'}`}
                    onClick={() => toggleDay(day)}
                  >
                    {day}
                  </button>
                ))}
              </div>

              <div className="row g-3">
                <div className="col-6">
                  <label className="form-label">Start time</label>
                  <input type="time" className="form-control" value={start} onChange={(e) => setStart(e.target.value)} />
                </div>
                <div className="col-6">
                  <label className="form-label">End time</label>
                  <input type="time" className="form-control" value={end} onChange={(e) => setEnd(e.target.value)} />
                </div>
              </div>

              {error && <div className="alert alert-danger small mt-3 mb-0">{error}</div>}
            </div>

            <div className="modal-footer">
              <button type="button" className="btn btn-outline-dark rounded-pill" onClick={onCancel}>
                Cancel
              </button>
              <button type="button" className="btn btn-success rounded-pill" onClick={handleDone}>
                Done
              </button>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}

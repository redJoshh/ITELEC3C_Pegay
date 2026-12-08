import { useState } from 'react'
import { fmtTime } from '../../utils/format'

const blank = { food_name: '', food_description: '', quantity: 1, closes_in: 60, charity_window: 15, notes: '' }

const after = (minutes) => fmtTime(Date.now() + minutes * 60000)

export default function AddListingForm({ saving, onCancel, onDone }) {
  const [form, setForm] = useState(blank)
  const set = (name) => (e) => setForm({ ...form, [name]: e.target.value })
  const head = Number(form.charity_window)

  function submit(e) {
    e.preventDefault()
    onDone(form)
  }

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block">
        <div className="modal-dialog modal-dialog-centered">
          <form className="modal-content" onSubmit={submit}>
            <div className="modal-header">
              <div>
                <h5 className="modal-title fw-bold text-success">Post surplus food</h5>
                <div className="small text-secondary">It goes live right away. Only the food name and servings are required.</div>
              </div>
              <button type="button" className="btn-close" onClick={onCancel}></button>
            </div>
            <div className="modal-body">
              <div className="row g-3">
                <div className="col-sm-7">
                  <label className="form-label">What food is it?</label>
                  <input className="form-control" placeholder="Pandesal and Ensaymada" value={form.food_name} onChange={set('food_name')} required autoFocus />
                </div>
                <div className="col-sm-5">
                  <label className="form-label">How many servings?</label>
                  <div className="input-group">
                    <input type="number" min="1" className="form-control" value={form.quantity} onChange={set('quantity')} required />
                    <span className="input-group-text">servings</span>
                  </div>
                </div>
                <div className="col-12">
                  <label className="form-label">Description <span className="text-secondary fw-normal">(optional)</span></label>
                  <input className="form-control" placeholder="About 40 pieces, baked this afternoon" value={form.food_description} onChange={set('food_description')} />
                </div>
                <div className="col-sm-6">
                  <label className="form-label">People can pick up for</label>
                  <select className="form-select" value={form.closes_in} onChange={set('closes_in')}>
                    <option value="30">30 minutes</option>
                    <option value="60">1 hour</option>
                    <option value="120">2 hours</option>
                    <option value="180">3 hours</option>
                  </select>
                </div>
                <div className="col-sm-6">
                  <label className="form-label">Charity partners go first for</label>
                  <select className="form-select" value={form.charity_window} onChange={set('charity_window')}>
                    <option value="0">No head start</option>
                    <option value="15">15 minutes</option>
                    <option value="30" disabled={form.closes_in <= 30}>30 minutes</option>
                  </select>
                </div>
                <div className="col-12">
                  <label className="form-label">Notes for whoever picks it up <span className="text-secondary fw-normal">(optional)</span></label>
                  <input className="form-control" placeholder="Bring your own container" value={form.notes} onChange={set('notes')} />
                </div>
              </div>
              <div className="alert alert-success small mb-0 mt-3">
                <i className="bi bi-clock me-2"></i>
                Pickup is open from now until <b>{after(form.closes_in)}</b>.{' '}
                {head > 0 ? <>Only your charity partners see it until <b>{after(head)}</b>, then everyone nearby.</> : 'Everyone nearby sees it right away.'}
              </div>
            </div>
            <div className="modal-footer">
              <button type="button" className="btn btn-outline-dark rounded-pill" onClick={onCancel}>
                Cancel
              </button>
              <button className="btn btn-success rounded-pill px-4" disabled={saving}>
                {saving && <span className="spinner-border spinner-border-sm me-2"></span>}
                Post it now
              </button>
            </div>
          </form>
        </div>
      </div>
    </>
  )
}

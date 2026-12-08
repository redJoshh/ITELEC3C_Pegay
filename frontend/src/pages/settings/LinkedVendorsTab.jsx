import { useState } from 'react'
import { saveLinks } from '../../api/charity'
import SaveBar from '../../components/ui/SaveBar'
import useForm from '../../hooks/useForm'
import { pickupText } from '../../utils/format'
import StandingPickupForm from './StandingPickupForm'

const manual = { pick_up_mode: 'manual', days: [], standing_pickup_start: null, standing_pickup_end: null }

export default function LinkedVendorsTab({ settings }) {
  const f = useForm(settings.links, saveLinks, 'Linked vendors updated.')
  const [editing, setEditing] = useState(null)

  function setPickup(vendorId, pickup) {
    f.setForm(f.form.map((link) => (link.vendor_id === vendorId ? { ...link, ...pickup } : link)))
    setEditing(null)
  }

  return (
    <form onSubmit={f.submit}>
      <div className="card">
        <div className="card-body p-4">
          <div className="d-flex justify-content-between align-items-center mb-3">
            <div className="pg-tiny">Linked Vendors</div>
            <button type="button" className="btn btn-success btn-sm rounded-pill" disabled={f.form.length === 0} onClick={() => setEditing({ vendor_id: null })}>
              <i className="bi bi-plus-lg me-2"></i>New standing pickup
            </button>
          </div>

          {f.form.length === 0 && <p className="small text-secondary mb-0">No linked vendors yet. Vendors link with you from the Pegay vendor portal.</p>}

          {f.form.map((link) => {
            const standing = link.pick_up_mode === 'standing'
            return (
              <div key={link.vendor_id} className="d-flex align-items-center gap-2 rounded-3 bg-body px-3 py-2 mb-2">
                <div className="flex-grow-1">
                  <div className="fw-bold small">{link.vendor_name}</div>
                  <div className="text-secondary" style={{ fontSize: '0.75rem' }}>{standing ? `${pickupText(link)} standing pickup` : 'Claims listings manually'}</div>
                </div>
                <button type="button" className={`btn btn-sm rounded-pill px-4 ${standing ? 'btn-success' : 'btn-outline-dark'}`} onClick={() => setEditing(link)}>
                  {standing ? 'Standing pickup' : 'Manual'}
                </button>
                {standing && (
                  <button type="button" className="btn btn-sm text-secondary" title="Remove standing pickup" onClick={() => setPickup(link.vendor_id, manual)}>
                    <i className="bi bi-trash"></i>
                  </button>
                )}
              </div>
            )
          })}
        </div>
      </div>

      <SaveBar {...f} />

      {editing && <StandingPickupForm links={f.form} initial={editing} onCancel={() => setEditing(null)} onDone={setPickup} />}
    </form>
  )
}

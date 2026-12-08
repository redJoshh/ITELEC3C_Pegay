import { useState } from 'react'
import { getPartners, linkVendor, saveLinks, unlinkVendor } from '../api/charity'
import ConfirmModal from '../components/ui/ConfirmModal'
import LoadingState from '../components/ui/LoadingState'
import StatCard from '../components/ui/StatCard'
import { useToast } from '../components/ui/toast-context'
import useLive from '../hooks/useLive'
import { pickupText } from '../utils/format'
import StandingPickupForm from './settings/StandingPickupForm'

export default function Partners() {
  const toast = useToast()
  const { data, setData } = useLive(getPartners, 30)
  const [editing, setEditing] = useState(null)
  const [unlinking, setUnlinking] = useState(null)
  const [linking, setLinking] = useState(false)

  if (!data) return <LoadingState />

  const linked = data.links.filter((link) => !link.pending)
  const standing = data.links.filter((link) => link.pick_up_mode === 'standing').length
  const foodReady = data.links.reduce((total, link) => total + link.food_ready, 0)

  function savePickup(vendorId, pickup) {
    const link = data.links.find((item) => item.vendor_id === vendorId)
    saveLinks([{ ...link, ...pickup }])
      .then(getPartners)
      .then((fresh) => {
        setData(fresh)
        setEditing(null)
        toast.success('Saved', `Regular pickup set for ${link.vendor_name}.`)
      })
  }

  function unlink() {
    unlinkVendor(unlinking.vendor_id).then((fresh) => {
      setData(fresh)
      toast.success(unlinking.pending ? 'Request cancelled' : 'Unlinked', unlinking.pending ? `${unlinking.vendor_name} will not see your request.` : `You no longer get priority claims from ${unlinking.vendor_name}.`)
      setUnlinking(null)
    })
  }

  function link(vendorId) {
    linkVendor(vendorId).then((fresh) => {
      setData(fresh)
      setLinking(false)
      toast.success('Request sent', 'You get their listings first once the vendor approves.')
    }, (err) => toast.error('Could not send', err.message))
  }

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
          <h1>{data.charity_name}</h1>
          <div className="text-secondary">
            {data.full_name} · {data.organization_type} in {data.service_area}
          </div>
        </div>
        {data.is_verified && (
          <span className="badge rounded-pill bg-success-subtle text-success-emphasis">
            <i className="bi bi-patch-check-fill me-1"></i>VERIFIED PARTNER
          </span>
        )}
      </div>

      <div className="row g-3 mb-4">
        <div className="col-md-4">
          <StatCard value={linked.length} label="Shops you work with" />
        </div>
        <div className="col-md-4">
          <StatCard value={standing} label="Regular pickups set" color="warning" />
        </div>
        <div className="col-md-4">
          <StatCard value={foodReady} label="Food ready at those shops" color="danger" />
        </div>
      </div>

      <div className="d-flex justify-content-between align-items-center mb-3">
        <div className="pg-tiny">Vendor partnerships</div>
        <button className="btn btn-outline-dark rounded-pill" disabled={data.other_vendors.length === 0} onClick={() => setLinking(true)}>
          <i className="bi bi-plus-lg me-2"></i>Ask to link a vendor
        </button>
      </div>

      {data.links.length === 0 && <div className="card p-4 text-center text-secondary">You are not linked with any vendor yet.</div>}

      <div className="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        {data.links.map((link) => (
          <div className="col" key={link.vendor_id}>
            <div className="card p-4 h-100">
              <div className="d-flex align-items-start gap-2">
                <span className="vendor-letter">{link.vendor_name[0]}</span>
                <div className="flex-grow-1">
                  <div className="fw-bold">{link.vendor_name}</div>
                  <div className="small text-secondary">{link.address}</div>
                </div>
                <span className={`badge rounded-pill ${link.pending ? 'pg-orange' : 'border text-body'}`}>{link.pending ? 'WAITING FOR APPROVAL' : `PRIORITY ${link.priority_order}`}</span>
              </div>

              <div className="pg-row mt-3">
                <span className="text-secondary">Food ready now</span>
                <span className={`fw-bold ${link.food_ready ? 'text-success' : ''}`}>{link.food_ready}</span>
              </div>
              <div className="pg-row mb-3">
                <span className="text-secondary text-nowrap">Regular pickup</span>
                <span className="text-end">{pickupText(link)}</span>
              </div>

              <div className="d-flex gap-2 mt-auto">
                {!link.pending && (
                  <button className={`btn btn-sm rounded-pill ${link.pick_up_mode === 'standing' ? 'btn-success' : 'btn-outline-dark'}`} onClick={() => setEditing(link)}>
                    <i className="bi bi-calendar-check me-2"></i>Standing pickup
                  </button>
                )}
                <button className="btn btn-light btn-sm rounded-pill text-danger" onClick={() => setUnlinking(link)}>
                  {link.pending ? 'Cancel request' : 'Unlink'}
                </button>
              </div>
            </div>
          </div>
        ))}
      </div>

      {editing && <StandingPickupForm links={linked} initial={editing} onCancel={() => setEditing(null)} onDone={savePickup} />}

      {linking && <LinkVendorForm vendors={data.other_vendors} onCancel={() => setLinking(false)} onDone={link} />}

      <ConfirmModal
        open={Boolean(unlinking)}
        title={unlinking?.pending ? `Cancel your request to ${unlinking?.vendor_name}?` : `Unlink ${unlinking?.vendor_name}?`}
        message={unlinking?.pending ? 'The vendor will no longer see your request.' : 'You will stop getting their listings during the priority window, and any regular pickup with them is removed. To link again, the vendor has to approve you.'}
        confirmText={unlinking?.pending ? 'Cancel request' : 'Unlink'}
        cancelText="Keep"
        onConfirm={unlink}
        onCancel={() => setUnlinking(null)}
      />
    </div>
  )
}

function LinkVendorForm({ vendors, onCancel, onDone }) {
  const [vendorId, setVendorId] = useState(vendors[0].vendor_id)

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block">
        <div className="modal-dialog modal-dialog-centered">
          <div className="modal-content">
            <div className="modal-header">
              <h5 className="modal-title fw-bold">Ask to link a vendor</h5>
              <button type="button" className="btn-close" onClick={onCancel}></button>
            </div>
            <div className="modal-body">
              <label className="form-label">Vendor</label>
              <select className="form-select" value={vendorId} onChange={(e) => setVendorId(Number(e.target.value))}>
                {vendors.map((vendor) => (
                  <option key={vendor.vendor_id} value={vendor.vendor_id}>
                    {vendor.vendor_name}
                  </option>
                ))}
              </select>
              <div className="small text-secondary mt-2">The vendor has to approve your request before you get their food first.</div>
            </div>
            <div className="modal-footer">
              <button className="btn btn-outline-dark rounded-pill" onClick={onCancel}>
                Cancel
              </button>
              <button className="btn btn-success rounded-pill" onClick={() => onDone(vendorId)}>
                Send request
              </button>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}

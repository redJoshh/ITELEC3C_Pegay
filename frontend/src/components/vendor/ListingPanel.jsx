import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { cancelListings } from '../../api/vendor'
import { fmtCountdown, fmtTime, ms, phase } from '../../utils/format'
import { audience, fmtDay, listingStatus, roleLabel } from '../../utils/vendor'
import StatusTracker from '../recipient/StatusTracker'
import ConfirmModal from '../ui/ConfirmModal'
import { useToast } from '../ui/toast-context'

const when = (date) => `${fmtDay(date)}, ${fmtTime(date)}`

export default function ListingPanel({ l, now, onClose, onChanged }) {
  const navigate = useNavigate()
  const toast = useToast()
  const [confirming, setConfirming] = useState(false)
  const ph = phase(l, now)
  const seen = audience(l, now)
  const live = ['active', 'for_pickup'].includes(l.status)

  function cancel() {
    cancelListings([l.listing_id]).then((fresh) => {
      onChanged(fresh)
      onClose()
      toast.success('Listing cancelled', `${l.food_name} was taken down.`)
    })
  }

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block" onClick={onClose}>
        <div className="modal-dialog modal-dialog-centered modal-lg" onClick={(e) => e.stopPropagation()}>
          <div className="modal-content">
            <div className="modal-header">
              <div>
                <div className="pg-tiny">Listing #{l.listing_id}</div>
                <h5 className="modal-title fw-bold">{l.food_name}</h5>
              </div>
              <span className={`badge rounded-pill ms-3 ${listingStatus[l.status].badge}`}>{listingStatus[l.status].label}</span>
              <button type="button" className="btn-close" onClick={onClose}></button>
            </div>

            <div className="modal-body d-flex flex-column gap-3">
              {l.status !== 'cancelled' && (
                <div className="card p-3">
                  <StatusTracker l={l} ph={ph} now={now} />
                </div>
              )}

              <div className={`alert alert-${seen.tone === 'green' ? 'success' : seen.tone === 'red' ? 'danger' : 'warning'} mb-0`}>
                <i className={`bi bi-${seen.icon} me-2`}></i>
                {seen.text}
                {live && <span className="fw-bold"> · closes in {fmtCountdown(ms(l.pickup_end) - now)}</span>}
              </div>

              <div className="row g-3">
                <div className="col-md-6">
                  <div className="pg-tiny mb-2">What people see</div>
                  <div className="pg-row">
                    <span className="small text-secondary">Servings</span>
                    <span>{l.quantity}</span>
                  </div>
                  <div className="pg-row">
                    <span className="small text-secondary">Pickup time</span>
                    <span>{fmtTime(l.pickup_start)} - {fmtTime(l.pickup_end)}</span>
                  </div>
                  <div className="pg-row">
                    <span className="small text-secondary">Posted</span>
                    <span>{when(l.created_at)}</span>
                  </div>
                  <div className="pg-row">
                    <span className="small text-secondary">Charities first</span>
                    <span>{l.charity_window ? `${l.charity_window} minutes` : 'No head start'}</span>
                  </div>
                  <div className="small text-secondary px-2 pt-2">Description</div>
                  <div className="px-2">{l.food_description || 'No description.'}</div>
                  <div className="small text-secondary px-2 pt-2">Notes from you</div>
                  <div className="px-2">{l.notes || 'No notes.'}</div>
                </div>

                <div className="col-md-6">
                  <div className="pg-tiny mb-2">Who is getting it</div>
                  {!l.claim && <div className="empty-box">{live ? 'Nobody has claimed this yet.' : 'Nobody claimed this.'}</div>}
                  {l.claim && (
                    <div className="card p-3">
                      <div className="fw-bold">
                        {l.claim.claimer}
                        {l.claim.is_verified && <i className="bi bi-patch-check-fill text-success ms-2"></i>}
                      </div>
                      <div className="small text-secondary mb-2">
                        {roleLabel[l.claim.role]} · <a href={`tel:${l.claim.phone_number}`}>{l.claim.phone_number}</a>
                      </div>
                      <div className="pg-row">
                        <span className="small text-secondary">Claimed</span>
                        <span>{when(l.claim.claimed_at)}</span>
                      </div>
                      <div className="pg-row border-0">
                        <span className="small text-secondary">Picked up</span>
                        <span>{l.claim.picked_up_at ? when(l.claim.picked_up_at) : 'Not yet'}</span>
                      </div>
                      {l.status === 'for_pickup' && (
                        <button className="btn btn-success rounded-pill mt-2" onClick={() => navigate('/vendor/requests')}>
                          <i className="bi bi-bag-check-fill me-2"></i>Hand it over
                        </button>
                      )}
                    </div>
                  )}
                </div>
              </div>
            </div>

            <div className="modal-footer">
              {live && (
                <button className="btn btn-outline-danger rounded-pill me-auto" onClick={() => setConfirming(true)}>
                  <i className="bi bi-x-lg me-2"></i>Cancel this listing
                </button>
              )}
              <button className="btn btn-outline-dark rounded-pill px-4" onClick={onClose}>
                Close
              </button>
            </div>
          </div>
        </div>
      </div>

      <ConfirmModal
        open={confirming}
        title={`Cancel ${l.food_name}?`}
        message={l.claim ? `It leaves the feed and ${l.claim.claimer} loses the claim.` : 'It leaves the feed and nobody can claim it anymore.'}
        confirmText="Yes, cancel it"
        cancelText="Keep it"
        onConfirm={cancel}
        onCancel={() => setConfirming(false)}
      />
    </>
  )
}

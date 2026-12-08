import { useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../../api/recipientApi'
import { toggleFollow } from '../../api/follows'
import { useAuth } from '../../auth/auth-context'
import ListingsMap from '../../components/recipient/ListingsMap'
import PickupCodeEntry from '../../components/recipient/PickupCodeEntry'
import StatusTracker from '../../components/recipient/StatusTracker'
import ConfirmModal from '../../components/ui/ConfirmModal'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtCountdown, fmtDateTime, fmtTime, ms, phase } from '../../utils/format'

export default function ListingDetail() {
  const { id } = useParams()
  const navigate = useNavigate()
  const now = useNow()
  const toast = useToast()
  const { refresh } = useAuth()
  const { data: l, error, loading, reload } = useLive(api.listing, 5, id)
  const [modal, setModal] = useState(null)
  const [busy, setBusy] = useState(false)

  if (loading) return <LoadingState />

  if (!l) {
    return (
      <div>
        <p>{error?.message || 'This listing is no longer available.'}</p>
        <button className="btn btn-success rounded-pill" onClick={() => navigate('/available')}>
          Back to Available Now
        </button>
      </div>
    )
  }

  const ph = phase(l, now)
  const mine = Boolean(l.claim?.is_mine)
  const takenByOther = ph === 'claimed' && !mine
  const canClaim = ph === 'open' || (ph === 'partners_only' && l.is_partner)
  const directions = `https://www.google.com/maps/dir/?api=1&destination=${l.vendor.lat},${l.vendor.lng}&travelmode=walking`
  const timeLeft = fmtCountdown(ms(l.pickup_end) - now)

  function run(action, onDone) {
    setBusy(true)
    action(l.listing_id)
      .then(onDone)
      .catch((e) => toast.error(e.status === 409 ? 'Too late. Someone else claimed this listing first.' : e.message))
      .finally(() => {
        setBusy(false)
        setModal(null)
        reload()
      })
  }

  const claim = () => run(api.claim, () => toast.success('Claimed. Head over before the timer runs out.', 'Ask the vendor for the 4-digit pickup code when you get there.'))
  const cancel = () => run(api.cancel, () => toast.success('Claim cancelled. The listing is open again.'))

  async function submitCode(code) {
    await api.verifyCode(l.listing_id, code)
    reload()
    toast.success('Pickup confirmed', 'Thank you for saving good food!')
  }

  let banner = null
  if (ph === 'open') banner = { color: 'success', text: `Open to everyone. The pickup window closes in ${timeLeft}.` }
  if (ph === 'partners_only') banner = { color: 'warning', text: `Partners only until ${fmtTime(l.priority_ends_at)}. It opens to everyone after that.` }
  if (takenByOther) banner = { color: 'secondary', text: 'Someone has already claimed this listing.' }
  if (ph === 'claimed' && mine) banner = { color: 'success', text: `You claimed this. Pick up within ${timeLeft}.` }
  if (ph === 'expired') banner = { color: 'danger', text: `This pickup window closed at ${fmtTime(l.pickup_end)}.` }

  return (
    <div className="d-flex flex-column gap-4">
      <button className="btn btn-outline-dark rounded-pill align-self-start px-3" onClick={() => navigate(-1)}>
        <i className="bi bi-reply-fill me-1"></i> Back
      </button>

      <div>
        <div className="d-flex flex-wrap align-items-center gap-3">
          <h1 className="mb-0">
            {l.vendor.vendor_name} <span className="fs-6 fw-semibold text-secondary ms-2">{l.vendor.phone}</span>
          </h1>
          <button className={`btn btn-sm rounded-pill ${l.is_followed ? 'btn-success' : 'btn-outline-dark'}`} onClick={() => toggleFollow(l.vendor_id).then(reload)}>
            <i className={`bi ${l.is_followed ? 'bi-bookmark-check-fill' : 'bi-bookmark-plus'} me-1`}></i>
            {l.is_followed ? 'Saved' : 'Save vendor'}
          </button>
        </div>
        <p className="text-secondary mb-0 mt-2">{l.vendor.address}</p>
      </div>

      <div className="card p-4">
        <StatusTracker l={l} ph={ph} now={now} />
      </div>

      <div className="row g-4">
        <div className="col-lg-7 d-flex flex-column gap-4">
          <div className="card p-4">
            <h2 className="h5 fw-bold mb-3">{l.food_name}</h2>
            <div className="pg-row">
              <span className="small text-secondary">Pickup window</span>
              <span>{fmtTime(l.pickup_start)} - {fmtTime(l.pickup_end)}</span>
            </div>
            <div className="pg-row">
              <span className="small text-secondary">Date posted</span>
              <span>{fmtDateTime(l.created_at)}</span>
            </div>
            <div className="small text-secondary px-2 pt-2">Notes from vendor</div>
            <div className="px-2">{l.notes || 'No notes.'}</div>
          </div>

          {banner && <div className={`alert alert-${banner.color} rounded-4 mb-0`}>{banner.text}</div>}

          <div>
            <div className="pg-tiny mb-2">Pickup location</div>
            <ListingsMap single={l.vendor} onMapClick={() => window.open(directions, '_blank')} height={380} />
          </div>
        </div>

        <div className="col-lg-5 d-flex flex-column gap-4">
          {mine && ph === 'claimed' && (
            <>
              <PickupCodeEntry accepted={l.claim.accepted} onSubmit={submitCode} />
              <a className="btn btn-outline-dark rounded-pill" href={directions} target="_blank">
                <i className="bi bi-geo-alt-fill me-2"></i>Walking directions <i className="bi bi-chevron-right ms-1"></i>
              </a>
            </>
          )}

          <div className="card p-4">
            <div className="pg-tiny mb-2">Vendor</div>
            <div className="d-flex align-items-center gap-2 mb-2">
              <span className="vendor-letter">{l.vendor.vendor_name[0]}</span>
              <strong className="flex-grow-1">{l.vendor.vendor_name}</strong>
            </div>
            <div className="d-flex small py-2 border-bottom">
              <span className="text-secondary" style={{ width: 100, flexShrink: 0 }}>Location</span>
              <span>{l.vendor.address}</span>
            </div>
            <div className="d-flex small py-2">
              <span className="text-secondary" style={{ width: 100, flexShrink: 0 }}>Description</span>
              <span>{l.vendor.description}</span>
            </div>
          </div>

          <div className="card p-4">
            <div className="pg-tiny mb-3">How to collect</div>
            {[
              'Walk to the exact location. You can use the map for precise directions.',
              mine ? 'Ask the vendor regarding the 4-digit pickup code on this listing.' : 'Show your 4-digit pickup code to the counter.',
              'Collect before the pickup window closes.',
            ].map((step, i) => (
              <div key={step} className="d-flex align-items-start gap-2 small mb-2">
                <span className="pg-num">{i + 1}</span>
                <span>{step}</span>
              </div>
            ))}
          </div>

          {mine && ph === 'claimed' && (
            <button className="btn btn-outline-danger rounded-pill" onClick={() => setModal('cancel')}>
              Cancel claim
            </button>
          )}

          {canClaim && (
            <button className="btn btn-success btn-lg rounded-pill" onClick={() => setModal('claim')}>
              Claim this listing
            </button>
          )}
          {ph === 'partners_only' && !canClaim && <Ended text="Partners only right now" color="secondary" />}
          {takenByOther && <Ended text="Already taken" color="secondary" />}
          {ph === 'picked_up' && <Ended text="Transaction ended" color="success" />}
          {ph === 'expired' && <Ended text="Transaction ended" color="danger" />}
          {ph === 'expired' && mine && (
            <button className="btn btn-outline-dark rounded-pill" onClick={refresh}>
              See what happens to my account
            </button>
          )}
        </div>
      </div>

      <ConfirmModal
        open={modal === 'claim'}
        loading={busy}
        color="success"
        title="Claim this listing?"
        message={`Pick it up before ${fmtTime(l.pickup_end)} and enter the vendor's pickup code. If you don't collect, your account may be restricted.`}
        confirmText="Claim it"
        cancelText="Keep as is"
        onConfirm={claim}
        onCancel={() => setModal(null)}
      />
      <ConfirmModal
        open={modal === 'cancel'}
        loading={busy}
        title="Cancel your claim?"
        message="The listing will open for others straight away."
        confirmText="Cancel claim"
        cancelText="Keep as is"
        onConfirm={cancel}
        onCancel={() => setModal(null)}
      />
    </div>
  )
}

function Ended({ text, color }) {
  return (
    <button className={`btn btn-${color} btn-lg rounded-pill pg-tiny py-3`} disabled>
      {text}
    </button>
  )
}

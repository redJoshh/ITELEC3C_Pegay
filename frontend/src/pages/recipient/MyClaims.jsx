import { useNavigate } from 'react-router-dom'
import { api } from '../../api/recipientApi'
import LoadingState from '../../components/ui/LoadingState'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import useUserLocation from '../../hooks/useUserLocation'
import { fmtCountdown, fmtDistance, haversine, ms, phase, walkMinutes } from '../../utils/format'

const badges = {
  claimed: { text: 'WAITING', color: 'warning' },
  picked_up: { text: 'PICKED UP', color: 'success' },
  expired: { text: 'NOBODY CAME', color: 'danger' },
}

const steps = [
  'Walk to the exact location. You can use the map for precise directions.',
  'Ask the vendor regarding the 4-digit pickup code on this listing.',
  'Collect before the pickup window closes.',
]

export default function MyClaims() {
  const navigate = useNavigate()
  const now = useNow()
  const { location } = useUserLocation()
  const { data, loading } = useLive(api.myClaims, 10)

  if (loading) return <LoadingState />

  const claims = (data || []).map((l) => ({ ...l, ph: phase(l, now) }))
  const waiting = claims.filter((l) => l.ph === 'claimed')
  const finished = claims.filter((l) => l.ph !== 'claimed')
  const pickedUp = claims.filter((l) => l.ph === 'picked_up')

  function claimCard(l) {
    const distance = haversine(location, l.vendor)
    const badge = badges[l.ph] || badges.expired
    return (
      <div key={l.listing_id} className="card listing-card p-3 mb-3" onClick={() => navigate(`/listings/${l.listing_id}`)}>
        <div className="d-flex align-items-start gap-3">
          <span className="vendor-letter">{l.vendor.vendor_name[0]}</span>
          <div className="flex-grow-1">
            <div className="d-flex justify-content-between align-items-center mb-1">
              <div className="fw-bold">{l.vendor.vendor_name}</div>
              <span className={`badge rounded-pill px-3 bg-${badge.color}-subtle text-${badge.color}-emphasis`}>{badge.text}</span>
            </div>
            <p className="small text-secondary mb-2">{l.food_description}</p>
            <div className="d-flex flex-wrap gap-2">
              <span className="chip">
                <i className="bi bi-person-walking me-1"></i>
                {walkMinutes(distance)} minutes, {fmtDistance(distance)}
              </span>
              <span className="chip">
                <i className="bi bi-geo-alt me-1"></i>
                {l.vendor.address}
              </span>
              {l.ph === 'claimed' && (
                <span className="chip">
                  <i className="bi bi-clock me-1"></i>
                  {fmtCountdown(ms(l.pickup_end) - now)} left
                </span>
              )}
            </div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div>
      <h1>My pickups</h1>
      <p className="text-secondary mb-4">Show the given code when you get there</p>

      <div className="row g-4 mb-4">
        <div className="col-lg-5">
          <div className="card p-4 h-100">
            <div className="pg-tiny mb-3">How to collect</div>
            {steps.map((step, i) => (
              <div key={step} className="d-flex align-items-start gap-3 small mb-2">
                <span className="pg-num">{i + 1}</span>
                <span>{step}</span>
              </div>
            ))}
          </div>
        </div>

        <div className="col-lg-7">
          <div className="card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
              <div className="pg-tiny mb-2">What if you can&apos;t collect?</div>
              <p className="small text-secondary mb-3">
                Failing to pick up claimed food or complete pending transactions will temporarily lock your account. You can
                resolve the issue directly with the vendor or wait out the brief suspension. Repeat violations lead to longer
                lockouts and can eventually cause a permanent ban.
              </p>
            </div>
            <div className="d-flex justify-content-between py-2 border-bottom small">
              <span className="text-secondary">Waiting</span>
              <span className="fw-bold">{waiting.length}</span>
            </div>
            <div className="d-flex justify-content-between pt-2 small">
              <span className="text-secondary">Already picked up</span>
              <span className="fw-bold">{pickedUp.length}</span>
            </div>
          </div>
        </div>
      </div>

      <div className="pg-tiny mb-2">Collect now</div>
      {waiting.length === 0 && <div className="card p-4 text-center text-secondary small mb-4">No active claims right now.</div>}
      <div className="mb-4">{waiting.map(claimCard)}</div>

      <div className="pg-tiny mb-2">Already picked up</div>
      {finished.length === 0 && <div className="card p-4 text-center text-secondary small">Your finished pickups will show up here.</div>}
      {finished.map(claimCard)}
    </div>
  )
}

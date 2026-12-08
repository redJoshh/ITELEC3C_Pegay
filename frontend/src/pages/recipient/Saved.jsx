import { useNavigate } from 'react-router-dom'
import { getFollows, toggleFollow } from '../../api/follows'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtCountdown, initials, ms } from '../../utils/format'

const steps = [
  'Go to Available Now and open a listing from a place you like.',
  'Next to the vendor name at the top, tap Save vendor.',
  'The vendor shows up here. Tap the bookmark again to remove it.',
]

export default function Saved() {
  const navigate = useNavigate()
  const toast = useToast()
  const now = useNow()
  const { data: follows, setData: setFollows } = useLive(getFollows, 15)

  if (!follows) return <LoadingState />

  const withFood = follows.filter((follow) => follow.listings.length > 0).length

  function unfollow(follow) {
    toggleFollow(follow.vendor.vendor_id)
      .then(getFollows)
      .then((fresh) => {
        setFollows(fresh)
        toast.success('Removed', `${follow.vendor.vendor_name} is no longer saved.`)
      })
  }

  return (
    <div>
      <h1>Saved vendors</h1>
      <p className="text-secondary mb-4">
        {follows.length} saved · {withFood} with food right now
      </p>

      <div className="row g-4 mb-4">
        <div className="col-lg-5">
          <div className="card p-4 h-100">
            <div className="pg-tiny mb-3">How to save a vendor</div>
            {steps.map((step, i) => (
              <div key={step} className="d-flex align-items-start gap-3 small mb-2">
                <span className="pg-num">{i + 1}</span>
                <span>{step}</span>
              </div>
            ))}
            <button className="btn btn-outline-dark rounded-pill align-self-start mt-2" onClick={() => navigate('/available')}>
              <i className="bi bi-geo-alt-fill me-2"></i>Find vendors near you
            </button>
          </div>
        </div>

        <div className="col-lg-7">
          <div className="card p-4 h-100">
            <div className="pg-tiny mb-2">Why save a vendor?</div>
            <p className="small text-secondary mb-3">
              Saved vendors are the places you like. When one of them posts food, you get an alert in the bell and their listing gets a
              bookmark in Available Now, so you can claim it before it&apos;s gone.
            </p>
            <div className="alert alert-warning d-flex align-items-center gap-2 small py-2">
              <i className="bi bi-info-circle-fill"></i>
              <span>
                <strong>Note:</strong> saving a vendor does not reserve food. You still need to claim it, and partners-only food stays
                locked until it opens to everyone.
              </span>
            </div>
            <div className="d-flex justify-content-between py-2 border-bottom small mt-auto">
              <span className="text-secondary">Saved vendors</span>
              <span className="fw-bold">{follows.length}</span>
            </div>
            <div className="d-flex justify-content-between pt-2 small">
              <span className="text-secondary">With food right now</span>
              <span className="fw-bold">{withFood}</span>
            </div>
          </div>
        </div>
      </div>

      <div className="pg-tiny mb-2">Your saved vendors</div>

      {follows.length === 0 && (
        <div className="card p-5 text-center text-secondary">
          <i className="bi bi-bookmark-heart fs-1 text-success"></i>
          <div className="fw-bold text-body mt-2">No saved vendors yet</div>
          <div className="small">Open a listing and tap Save vendor to follow a place you like.</div>
        </div>
      )}

      <div className="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        {follows.map((follow) => (
          <div className="col" key={follow.follow_id}>
            <div className="card p-4 h-100">
              <div className="d-flex align-items-start gap-3">
                <span className={`vendor-tile ${follow.listings.length ? 'pg-green' : 'bg-body-secondary text-secondary'}`}>
                  {initials(follow.vendor.vendor_name)}
                </span>
                <div className="flex-grow-1">
                  <div className="fw-bold">{follow.vendor.vendor_name}</div>
                  <div className="small text-secondary">{follow.vendor.address}</div>
                </div>
                <button className="btn btn-sm text-success" title="Remove from saved" onClick={() => unfollow(follow)}>
                  <i className="bi bi-bookmark-heart-fill fs-5"></i>
                </button>
              </div>

              <p className="small text-secondary my-3">{follow.vendor.description}</p>

              <div className="pg-tiny mb-2 mt-auto">Food ready now</div>
              {follow.listings.length === 0 && <div className="small text-secondary">Nothing posted right now.</div>}
              {follow.listings.map((listing) => (
                <button
                  key={listing.listing_id}
                  className="btn btn-light rounded-3 d-flex justify-content-between align-items-center text-start small mb-2"
                  onClick={() => navigate(`/listings/${listing.listing_id}`)}
                >
                  <span>{listing.food_name}</span>
                  <span className="chip">
                    <i className="bi bi-clock"></i> {fmtCountdown(ms(listing.pickup_end) - now)}
                  </span>
                </button>
              ))}
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}

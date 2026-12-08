import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { addListing, getVendor } from '../../api/vendor'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import CountUp from '../../components/vendor/CountUp'
import ListingPanel from '../../components/vendor/ListingPanel'
import PageHead from '../../components/vendor/PageHead'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtCountdown, ms, pickupText } from '../../utils/format'
import { audience, leftTone, listingStats, priorities } from '../../utils/vendor'
import AddListingForm from './AddListingForm'

const servings = (list) => list.reduce((total, l) => total + l.quantity, 0)

export default function VendorDashboard() {
  const navigate = useNavigate()
  const toast = useToast()
  const now = useNow()
  const { data, setData } = useLive(getVendor, 15)
  const [adding, setAdding] = useState(false)
  const [saving, setSaving] = useState(false)
  const [openId, setOpenId] = useState(null)

  if (!data) return <LoadingState />

  const live = data.listings.filter((l) => ['active', 'for_pickup'].includes(l.status))
  const waiting = data.claims.filter((claim) => claim.state === 'waiting')
  const opened = data.listings.find((l) => l.listing_id === openId)

  const rescued = data.meals.charity + data.meals.others
  const unclaimed = servings(data.listings.filter((l) => l.status === 'expired'))
  const finished = rescued + unclaimed
  const rate = finished ? Math.round((rescued / finished) * 100) : 0
  const parts = [
    { label: 'Charity partners', value: data.meals.charity, color: '#5fb336' },
    { label: 'Students and individuals', value: data.meals.others, color: '#ffbe45' },
    { label: 'Nobody came', value: unclaimed, color: '#d6d6d6' },
  ]

  const days = [6, 5, 4, 3, 2, 1, 0].map((ago) => {
    const day = new Date()
    day.setDate(day.getDate() - ago)
    const posted = data.listings.filter((l) => l.status !== 'cancelled' && new Date(l.created_at).toDateString() === day.toDateString())
    return {
      label: ago === 0 ? 'Today' : day.toLocaleDateString('en-US', { weekday: 'short' }),
      posted: servings(posted),
      rescued: servings(posted.filter((l) => l.status === 'claimed')),
    }
  })
  const most = Math.max(1, ...days.map((day) => day.posted))
  const week = servings(days.map((day) => ({ quantity: day.posted })))
  const weekRescued = servings(days.map((day) => ({ quantity: day.rescued })))

  function add(form) {
    setSaving(true)
    addListing(form)
      .then((fresh) => {
        setData(fresh)
        setAdding(false)
        toast.success('Listing posted', `${form.food_name} is now live.`)
      })
      .catch((err) => toast.error('Could not post', err.message))
      .finally(() => setSaving(false))
  }

  return (
    <div>
      <PageHead title={data.vendor.vendor_name} hint={data.vendor.address}>
        {data.vendor.is_verified && (
          <span className="chip align-self-center">
            <i className="bi bi-patch-check-fill text-success"></i> Verified vendor
          </span>
        )}
        <button className="btn btn-success rounded-pill px-4" onClick={() => setAdding(true)}>
          <i className="bi bi-plus-lg me-2"></i>Post surplus
        </button>
      </PageHead>

      {waiting.length > 0 && (
        <div className="alert alert-warning d-flex flex-wrap align-items-center gap-3 rounded-4 pg-pop">
          <i className="bi bi-bag-check-fill fs-3"></i>
          <div className="flex-grow-1">
            <div className="fw-bold">{waiting.length === 1 ? `${waiting[0].claimer} is coming to pick up food` : `${waiting.length} people are coming to pick up food`}</div>
            <div className="small">Accept them, then tell them the pickup code when they arrive.</div>
          </div>
          <button className="btn btn-dark rounded-pill px-4" onClick={() => navigate('/vendor/requests')}>
            Go to Pickups<i className="bi bi-arrow-right ms-2"></i>
          </button>
        </div>
      )}

      {waiting.length === 0 && live.length === 0 && (
        <div className="alert alert-success d-flex flex-wrap align-items-center gap-3 rounded-4">
          <i className="bi bi-basket2-fill fs-3"></i>
          <div className="flex-grow-1">
            <div className="fw-bold">Got leftover food today?</div>
            <div className="small">Post it in under a minute. Your charity partners see it first, then everyone nearby.</div>
          </div>
          <button className="btn btn-success rounded-pill px-4" onClick={() => setAdding(true)}>
            <i className="bi bi-plus-lg me-2"></i>Post surplus
          </button>
        </div>
      )}

      <div className="card p-4 mb-4">
        <div className="row g-4">
          <div className="col-lg-4">
            <div className="pg-tiny">Your impact</div>
            <div className="display-4 fw-bold text-success lh-1 mt-2">
              <CountUp value={rescued} />
            </div>
            <div className="fw-bold">servings kept out of the bin</div>
            <p className="small text-secondary">
              {finished ? `${rate}% of the food you posted reached someone.` : 'Post your first surplus and your impact shows up here.'}
            </p>
            <div className="row g-3">
              {listingStats(data.stats).map((stat) => (
                <div className="col-6" key={stat.label}>
                  <div className="fs-4 fw-bold lh-sm">{stat.value}</div>
                  <div className="small text-secondary">{stat.label}</div>
                </div>
              ))}
            </div>
          </div>

          <div className="col-lg-4 border-start-lg">
            <div className="pg-tiny mb-3">Where your food went</div>
            <div className="d-flex flex-wrap align-items-center justify-content-center gap-3">
              <div className="position-relative">
                <svg viewBox="0 0 42 42" className="pg-donut">
                  <circle cx="21" cy="21" r="15.915" fill="none" stroke="#f0f0f0" strokeWidth="5" />
                  {finished > 0 &&
                    parts.map((part, i) => {
                      const before = parts.slice(0, i).reduce((sum, item) => sum + item.value, 0)
                      const size = (part.value / finished) * 100
                      return (
                        <circle
                          key={part.label}
                          cx="21"
                          cy="21"
                          r="15.915"
                          fill="none"
                          stroke={part.color}
                          strokeWidth="5"
                          style={{ strokeDasharray: `${size} ${100 - size}`, strokeDashoffset: 25 - (before / finished) * 100, animationDelay: `${i * 0.25}s` }}
                        />
                      )
                    })}
                </svg>
                <div className="position-absolute top-50 start-50 translate-middle text-center lh-1">
                  <div className="fs-3 fw-bold">{rate}%</div>
                  <div className="small text-secondary">given away</div>
                </div>
              </div>
              <div className="small">
                {parts.map((part) => (
                  <div key={part.label} className="d-flex align-items-center gap-2 mb-2">
                    <span className="pg-dot" style={{ background: part.color }}></span>
                    <span className="flex-grow-1 me-3">{part.label}</span>
                    <span className="fw-bold">{part.value}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          <div className="col-lg-4 border-start-lg">
            <div className="pg-tiny mb-3">Servings posted this week</div>
            <div className="pg-bars d-flex align-items-end gap-2">
              {days.map((day, i) => (
                <div key={day.label} className="flex-fill h-100 d-flex flex-column justify-content-end align-items-center" title={`${day.label}: ${day.rescued} of ${day.posted} servings reached someone`}>
                  <div className="small fw-bold">{day.posted || ''}</div>
                  <div className="pg-bar bg-body-secondary d-flex flex-column justify-content-end overflow-hidden" style={{ height: `${(day.posted / most) * 75}%`, minHeight: 3, animationDelay: `${i * 0.06}s` }}>
                    <div className="pg-green" style={{ height: `${day.posted ? (day.rescued / day.posted) * 100 : 0}%` }}></div>
                  </div>
                  <div className="small text-secondary border-top w-100 text-center pt-1">{day.label}</div>
                </div>
              ))}
            </div>
            <div className="d-flex flex-wrap gap-3 small mt-2">
              <span><span className="pg-dot d-inline-block align-middle pg-green me-1"></span>Reached someone {weekRescued}</span>
              <span><span className="pg-dot d-inline-block align-middle bg-body-secondary me-1"></span>Not yet or unclaimed {week - weekRescued}</span>
            </div>
          </div>
        </div>
      </div>

      <div className="row g-4">
        <div className="col-lg-7">
          <div className="pg-spot p-3 p-lg-4">
          <div className="d-flex align-items-center gap-2 mb-3">
            <span className="pg-live"></span>
            <h2 className="h5 fw-bold text-success-emphasis m-0">Live right now</h2>
            <span className="badge rounded-pill pg-green">{live.length}</span>
            <span className="small text-secondary ms-auto d-none d-md-inline">Tap a card to see or cancel it</span>
          </div>

          {live.length === 0 && <div className="empty-box">Nothing is live right now. Food you post shows up here with a countdown.</div>}

          {live.map((l) => {
            const left = ms(l.pickup_end) - now
            const seen = audience(l, now)
            const passed = ((now - ms(l.pickup_start)) / (ms(l.pickup_end) - ms(l.pickup_start))) * 100
            return (
              <button key={l.listing_id} className="card pg-lift border-success w-100 text-start p-3 px-4 mb-2" onClick={() => setOpenId(l.listing_id)}>
                <div className="d-flex align-items-center gap-3 w-100 mb-2">
                  <div className="flex-grow-1">
                    <div className="fw-bold fs-5 lh-sm">{l.food_name}</div>
                    <div className="small text-secondary">
                      <i className={`bi bi-${seen.icon} text-success me-1`}></i>
                      {seen.text} · {l.quantity} servings
                    </div>
                  </div>
                  <div className="text-end">
                    <div className={`fs-4 fw-bold lh-1 ${left < 20 * 60000 ? 'text-danger' : 'text-success'}`}>{fmtCountdown(left)}</div>
                    <div className="small text-secondary">left to pick up</div>
                  </div>
                </div>
                <div className="pg-track w-100">
                  <div style={{ width: `${Math.min(100, passed)}%` }}></div>
                </div>
              </button>
            )
          })}
          </div>
        </div>

        <div className="col-lg-5 d-flex flex-column gap-4">
          <div>
            <div className="pg-tiny mb-2">Coming to pick up</div>
            {waiting.length === 0 && <div className="empty-box">No one is on the way yet.</div>}
            {waiting.map((claim) => (
              <button key={claim.claim_id} className="card pg-lift w-100 text-start p-3 px-4 mb-2" onClick={() => navigate('/vendor/requests')}>
                <div className="d-flex align-items-center gap-2 w-100">
                  <div className="flex-grow-1">
                    <div className="fw-bold">{claim.claimer}</div>
                    <div className="small text-secondary">
                      {claim.food_name} · {priorities[claim.priority].hint}
                    </div>
                  </div>
                  <span className={`chip chip-${leftTone(ms(claim.pickup_end) - now)}`}>
                    <i className="bi bi-clock"></i> {fmtCountdown(ms(claim.pickup_end) - now)}
                  </span>
                  <i className="bi bi-chevron-right text-secondary"></i>
                </div>
              </button>
            ))}
          </div>

          <div>
            <div className="d-flex justify-content-between align-items-center mb-2">
              <span className="pg-tiny">Charity partners</span>
              <button className="btn btn-link btn-sm text-success fw-bold text-decoration-none p-0" onClick={() => navigate('/vendor/partners')}>
                Manage<i className="bi bi-arrow-right ms-1"></i>
              </button>
            </div>
            {data.requests.length > 0 && (
              <button className="card border-warning pg-lift w-100 text-start p-3 px-4 mb-2" onClick={() => navigate('/vendor/partners')}>
                <div className="d-flex align-items-center gap-2 w-100">
                  <div className="flex-grow-1">
                    <div className="fw-bold">{data.requests.length === 1 ? `${data.requests[0].charity_name} wants to be your partner` : `${data.requests.length} charities want to be your partner`}</div>
                    <div className="small text-secondary">Approve or decline the request</div>
                  </div>
                  <i className="bi bi-chevron-right text-secondary"></i>
                </div>
              </button>
            )}
            {data.partners.length === 0 && <div className="empty-box">No charity is linked with you yet. Link one in Partners so they get your food first.</div>}
            {data.partners.map((partner) => (
              <div key={partner.charity_id} className="card p-3 px-4 mb-2">
                <div className="fw-bold">
                  {partner.charity_name}
                  {partner.is_verified && <i className="bi bi-patch-check-fill text-success ms-2"></i>}
                </div>
                <div className="small text-secondary">
                  {partner.priority_order === 1 ? 'First in line' : `#${partner.priority_order} in line`} · {partner.donations} pickups · Regular pickup: {pickupText(partner)}
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>

      {opened && <ListingPanel l={opened} now={now} onClose={() => setOpenId(null)} onChanged={setData} />}

      {adding && <AddListingForm saving={saving} onCancel={() => setAdding(false)} onDone={add} />}
    </div>
  )
}

import { useState } from 'react'
import { acceptClaim, confirmPickup, declineClaim, getVendor } from '../../api/vendor'
import Avatar from '../../components/ui/Avatar'
import ConfirmModal from '../../components/ui/ConfirmModal'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import PageHead from '../../components/vendor/PageHead'
import Pills from '../../components/vendor/Pills'
import StatRow from '../../components/vendor/StatRow'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtAgo, fmtCountdown, ms } from '../../utils/format'
import { leftTone, priorities, roleLabel } from '../../utils/vendor'

const steps = [
  'Someone claims your food. Press Accept to hold it for them.',
  'When they arrive, tell them the 4-digit code. They type it in their app.',
  'No phone with them? Press Picked up and you finish it yourself.',
]

export default function SurplusRequest() {
  const toast = useToast()
  const now = useNow()
  const { data, setData } = useLive(getVendor, 10)
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState('all')
  const [declining, setDeclining] = useState(null)

  if (!data) return <LoadingState />

  const waiting = data.claims.filter((claim) => claim.state === 'waiting')
  const count = (priority) => waiting.filter((claim) => claim.priority === priority).length
  const pills = [['all', 'All', waiting.length], ['high', 'Partners', count('high')], ['med', 'Charities', count('med')], ['low', 'Individuals', count('low')]]
  const rows = waiting
    .filter((claim) => filter === 'all' || claim.priority === filter)
    .filter((claim) => `${claim.claimer} ${claim.food_name}`.toLowerCase().includes(search.toLowerCase()))
    .sort((a, b) => ms(a.pickup_end) - ms(b.pickup_end))

  function run(action, claim, title, message) {
    action(claim.claim_id)
      .then((fresh) => {
        setData(fresh)
        toast.success(title, message)
      })
      .catch((err) => toast.error('Could not update', err.message))
      .finally(() => setDeclining(null))
  }

  return (
    <div>
      <PageHead title="Pickups" hint="People coming to collect your food. The one with the least time left is on top." search={search} onSearch={setSearch} placeholder="Search a name or food..." />

      <StatRow
        items={[
          { icon: 'bag-check-fill', label: 'Coming to pick up', value: waiting.length },
          { icon: 'heart-fill', label: 'Your partners', value: count('high') },
          { icon: 'people-fill', label: 'Other charities', value: count('med') },
          { icon: 'person-fill', label: 'Students and individuals', value: count('low') },
        ]}
      />

      <div className="row g-4">
        <div className="col-lg-8">
          <div className="mb-3">
            <Pills options={pills} value={filter} onChange={setFilter} />
          </div>

          {rows.length === 0 && <div className="empty-box">{waiting.length === 0 ? 'No one is coming right now. When someone claims your food, they show up here.' : 'Nobody matches. Try another filter or search.'}</div>}

          {rows.map((claim) => {
            const left = ms(claim.pickup_end) - now
            const priority = priorities[claim.priority]
            return (
              <div key={claim.claim_id} className="card pg-lift p-3 px-4 mb-3" style={{ borderLeft: `5px solid ${priority.color}` }}>
                <div className="d-flex flex-wrap align-items-center gap-3">
                  <Avatar name={claim.claimer} size={46} />
                  <div className="flex-grow-1">
                    <div className="fw-bold fs-5 lh-sm">
                      {claim.claimer}
                      {claim.is_verified && <i className="bi bi-patch-check-fill text-success fs-6 ms-2" title="Verified account"></i>}
                    </div>
                    <div className="small text-secondary">
                      {roleLabel[claim.role]} · {claim.area || claim.phone_number}
                    </div>
                  </div>
                  <span className={`badge rounded-pill px-3 ${priority.badge}`} title={priority.hint}>{priority.label}</span>
                  {!claim.accepted && (
                    <div className="d-flex gap-2">
                      <button className="btn btn-outline-danger rounded-pill px-3" onClick={() => setDeclining(claim)}>
                        Decline
                      </button>
                      <button className="btn btn-success rounded-pill px-4" onClick={() => run(acceptClaim, claim, 'Accepted', `Tell the pickup code to ${claim.claimer} when they arrive.`)}>
                        <i className="bi bi-check-lg me-2"></i>Accept
                      </button>
                    </div>
                  )}
                </div>

                <div className="d-flex flex-wrap gap-2 mt-3">
                  <span className="chip">
                    <i className="bi bi-basket2"></i> {claim.food_name} · {claim.quantity} servings
                  </span>
                  <span className={`chip chip-${leftTone(left)}`}>
                    <i className="bi bi-clock"></i> {fmtCountdown(left)} left to collect
                  </span>
                  <span className="chip">Claimed {fmtAgo(claim.claimed_at, now)}</span>
                  <a className="chip text-decoration-none" href={`tel:${claim.phone_number}`}>
                    <i className="bi bi-telephone"></i> Call {claim.phone_number}
                  </a>
                </div>

                {!claim.accepted && <div className="small text-secondary mt-3">Step 1 of 2 · Accept to hold the food for them, or decline to give it to someone else.</div>}

                {claim.accepted && (
                  <div className="d-flex flex-wrap align-items-center gap-3 bg-success-subtle rounded-4 p-3 mt-3 pg-pop">
                    <div className="flex-grow-1">
                      <div className="pg-tiny text-success-emphasis">Step 2 of 2 · Pickup code</div>
                      <div className="small">Tell this code to {claim.claimer} when they arrive.</div>
                    </div>
                    <div className="d-flex gap-1">
                      {claim.pickup_code.split('').map((digit, i) => (
                        <span key={i} className="pg-digit">{digit}</span>
                      ))}
                    </div>
                    <button className="btn btn-success rounded-pill" onClick={() => run(confirmPickup, claim, 'Picked up', `${claim.food_name} went to ${claim.claimer}.`)}>
                      <i className="bi bi-check-lg me-2"></i>Picked up
                    </button>
                    <button className="btn btn-link btn-sm text-danger p-0" onClick={() => setDeclining(claim)}>
                      Decline
                    </button>
                  </div>
                )}
              </div>
            )
          })}
        </div>

        <div className="col-lg-4 d-flex flex-column gap-4">
          <div className="card p-4">
            <div className="pg-tiny mb-3">How pickup works</div>
            {steps.map((step, i) => (
              <div key={step} className="d-flex align-items-start gap-3 small mb-2">
                <span className="pg-num">{i + 1}</span>
                <span>{step}</span>
              </div>
            ))}
          </div>

          <div className="card p-4">
            <div className="pg-tiny mb-3">Who is who</div>
            {Object.values(priorities).map((priority) => (
              <div key={priority.label} className="d-flex align-items-center gap-3 small mb-2">
                <span className={`badge rounded-pill ${priority.badge}`} style={{ width: 84 }}>{priority.label}</span>
                <span>{priority.hint}</span>
              </div>
            ))}
            <p className="small text-secondary mb-0 mt-2">
              If a claimer never shows up before the window closes, their account gets restricted and the claim is marked Did not come.
            </p>
          </div>
        </div>
      </div>

      <ConfirmModal
        open={Boolean(declining)}
        title={`Decline ${declining?.claimer}?`}
        message="Their claim is removed and the food goes back to the feed for someone else."
        confirmText="Yes, decline"
        cancelText="Keep them"
        onConfirm={() => run(declineClaim, declining, 'Declined', 'The food is open for someone else again.')}
        onCancel={() => setDeclining(null)}
      />
    </div>
  )
}

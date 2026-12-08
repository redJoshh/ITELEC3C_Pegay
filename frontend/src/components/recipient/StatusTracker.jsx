import { fmtCountdown, fmtTime, ms } from '../../utils/format'

export default function StatusTracker({ l, ph, now }) {
  const failed = ph === 'expired'
  const currentStep = { partners_only: 0, open: 1, claimed: 2, picked_up: 3, expired: 3 }[ph]

  let holder = 'waiting'
  if (l.claim?.is_mine) holder = 'held by you'
  else if (l.claim) holder = `held by ${l.claim.full_name}`

  const steps = [
    { label: 'Partners only', sub: `until ${fmtTime(l.priority_ends_at)}`, icon: 'lock-fill' },
    { label: 'Anyone can claim', sub: `from ${fmtTime(l.priority_ends_at)}`, icon: 'globe2' },
    { label: 'Someone claims it', sub: holder, icon: 'person-walking' },
    { label: failed ? 'Nobody came' : 'Picked up', sub: `by ${fmtTime(l.pickup_end)}`, icon: failed ? 'x-lg' : 'check-lg' },
  ]

  return (
    <ol className={`tracker ${failed ? 'tracker-failed' : ''}`}>
      {steps.map((step, i) => {
        const done = i < currentStep || ph === 'picked_up'
        const current = i === currentStep && ph !== 'picked_up'
        return (
          <li key={step.label} className={`step ${done ? 'done' : ''} ${current ? 'current' : ''}`}>
            <span className="step-dot"><i className={`bi bi-${step.icon}`}></i></span>
            <span className="step-label">{step.label}</span>
            <span className="step-sub">{step.sub}</span>
            {i === 2 && ph === 'claimed' && (
              <span className="badge rounded-pill text-bg-success"><i className="bi bi-clock me-1"></i>{fmtCountdown(ms(l.pickup_end) - now)}</span>
            )}
          </li>
        )
      })}
    </ol>
  )
}

import { useEffect, useState } from 'react'
import logo from '../assets/pegay-logo.png'
import { useAuth } from '../auth/auth-context'
import useNow from '../hooks/useNow'

export default function RestrictedAccount() {
  const { user, refresh, logout } = useAuth()
  const now = useNow()
  const [showPhone, setShowPhone] = useState(false)
  const { reason, until: restrictedUntil, strikes, max_strikes, claim } = user.restriction

  useEffect(() => {
    if (restrictedUntil && new Date(restrictedUntil) <= now) refresh()
  }, [restrictedUntil, now, refresh])

  function contact() {
    setShowPhone(true)
    document.getElementById('caused').scrollIntoView({ behavior: 'smooth', block: 'center' })
  }

  const permanent = !restrictedUntil
  const secondsLeft = permanent ? 0 : Math.max(0, Math.floor((new Date(restrictedUntil) - now) / 1000))
  const hours = Math.floor(secondsLeft / 3600)
  const minutes = Math.floor((secondsLeft % 3600) / 60)
  const seconds = secondsLeft % 60

  const reasonText = reason === 'no_code' ? 'You did not enter the pickup code from the vendor.' : 'You claimed food but did not pick it up.'
  const dateText = (date) => new Date(date).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' })

  const tips = [
    { icon: 'telephone-fill', title: 'Talk to the vendor', text: 'They can excuse the missed pickup from their side, which unlocks you.' },
    { icon: 'hourglass-split', title: 'Wait it out', text: 'Your account unlocks by itself when the timer ends.' },
    { icon: 'key-fill', title: 'Next time, enter the code', text: 'Always submit the 4-digit pickup code after you collect.' },
  ]

  return (
    <div className="min-vh-100 d-flex align-items-center py-4">
      <div className="container pg-enter" style={{ maxWidth: 760 }}>
        <div className="d-flex align-items-center justify-content-center gap-2 mb-4">
          <img src={logo} alt="Pegay" height="48" />
          <div className="lh-1">
            <div className="fs-4 fw-bold">PEGAY</div>
            <div className="pg-tiny mt-1">Sampaloc • Manila</div>
          </div>
        </div>

        <div className="card text-center p-4 p-md-5 mb-3 border-danger">
          <i className="bi bi-lock-fill display-4 text-danger d-inline-block pg-shake"></i>
          <h1 className="mt-2">
            {permanent ? 'Your account is permanently banned' : 'Your account is temporarily restricted'}
          </h1>
          <p className="text-secondary">{reasonText} You can&apos;t claim listings until the restriction ends.</p>

          {permanent ? (
            <p className="small text-secondary mb-0">Contact Pegay support if you think this is a mistake.</p>
          ) : (
            <div className="display-5 fw-bold text-danger">
              {hours}h {minutes}m {seconds}s
              <div className="fs-6 fw-normal text-secondary mt-2">
                Restricted until <strong>{dateText(restrictedUntil)}</strong>
              </div>
            </div>
          )}
        </div>

        <div className="row g-3 mb-3">
          {claim && (
            <div className="col-md-6">
              <div id="caused" className="card p-4 h-100">
                <div className="pg-tiny mb-2">The claim that caused this</div>
                <div className="fw-bold">{claim.vendor_name}</div>
                <div className="small text-secondary">{claim.food_name}</div>
                <div className="small text-secondary">Claimed {dateText(claim.claimed_at)}</div>
                {showPhone && (
                  <div className="alert alert-success d-flex align-items-center gap-3 mb-0 mt-3 pg-pop">
                    <i className="bi bi-telephone-fill fs-4"></i>
                    <div>
                      <div className="small">Call or text {claim.vendor_name}</div>
                      <a className="fs-5 fw-bold text-success-emphasis" href={`tel:${claim.phone}`}>{claim.phone}</a>
                    </div>
                  </div>
                )}
              </div>
            </div>
          )}

          <div className="col-md-6">
            <div className="card p-4 h-100">
              <div className="pg-tiny mb-2">Violations</div>
              <div className="d-flex align-items-center gap-2 mb-2">
                {[1, 2, 3].map((n) => (
                  <i key={n} className={`bi fs-4 ${n <= strikes ? 'bi-x-circle-fill text-danger' : 'bi-circle text-secondary'}`}></i>
                ))}
                <span className="fw-bold ms-1">
                  {strikes} of {max_strikes}
                </span>
              </div>
              <div className="small text-secondary">Three violations end in a permanent ban.</div>
            </div>
          </div>
        </div>

        {!permanent && (
          <div className="card p-4 mb-4">
            <div className="pg-tiny mb-3">What you can do</div>
            <div className="row g-3">
              {tips.map((tip) => (
                <div className="col-md-4 d-flex gap-3" key={tip.title}>
                  <i className={`bi bi-${tip.icon} fs-4 text-success`}></i>
                  <div>
                    <div className="small fw-bold">{tip.title}</div>
                    <div className="small text-secondary">{tip.text}</div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

        <div className="d-flex justify-content-center gap-2">
          {!permanent && claim && (
            <button className="btn btn-success rounded-pill" onClick={contact}>
              <i className="bi bi-telephone-fill me-2"></i>Contact {claim.vendor_name}
            </button>
          )}
          <button className="btn btn-outline-dark rounded-pill" onClick={logout}>
            <i className="bi bi-box-arrow-right me-2"></i>Log out
          </button>
        </div>
      </div>
    </div>
  )
}

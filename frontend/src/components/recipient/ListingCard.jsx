import { fmtAgo, fmtCountdown, fmtDistance, initials, ms, walkMinutes } from '../../utils/format'

const tags = {
  ENDING: { text: 'ENDING', icon: 'alarm', badge: 'bg-danger-subtle text-danger-emphasis', tone: 'red' },
  OPEN: { text: 'OPEN', icon: 'globe2', badge: 'bg-success-subtle text-success-emphasis', tone: 'green' },
  PARTNERS: { text: 'PARTNERS ONLY', icon: 'lock', badge: 'bg-warning-subtle text-warning-emphasis', tone: 'orange' },
}

export default function ListingCard({ l, now, onOpen, tag = 'OPEN' }) {
  if (tag === 'LOCKED') {
    return (
      <div className="col">
        <div className="card h-100 p-3" style={{ borderLeft: '5px solid #ffbe45' }} title="Only linked charities can see the details right now">
          <div className="d-flex gap-3">
            <span className="vendor-tile bg-body-secondary text-secondary">
              <i className="bi bi-lock-fill"></i>
            </span>
            <div className="flex-grow-1">
              <div className="d-flex align-items-start gap-2">
                <strong className="flex-grow-1">{l.food_name}</strong>
                <span className="badge rounded-pill text-nowrap bg-secondary-subtle text-secondary-emphasis">
                  <i className="bi bi-lock-fill me-1"></i>LOCKED
                </span>
              </div>
              <p className="small text-secondary my-2">Vendor and location are hidden until it opens to everyone.</p>
              <div className="d-flex flex-wrap gap-2">
                <span className="chip chip-orange">
                  <i className="bi bi-unlock"></i> Opens to everyone in {fmtCountdown(ms(l.priority_ends_at) - now)}
                </span>
                <span className="chip">Posted {fmtAgo(l.created_at, now)}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    )
  }

  const style = tags[tag]

  return (
    <div className="col">
      <button className={`card listing-card listing-${style.tone} w-100 h-100 text-start p-3`} onClick={() => onOpen(l)}>
        <div className="d-flex gap-3 w-100">
          <span className={`vendor-tile pg-${style.tone}`}>{initials(l.vendor.vendor_name)}</span>
          <div className="flex-grow-1">
            <div className="d-flex align-items-start gap-2">
              <strong className="flex-grow-1">
                {l.vendor.vendor_name}
                {l.is_followed && <i className="bi bi-bookmark-heart-fill text-success ms-2" title="Saved vendor"></i>}
              </strong>
              <span className={`badge rounded-pill text-nowrap ${style.badge}`}>
                <i className={`bi bi-${style.icon} me-1`}></i>
                {style.text}
              </span>
            </div>
            <p className="small text-secondary my-2">{l.food_description}</p>
            <div className="d-flex flex-wrap gap-2">
              <span className="chip chip-green">
                <i className="bi bi-person-walking"></i> {walkMinutes(l.distance)} minutes, {fmtDistance(l.distance)}
              </span>
              <span className={`chip chip-${style.tone}`}>
                <i className="bi bi-clock"></i> Closes in {fmtCountdown(ms(l.pickup_end) - now)}
              </span>
              <span className="chip">Posted {fmtAgo(l.created_at, now)}</span>
            </div>
          </div>
        </div>
      </button>
    </div>
  )
}

import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { api } from '../../api/recipientApi'
import ListingCard from '../../components/recipient/ListingCard'
import ListingsMap from '../../components/recipient/ListingsMap'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import useUserLocation from '../../hooks/useUserLocation'
import { fmtCountdown, fmtDistance, haversine, ms, phase, walkMinutes } from '../../utils/format'

const twentyMinutes = 20 * 60 * 1000
const sorts = ['Nearest', 'Closing Soonest']

export default function AvailableNow() {
  const navigate = useNavigate()
  const now = useNow()
  const toast = useToast()
  const { location, status, locate, reset } = useUserLocation()
  const { data, loading, error } = useLive(api.listings, 10)
  const [center, setCenter] = useState(null)
  const [search, setSearch] = useState('')
  const [sort, setSort] = useState('Nearest')

  if (loading) return <LoadingState />
  if (error) return <Empty text={error.status === 403 ? error.message : "Couldn't load listings. Check your connection and try again."} />


  let items = data.map((l) => ({ ...l, ph: phase(l, now), distance: l.vendor ? haversine(location, l.vendor) : Infinity }))
  items = items.filter((l) => l.ph === 'open' || l.ph === 'partners_only')
  items = items.filter((l) =>
    [l.food_name, l.food_description, l.vendor?.vendor_name].join(' ').toLowerCase().includes(search.trim().toLowerCase()),
  )

  if (sort === 'Closing Soonest') items.sort((a, b) => ms(a.pickup_end) - ms(b.pickup_end))
  else items.sort((a, b) => a.distance - b.distance)

  const partners = items.filter((l) => l.ph === 'partners_only')
  const open = items.filter((l) => l.ph === 'open')
  const expiring = open.filter((l) => ms(l.pickup_end) - now < twentyMinutes)
  const regular = open.filter((l) => ms(l.pickup_end) - now >= twentyMinutes)

  const soonest = open.length ? Math.min(...open.map((l) => ms(l.pickup_end))) - now : null
  const nearest = open.length ? Math.min(...open.map((l) => l.distance)) : null
  const openListing = (l) => navigate(`/listings/${l.listing_id}`)

  function findMe() {
    if (status === 'on') {
      setCenter(reset())
      toast.success('Back to UST', 'Distances are measured from the Frassati Building again.')
      return
    }
    locate().then(({ spot, error }) => {
      if (error) return toast.error('Could not get your location', error)
      setCenter(spot)
      toast.success('Using your location', 'Distances now follow you as you walk.')
    })
  }

  return (
    <div>
      <div className="row g-3 align-items-center mb-4">
        <div className="col-lg-auto">
          <h1>Food Available Now</h1>
          <p className="text-secondary mb-0">{open.length} places sharing food near you</p>
        </div>
        <div className="col-lg position-relative">
          <i className="bi bi-search search-icon"></i>
          <input
            className="form-control rounded-pill py-2 ps-5"
            type="search"
            placeholder="Search for food or vendor"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        <div className="col-lg-auto d-flex flex-wrap gap-2">
          {sorts.map((s) => (
            <button
              key={s}
              className={`btn rounded-pill ${sort === s ? 'btn-success' : 'btn-outline-dark'}`}
              onClick={() => setSort(s)}
            >
              {s}
            </button>
          ))}
          <button className={`btn rounded-pill ${status === 'on' ? 'btn-outline-success' : 'btn-outline-dark'}`} onClick={findMe} disabled={status === 'asking'}>
            {status === 'asking' ? <span className="spinner-border spinner-border-sm me-2"></span> : <i className="bi bi-crosshair me-2"></i>}
            {status === 'on' ? 'Using my location' : status === 'asking' ? 'Finding you...' : 'Use my location'}
          </button>
        </div>
      </div>

      <div className="row g-3 mb-4">
        <Stat icon="shop" value={open.length} label="Places sharing food" tone="green" />
        <Stat icon="hourglass-split" value={soonest === null ? '--:--' : fmtCountdown(soonest)} label="Soonest one ends in" tone="red" />
        <Stat icon="geo-alt" value={nearest === null ? '--' : fmtDistance(nearest)} label="Distance to the nearest" tone="orange" />
        <Stat icon="person-walking" value={nearest === null ? '--' : `${walkMinutes(nearest)} minutes`} label="Walk to the closest" tone="yellow" />
      </div>

      <div className="row g-4">
        <div className="col-lg-7 d-flex flex-column gap-4">
          {partners.length > 0 && (
            <Section icon="lock" color="warning" title="Partners only" count={partners.length} hint="Linked charities claim first, then it opens to everyone">
              {partners.map((l) => (
                <ListingCard key={l.listing_id} l={l} now={now} onOpen={openListing} tag={l.is_locked ? 'LOCKED' : 'PARTNERS'} />
              ))}
            </Section>
          )}

          <Section icon="alarm" color="danger" title="Expiring Soon" count={expiring.length} hint="Less than 20 minutes left">
            {expiring.length === 0 && <Empty text="Nothing is about to close." />}
            {expiring.map((l) => (
              <ListingCard key={l.listing_id} l={l} now={now} onOpen={openListing} tag="ENDING" />
            ))}
          </Section>

          <Section icon="globe2" color="success" title="Anyone can claim" count={regular.length} hint="Free to take, if you get there in time">
            {regular.length === 0 && <Empty text="No listings match. Try clearing your search." />}
            {regular.map((l) => (
              <ListingCard key={l.listing_id} l={l} now={now} onOpen={openListing} />
            ))}
          </Section>
        </div>

        <div className="col-lg-5">
          <div className="col-map">
            <ListingsMap listings={open} user={location} now={now} onPinClick={openListing} flyTo={center} height="calc(100vh - 130px)" />
          </div>
        </div>
      </div>
    </div>
  )
}

function Stat({ icon, value, label, tone }) {
  return (
    <div className="col-6 col-md-3">
      <div className={`card h-100 card-body position-relative stat-card stat-${tone}`}>
        <span className="stat-icon">
          <i className={`bi bi-${icon}`}></i>
        </span>
        <div className="fs-3 fw-bold lh-sm">{value}</div>
        <div className="small text-secondary fw-semibold">{label}</div>
      </div>
    </div>
  )
}

function Section({ icon, color, title, count, hint, children }) {
  return (
    <section className={`section-${color}`}>
      <div className="d-flex align-items-center gap-3 mb-3">
        <span className={`section-icon bg-${color}-subtle text-${color}`}>
          <i className={`bi bi-${icon}`}></i>
        </span>
        <h2 className="h5 fw-bold mb-0">{title}</h2>
        <span className={`count-circle bg-${color} text-white border-0`}>{count}</span>
        <span className="small text-secondary">{hint}</span>
      </div>
      <div className="row row-cols-1 row-cols-md-2 g-3">
        {children}
      </div>
    </section>
  )
}

function Empty({ text }) {
  return (
    <div className="col-12 w-100">
      <div className="empty-box"><i className="bi bi-inbox me-2"></i>{text}</div>
    </div>
  )
}

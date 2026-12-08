import { useState } from 'react'
import { addListing, cancelListings, getVendor } from '../../api/vendor'
import ConfirmModal from '../../components/ui/ConfirmModal'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import ListingPanel from '../../components/vendor/ListingPanel'
import PageHead from '../../components/vendor/PageHead'
import Pills from '../../components/vendor/Pills'
import When from '../../components/vendor/When'
import StatRow from '../../components/vendor/StatRow'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { audience, listingStats, listingStatus } from '../../utils/vendor'
import AddListingForm from './AddListingForm'

const filters = ['all', 'active', 'for_pickup', 'claimed', 'cancelled', 'expired']

export default function SurplusListing() {
  const toast = useToast()
  const now = useNow()
  const { data, setData } = useLive(getVendor, 15)
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState('all')
  const [selected, setSelected] = useState([])
  const [openId, setOpenId] = useState(null)
  const [adding, setAdding] = useState(false)
  const [saving, setSaving] = useState(false)
  const [cancelling, setCancelling] = useState(null)

  if (!data) return <LoadingState />

  const pills = filters.map((key) => [key, key === 'all' ? 'All' : listingStatus[key].label, data.listings.filter((l) => key === 'all' || l.status === key).length])
  const rows = data.listings
    .filter((l) => filter === 'all' || l.status === filter)
    .filter((l) => `${l.food_name} ${l.food_description}`.toLowerCase().includes(search.toLowerCase()))
  const open = rows.filter((l) => ['active', 'for_pickup'].includes(l.status)).map((l) => l.listing_id)
  const picked = selected.filter((id) => open.includes(id))
  const opened = data.listings.find((l) => l.listing_id === openId)

  function toggle(id) {
    setSelected(selected.includes(id) ? selected.filter((item) => item !== id) : [...selected, id])
  }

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

  function cancel() {
    cancelListings(cancelling).then((fresh) => {
      setData(fresh)
      setSelected([])
      toast.success('Cancelled', `${cancelling.length} listing(s) were taken down.`)
      setCancelling(null)
    })
  }

  return (
    <div>
      <PageHead title="My Food" hint="Everything you posted. Tap a row to see who is getting it or to cancel it." search={search} onSearch={setSearch} placeholder="Search your food..." />

      <StatRow items={listingStats(data.stats)} />

      <div className="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <Pills options={pills} value={filter} onChange={setFilter} />
        <div className="d-flex flex-wrap gap-2">
          {picked.length > 0 && (
            <button className="btn btn-danger rounded-pill px-3 pg-pop" onClick={() => setCancelling(picked)}>
              <i className="bi bi-x-lg me-2"></i>Cancel {picked.length} selected
            </button>
          )}
          <button className="btn btn-success rounded-pill px-4" onClick={() => setAdding(true)}>
            <i className="bi bi-plus-lg me-2"></i>Post surplus
          </button>
        </div>
      </div>

      <div className="card overflow-hidden">
        <div>
          <table className="table table-hover align-middle mb-0 pg-table">
            <thead>
              <tr>
                <th>
                  {open.length > 0 && (
                    <input type="checkbox" className="form-check-input" title="Select every live listing" checked={picked.length === open.length} onChange={() => setSelected(picked.length === open.length ? [] : open)} />
                  )}
                </th>
                <th className="d-none d-md-table-cell">ID</th>
                <th>Food</th>
                <th className="text-center">Servings</th>
                <th className="d-none d-lg-table-cell">Pickup from</th>
                <th>Pickup until</th>
                <th className="d-none d-md-table-cell">Right now</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody key={filter}>
              {rows.length === 0 && (
                <tr>
                  <td colSpan="8" className="text-secondary text-center py-4">
                    {data.listings.length === 0 ? 'You have not posted any food yet. Press Post surplus to start.' : 'Nothing matches. Try another filter or search.'}
                  </td>
                </tr>
              )}
              {rows.map((l) => {
                const seen = audience(l, now)
                return (
                  <tr key={l.listing_id} onClick={() => setOpenId(l.listing_id)}>
                    <td onClick={(e) => e.stopPropagation()}>
                      {open.includes(l.listing_id) && (
                        <input type="checkbox" className="form-check-input" title="Select to cancel" checked={selected.includes(l.listing_id)} onChange={() => toggle(l.listing_id)} />
                      )}
                    </td>
                    <td className="text-secondary d-none d-md-table-cell">#{l.listing_id}</td>
                    <td className="pg-wide">
                      <div className="fw-bold">{l.food_name}</div>
                      <div className="small text-secondary">{l.food_description}</div>
                    </td>
                    <td className="text-center">{l.quantity}</td>
                    <td className="d-none d-lg-table-cell"><When date={l.pickup_start} /></td>
                    <td><When date={l.pickup_end} /></td>
                    <td className="d-none d-md-table-cell">
                      <span className={`chip chip-${seen.tone}`}>
                        <i className={`bi bi-${seen.icon}`}></i> {seen.text}
                      </span>
                    </td>
                    <td>
                      <span className={`badge rounded-pill ${listingStatus[l.status].badge}`}>{listingStatus[l.status].label}</span>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      </div>

      {opened && <ListingPanel l={opened} now={now} onClose={() => setOpenId(null)} onChanged={setData} />}

      {adding && <AddListingForm saving={saving} onCancel={() => setAdding(false)} onDone={add} />}

      <ConfirmModal
        open={Boolean(cancelling)}
        title={`Cancel ${cancelling?.length} listing(s)?`}
        message="They disappear from the feed, and anyone who claimed them loses the claim."
        confirmText="Yes, cancel"
        cancelText="Keep them"
        onConfirm={cancel}
        onCancel={() => setCancelling(null)}
      />
    </div>
  )
}

import { useState } from 'react'
import { excuseNoShow, getVendor } from '../../api/vendor'
import Avatar from '../../components/ui/Avatar'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import ListingPanel from '../../components/vendor/ListingPanel'
import PageHead from '../../components/vendor/PageHead'
import Pills from '../../components/vendor/Pills'
import When from '../../components/vendor/When'
import StatRow from '../../components/vendor/StatRow'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { claimState, listingStats, roleLabel } from '../../utils/vendor'

export default function ClaimHistory() {
  const now = useNow()
  const toast = useToast()
  const { data, setData } = useLive(getVendor, 15)
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState('all')
  const [openId, setOpenId] = useState(null)

  if (!data) return <LoadingState />

  const charity = data.claims.filter((claim) => claim.role === 'charity').length
  const pills = [['all', 'All', data.claims.length], ['charity', 'Charities', charity], ['others', 'Individuals', data.claims.length - charity]]
  const rows = data.claims
    .filter((claim) => filter === 'all' || (filter === 'charity') === (claim.role === 'charity'))
    .filter((claim) => `${claim.claimer} ${claim.food_name}`.toLowerCase().includes(search.toLowerCase()))

  const meals = data.meals.charity + data.meals.others
  const share = meals ? Math.round((data.meals.charity / meals) * 100) : 0
  const opened = data.listings.find((l) => l.listing_id === openId)

  function excuse(claim) {
    excuseNoShow(claim.claim_id).then(
      (fresh) => {
        setData(fresh)
        toast.success('Excused', `${claim.claimer} no longer has a strike for this.`)
      },
      (err) => toast.error('Could not update', err.message),
    )
  }

  return (
    <div>
      <PageHead title="History" hint="Who took your surplus food, and when. Tap a row for the full story." search={search} onSearch={setSearch} placeholder="Search a name or food..." />

      <StatRow items={listingStats(data.stats)} />

      <div className="card p-4 mb-4">
        <div className="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-2">
          <div>
            <div className="pg-tiny">Food given away</div>
            <div className="fs-4 fw-bold lh-sm">{meals} servings saved from the bin</div>
          </div>
          <div className="d-flex gap-3 small">
            <span><span className="pg-dot d-inline-block align-middle pg-green me-1"></span>Charity partners {data.meals.charity}</span>
            <span><span className="pg-dot d-inline-block align-middle pg-orange me-1"></span>Individuals {data.meals.others}</span>
          </div>
        </div>
        <div className="progress rounded-pill" style={{ height: 14 }}>
          <div className="progress-bar pg-green pg-fill" style={{ width: `${share}%` }}></div>
          <div className="progress-bar pg-orange pg-fill" style={{ width: `${meals ? 100 - share : 0}%` }}></div>
        </div>
      </div>

      <div className="mb-3">
        <Pills options={pills} value={filter} onChange={setFilter} />
      </div>

      <div className="card overflow-hidden">
        <div>
          <table className="table table-hover align-middle mb-0 pg-table">
            <thead>
              <tr>
                <th className="d-none d-md-table-cell">ID</th>
                <th>Who</th>
                <th className="d-none d-lg-table-cell">Type</th>
                <th>Food</th>
                <th>Claimed</th>
                <th className="d-none d-md-table-cell">Picked up</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody key={filter}>
              {rows.length === 0 && (
                <tr>
                  <td colSpan="7" className="text-secondary text-center py-4">{data.claims.length === 0 ? 'Nobody has claimed your food yet. It shows up here once someone does.' : 'Nothing matches. Try another filter or search.'}</td>
                </tr>
              )}
              {rows.map((claim) => (
                <tr key={claim.claim_id} onClick={() => setOpenId(claim.listing_id)}>
                  <td className="text-secondary d-none d-md-table-cell">#{claim.claim_id}</td>
                  <td>
                    <div className="d-flex align-items-center gap-2">
                      <Avatar name={claim.claimer} size={32} />
                      <span className="fw-bold">{claim.claimer}</span>
                    </div>
                  </td>
                  <td className="d-none d-lg-table-cell">{roleLabel[claim.role]}</td>
                  <td className="pg-wide">
                    <div className="fw-bold">{claim.food_name}</div>
                    <div className="small text-secondary">{claim.quantity} servings</div>
                  </td>
                  <td><When date={claim.claimed_at} /></td>
                  <td className="d-none d-md-table-cell"><When date={claim.picked_up_at} /></td>
                  <td>
                    <span className={`badge rounded-pill ${claimState[claim.state].badge}`}>{claimState[claim.state].label}</span>
                    {claim.state === 'no_show' && (
                      <button
                        className="btn btn-link btn-sm d-block p-0 mt-1"
                        title="Removes the strike from their account"
                        onClick={(e) => {
                          e.stopPropagation()
                          excuse(claim)
                        }}
                      >
                        Excuse
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      {opened && <ListingPanel l={opened} now={now} onClose={() => setOpenId(null)} onChanged={setData} />}
    </div>
  )
}

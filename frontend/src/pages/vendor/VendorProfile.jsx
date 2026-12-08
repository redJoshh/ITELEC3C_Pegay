import { useNavigate } from 'react-router-dom'
import { getVendor } from '../../api/vendor'
import { useAuth } from '../../auth/auth-context'
import Avatar from '../../components/ui/Avatar'
import LoadingState from '../../components/ui/LoadingState'
import StatCard from '../../components/ui/StatCard'
import useLive from '../../hooks/useLive'
import useNow from '../../hooks/useNow'
import { fmtDay } from '../../utils/vendor'

const verbs = { waiting: 'claimed', picked_up: 'picked up', cancelled: 'lost the claim on', no_show: 'did not come for' }

export default function VendorProfile() {
  const navigate = useNavigate()
  const { user } = useAuth()
  const now = useNow()
  const { data } = useLive(getVendor, 60)

  if (!data) return <LoadingState />

  const memberSince = new Date(user.created_at).toLocaleDateString('en-PH', { month: 'long', year: 'numeric' })
  const months = Math.max(1, Math.round((now - new Date(user.created_at)) / (30 * 24 * 3600000)))
  const done = data.listings.filter((l) => ['claimed', 'expired'].includes(l.status))
  const rate = done.length ? Math.round((data.stats.redirected / done.length) * 100) : 100

  const stats = [
    { value: data.listings.length, label: 'Listings posted', color: 'success' },
    { value: `${rate}%`, label: 'Listings redirected', color: 'warning' },
    { value: data.meals.charity + data.meals.others, label: 'Servings given away', color: 'primary' },
    { value: `${months} mo`, label: 'Active as vendor', color: 'danger' },
  ]

  return (
    <div>
      <div className="d-flex flex-wrap align-items-center gap-4 mb-4">
        <Avatar name={user.full_name} src={user.avatar} size={88} />
        <div className="flex-grow-1">
          <h1>{user.full_name}</h1>
          <div>Owner · {data.vendor.vendor_name}</div>
          <div className="small text-secondary mt-1">Member since {memberSince} · Manila, PH</div>
        </div>
        <button className="btn btn-outline-dark rounded-pill" onClick={() => navigate('/vendor/settings')}>
          <i className="bi bi-pencil me-2"></i>Edit in Account Settings
        </button>
      </div>

      <div className="row g-3 mb-3">
        {stats.map((stat) => (
          <div className="col-6 col-lg-3" key={stat.label}>
            <StatCard value={stat.value} label={stat.label} color={stat.color} />
          </div>
        ))}
      </div>

      <div className="row g-3 mb-3">
        <div className="col-lg-6">
          <div className="card h-100">
            <div className="card-body p-4">
              <div className="pg-tiny mb-3">Contact details</div>
              <table className="table table-sm table-borderless small mb-0" style={{ '--bs-table-bg': 'transparent' }}>
                <tbody>
                  <tr>
                    <td className="text-secondary">Email</td>
                    <td className="text-end">{user.email}</td>
                  </tr>
                  <tr>
                    <td className="text-secondary">Phone</td>
                    <td className="text-end">{user.phone_number}</td>
                  </tr>
                  <tr>
                    <td className="text-secondary">Pickup location</td>
                    <td className="text-end">{data.vendor.address}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div className="col-lg-6">
          <div className="card h-100">
            <div className="card-body p-4">
              <div className="pg-tiny mb-3">Business</div>
              <div className="d-flex align-items-center gap-3">
                <Avatar name={data.vendor.vendor_name} size={64} />
                <div>
                  <div className="fw-bold">{data.vendor.vendor_name}</div>
                  <div className="small text-secondary">{data.vendor.is_verified ? 'Verified vendor · permit checked by Pegay' : 'Waiting for permit verification'}</div>
                  <div className="small text-secondary">{data.partners.length} linked charity partner(s)</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-body p-4">
          <div className="pg-tiny mb-3">Recent activity</div>
          <ul className="list-unstyled mb-0 d-flex flex-column gap-3">
            {data.claims.length === 0 && <li className="small text-secondary">No claims on your food yet.</li>}
            {data.claims.slice(0, 5).map((claim) => (
              <li className="d-flex gap-3" key={claim.claim_id}>
                <i className="bi bi-circle-fill text-success small mt-1"></i>
                <div className="flex-grow-1">
                  <div className="small fw-bold">
                    {claim.claimer} {verbs[claim.state]} {claim.food_name}
                  </div>
                  <div className="small text-secondary">{claim.quantity} servings</div>
                </div>
                <div className="small text-secondary text-nowrap">{fmtDay(claim.claimed_at)}</div>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  )
}

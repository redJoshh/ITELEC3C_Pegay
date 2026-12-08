import { useState } from 'react'
import { getProfileSummary, updateProfile } from '../api/profile'
import { useAuth } from '../auth/auth-context'
import Avatar from '../components/ui/Avatar'
import LoadingState from '../components/ui/LoadingState'
import StatCard from '../components/ui/StatCard'
import { useToast } from '../components/ui/toast-context'
import useLive from '../hooks/useLive'

export default function Profile() {
  const { user, setUser } = useAuth()
  const toast = useToast()
  const summary = useLive(getProfileSummary, 60).data
  const [editing, setEditing] = useState(false)
  const [form, setForm] = useState(user)
  const [saving, setSaving] = useState(false)

  if (!summary) return <LoadingState />

  const isCharity = user.role_name === 'charity'
  const setField = (name, value) => setForm({ ...form, [name]: value })
  const memberSince = new Date(user.created_at).toLocaleDateString('en-PH', { month: 'long', year: 'numeric' })

  const stats = [
    { value: summary.stats.claims_completed, label: 'Claims completed', color: 'success' },
    { value: `${summary.stats.on_time_rate}%`, label: 'On time pickup rate', color: 'warning' },
    { value: summary.stats.meals, label: isCharity ? 'Meals personally collected' : 'Meals received', color: 'primary' },
    isCharity
      ? { value: `${summary.stats.months_active} mo`, label: 'Active as partner', color: 'danger' }
      : { value: summary.stats.no_shows, label: 'No shows', color: 'danger' },
  ]

  function choosePhoto(e) {
    const file = e.target.files[0]
    if (!file) return
    if (file.size > 1024 * 1024) return toast.error('Photo too large', 'Pick a photo under 1 MB.')
    const reader = new FileReader()
    reader.onload = () => setField('avatar', reader.result)
    reader.readAsDataURL(file)
  }

  function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    updateProfile(form)
      .then((updated) => {
        setUser(updated)
        setEditing(false)
        toast.success('Profile saved', 'Your details are up to date.')
      })
      .catch((err) => toast.error('Could not save', err.message))
      .finally(() => setSaving(false))
  }

  function cancel() {
    setForm(user)
    setEditing(false)
  }

  return (
    <div>
      <div className="d-flex flex-wrap align-items-center gap-4 mb-4">
        <Avatar name={form.full_name} src={form.avatar} size={88} />
        <div className="flex-grow-1">
          <h1>{user.full_name}</h1>
          {isCharity && (
            <div>
              {user.charity.contact_role} · {user.charity.charity_name}
            </div>
          )}
          <div className="small text-secondary mt-1">
            Member since {memberSince} · Manila, PH
          </div>
        </div>
        {!editing && (
          <button className="btn btn-outline-dark rounded-pill" onClick={() => setEditing(true)}>
            <i className="bi bi-pencil me-2"></i>Edit profile
          </button>
        )}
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
          <form className="card h-100" onSubmit={handleSubmit}>
            <div className="card-body p-4">
              <div className="pg-tiny mb-3">Contact details</div>

              {editing ? (
                <>
                  <label className="btn btn-outline-secondary btn-sm rounded-pill mb-3">
                    <i className="bi bi-camera me-2"></i>Change photo
                    <input type="file" accept="image/*" className="d-none" onChange={choosePhoto} />
                  </label>
                  <div className="mb-2">
                    <label className="form-label">Full name</label>
                    <input className="form-control" value={form.full_name} onChange={(e) => setField('full_name', e.target.value)} required />
                  </div>
                  <div className="mb-2">
                    <label className="form-label">Email</label>
                    <input type="email" className="form-control" value={form.email} onChange={(e) => setField('email', e.target.value)} required />
                  </div>
                  <div className="mb-3">
                    <label className="form-label">Phone</label>
                    <input type="tel" className="form-control" value={form.phone_number} onChange={(e) => setField('phone_number', e.target.value)} required />
                  </div>
                  <div className="d-flex justify-content-end gap-2">
                    <button type="button" className="btn btn-outline-dark rounded-pill" onClick={cancel}>
                      Cancel
                    </button>
                    <button type="submit" className="btn btn-success rounded-pill" disabled={saving}>
                      {saving && <span className="spinner-border spinner-border-sm me-2"></span>}
                      Save
                    </button>
                  </div>
                </>
              ) : (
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
                      <td className="text-secondary">{isCharity ? 'Role' : 'Pickup radius'}</td>
                      <td className="text-end">{isCharity ? user.charity.contact_role : '1.5km'}</td>
                    </tr>
                  </tbody>
                </table>
              )}
            </div>
          </form>
        </div>

        <div className="col-lg-6">
          <div className="card h-100">
            <div className="card-body p-4">
              {isCharity ? (
                <>
                  <div className="pg-tiny mb-3">Representing</div>
                  <div className="d-flex align-items-center gap-3">
                    <Avatar name={summary.organization.charity_name} size={64} />
                    <div>
                      <div className="fw-bold">{summary.organization.charity_name}</div>
                      <div className="small text-secondary">
                        {summary.organization.is_verified ? 'Verified charity member' : 'Waiting for verification'}
                      </div>
                    </div>
                  </div>
                </>
              ) : (
                <>
                  <div className="pg-tiny mb-3">Trust &amp; verification</div>
                  <div className="d-flex align-items-center gap-3">
                    <i className={`bi fs-1 ${user.is_verified ? 'bi-check-circle-fill text-success' : 'bi-hourglass-split text-warning'}`}></i>
                    <div>
                      <div className="fw-bold">{user.is_verified ? 'ID Verified' : 'Verification pending'}</div>
                      <div className="small text-secondary">
                        {user.is_verified ? 'Your valid ID was checked by Pegay.' : 'We are checking the ID you uploaded.'}
                      </div>
                    </div>
                  </div>
                </>
              )}
            </div>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-body p-4">
          <div className="pg-tiny mb-3">Recent activity</div>
          <ul className="list-unstyled mb-0 d-flex flex-column gap-3">
            {summary.activity.length === 0 && <li className="small text-secondary">No claims yet.</li>}
            {summary.activity.map((item) => (
              <li className="d-flex gap-3" key={item.claim_id}>
                <i className="bi bi-circle-fill text-success small mt-1"></i>
                <div className="flex-grow-1">
                  <div className="small fw-bold">{item.title}</div>
                  <div className="small text-secondary">{item.detail}</div>
                </div>
                <div className="small text-secondary text-nowrap">{item.when}</div>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  )
}

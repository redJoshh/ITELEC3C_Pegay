import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { deactivateVendor, getVendorSettings, saveBusiness, saveVendorContact } from '../../api/vendor'
import { useAuth } from '../../auth/auth-context'
import Avatar from '../../components/ui/Avatar'
import ConfirmModal from '../../components/ui/ConfirmModal'
import LoadingState from '../../components/ui/LoadingState'
import SaveBar from '../../components/ui/SaveBar'
import StatCard from '../../components/ui/StatCard'
import { useToast } from '../../components/ui/toast-context'
import useForm from '../../hooks/useForm'
import { pickupText } from '../../utils/format'
import NotificationsTab from '../settings/NotificationsTab'

const tabs = [
  { key: 'business', label: 'Business', Tab: BusinessTab },
  { key: 'contact', label: 'Contact Person', Tab: ContactTab },
  { key: 'charities', label: 'Linked Charities', Tab: LinkedCharitiesTab },
  { key: 'notifications', label: 'Notifications', Tab: NotificationsTab },
  { key: 'danger', label: 'Danger Zone', Tab: DangerTab },
]

export default function VendorSettings() {
  const [tab, setTab] = useState('business')
  const [settings, setSettings] = useState(null)

  useEffect(() => {
    getVendorSettings().then(setSettings)
  }, [])

  if (!settings) return <LoadingState />

  function tabClass(key) {
    if (tab !== key) return 'btn-outline-dark'
    return key === 'danger' ? 'btn-danger' : 'btn-success'
  }

  return (
    <div>
      <h1>Account Settings</h1>
      <div className="text-secondary mb-4">{tabs.find((item) => item.key === tab).label}</div>

      <div className="d-flex flex-wrap gap-2 mb-4">
        {tabs.map((item) => (
          <button key={item.key} className={`btn btn-sm rounded-pill px-4 ${tabClass(item.key)}`} onClick={() => setTab(item.key)}>
            {item.label}
          </button>
        ))}
      </div>

      {tabs.map(({ key, Tab }) => (
        <div key={key} className={tab === key ? '' : 'd-none'}>
          <Tab settings={settings} />
        </div>
      ))}
    </div>
  )
}

function BusinessTab({ settings }) {
  const { setUser } = useAuth()
  const f = useForm(settings.business, saveBusiness, 'Business details updated.', setUser)
  const { form, setField } = f

  return (
    <form onSubmit={f.submit}>
      <div className="row g-3 mb-4">
        <div className="col-md-4">
          <StatCard value={settings.stats.linked_charities} label="Linked Charities" bordered />
        </div>
        <div className="col-md-4">
          <StatCard value={settings.stats.standing_pickups} label="Standing Pickups" color="warning" bordered />
        </div>
        <div className="col-md-4">
          <StatCard value={settings.stats.meals_this_month} label="Meals redirected this month" color="warning" bordered />
        </div>
      </div>

      <div className="card">
        <div className="card-body row g-3 p-4">
          <div className="col-12 d-flex justify-content-between align-items-center">
            <span className="pg-tiny">Business</span>
            <span className="chip">
              <i className={`bi ${settings.is_verified ? 'bi-patch-check-fill text-success' : 'bi-hourglass-split text-warning'}`}></i>
              {settings.is_verified ? 'Permit verified' : 'Permit under review'}
            </span>
          </div>
          <div className="col-md-6">
            <label className="form-label">Vendor name</label>
            <input className="form-control" value={form.vendor_name} onChange={(e) => setField('vendor_name', e.target.value)} required />
          </div>
          <div className="col-md-6">
            <label className="form-label">Business phone</label>
            <input type="tel" className="form-control" value={form.phone} onChange={(e) => setField('phone', e.target.value)} required />
          </div>
          <div className="col-12">
            <label className="form-label">Pickup location</label>
            <input className="form-control" value={form.address} onChange={(e) => setField('address', e.target.value)} required />
          </div>
          <div className="col-12">
            <label className="form-label">Description</label>
            <textarea className="form-control" rows="3" value={form.description} onChange={(e) => setField('description', e.target.value)}></textarea>
          </div>
        </div>
      </div>

      <SaveBar {...f} />
    </form>
  )
}

function ContactTab({ settings }) {
  const { setUser } = useAuth()
  const f = useForm(settings.contact, saveVendorContact, 'Contact person updated.', setUser)
  const { form, setField } = f

  return (
    <form onSubmit={f.submit}>
      <div className="card">
        <div className="card-body p-4">
          <div className="d-flex align-items-center gap-3 mb-4">
            <Avatar name={form.full_name} size={72} />
            <div>
              <div className="fw-bold fs-5">{form.full_name}</div>
              <div className="text-secondary">Owner</div>
            </div>
          </div>

          <div className="row g-3">
            <div className="col-md-6">
              <label className="form-label">Full name</label>
              <input className="form-control" value={form.full_name} onChange={(e) => setField('full_name', e.target.value)} required />
            </div>
            <div className="col-md-6">
              <label className="form-label">Phone</label>
              <input type="tel" className="form-control" value={form.phone_number} onChange={(e) => setField('phone_number', e.target.value)} required />
            </div>
            <div className="col-md-6">
              <label className="form-label">Email</label>
              <input type="email" className="form-control" value={form.email} onChange={(e) => setField('email', e.target.value)} required />
            </div>
          </div>
        </div>
      </div>

      <SaveBar {...f} />
    </form>
  )
}

function LinkedCharitiesTab({ settings }) {
  const navigate = useNavigate()

  return (
    <div className="card">
      <div className="card-body p-4">
        <div className="d-flex justify-content-between align-items-center mb-3">
          <div className="pg-tiny">Linked Charities</div>
          <button className="btn btn-success btn-sm rounded-pill" onClick={() => navigate('/vendor/partners')}>
            <i className="bi bi-patch-check-fill me-2"></i>Manage partners
          </button>
        </div>

        {settings.partners.length === 0 && <p className="small text-secondary mb-0">No linked charities yet. Link one from the Partners page.</p>}

        {settings.partners.map((partner) => {
          const standing = partner.pick_up_mode === 'standing'
          return (
            <div key={partner.charity_id} className="d-flex align-items-center gap-2 rounded-3 bg-body px-3 py-2 mb-2">
              <div className="flex-grow-1">
                <div className="fw-bold small">{partner.charity_name}</div>
                <div className="text-secondary" style={{ fontSize: '0.75rem' }}>
                  Priority {partner.priority_order} · {standing ? `${pickupText(partner)} standing pickup` : 'Claims listings manually'}
                </div>
              </div>
              <span className={`btn btn-sm rounded-pill px-4 pe-none ${standing ? 'btn-success' : 'btn-outline-dark'}`}>{standing ? 'Standing pickup' : 'Manual'}</span>
            </div>
          )
        })}
      </div>
    </div>
  )
}

function DangerTab() {
  const toast = useToast()
  const navigate = useNavigate()
  const { setUser } = useAuth()
  const [confirming, setConfirming] = useState(false)
  const [loading, setLoading] = useState(false)

  function deactivate() {
    setLoading(true)
    deactivateVendor().then(() => {
      setUser(null)
      navigate('/')
      toast.success('Account deactivated', 'Your listings were taken down.')
    })
  }

  return (
    <div className="card">
      <div className="card-body p-4">
        <div className="fs-5 fw-bold mb-2">Deactivate Vendor Account</div>
        <p className="text-secondary">Your listings are taken down and charities stop getting priority claims from you. This cannot be undone.</p>
        <button className="btn btn-danger rounded-pill px-4" onClick={() => setConfirming(true)}>
          Deactivate Account
        </button>
      </div>

      <ConfirmModal
        open={confirming}
        title="Deactivate this account?"
        message="This can't be undone. You will be logged out, your live listings are cancelled, and your charity links are removed."
        confirmText="Yes, deactivate"
        loading={loading}
        onConfirm={deactivate}
        onCancel={() => setConfirming(false)}
      />
    </div>
  )
}

import { saveOrganization } from '../../api/charity'
import { useAuth } from '../../auth/auth-context'
import SaveBar from '../../components/ui/SaveBar'
import StatCard from '../../components/ui/StatCard'
import useForm from '../../hooks/useForm'

const organizationTypes = ['Registered nonprofit', 'Food bank', 'Community kitchen', 'Shelter', 'Church or religious group', 'School feeding program', 'Other']

export default function OrganizationTab({ settings }) {
  const { refresh } = useAuth()
  const f = useForm(settings.organization, saveOrganization, 'Organization details updated.', refresh)
  const { form, setField } = f

  return (
    <form onSubmit={f.submit}>
      <div className="row g-3 mb-4">
        <div className="col-md-4">
          <StatCard value={settings.stats.linked_vendors} label="Linked Vendors" bordered />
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
          <div className="col-12 pg-tiny">Organization</div>
          <div className="col-md-6">
            <label className="form-label">Organization name</label>
            <input className="form-control" value={form.charity_name} onChange={(e) => setField('charity_name', e.target.value)} required />
          </div>
          <div className="col-md-6">
            <label className="form-label">Registration Number</label>
            <input className="form-control" value={form.registration_number} onChange={(e) => setField('registration_number', e.target.value)} required />
          </div>
          <div className="col-md-6">
            <label className="form-label">Organization type</label>
            <select className="form-select" value={form.organization_type} onChange={(e) => setField('organization_type', e.target.value)}>
              {organizationTypes.map((type) => (
                <option key={type}>{type}</option>
              ))}
            </select>
          </div>
          <div className="col-md-6">
            <label className="form-label">Service Area</label>
            <input className="form-control" value={form.service_area} onChange={(e) => setField('service_area', e.target.value)} required />
          </div>
        </div>
      </div>

      <SaveBar {...f} />
    </form>
  )
}

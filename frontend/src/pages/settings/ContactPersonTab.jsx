import { saveContact } from '../../api/charity'
import { useAuth } from '../../auth/auth-context'
import Avatar from '../../components/ui/Avatar'
import SaveBar from '../../components/ui/SaveBar'
import useForm from '../../hooks/useForm'

export default function ContactPersonTab({ settings }) {
  const { setUser } = useAuth()
  const f = useForm(settings.contact, saveContact, 'Contact person updated.', setUser)
  const { form, setField } = f

  return (
    <form onSubmit={f.submit}>
      <div className="card">
        <div className="card-body p-4">
          <div className="d-flex align-items-center gap-3 mb-4">
            <Avatar name={form.full_name} size={72} />
            <div>
              <div className="fw-bold fs-5">{form.full_name}</div>
              <div className="text-secondary">{form.contact_role}</div>
            </div>
          </div>

          <div className="row g-3">
            <div className="col-md-6">
              <label className="form-label">Full name</label>
              <input className="form-control" value={form.full_name} onChange={(e) => setField('full_name', e.target.value)} required />
            </div>
            <div className="col-md-6">
              <label className="form-label">Role</label>
              <input className="form-control" value={form.contact_role} onChange={(e) => setField('contact_role', e.target.value)} required />
            </div>
            <div className="col-md-6">
              <label className="form-label">Email</label>
              <input type="email" className="form-control" value={form.email} onChange={(e) => setField('email', e.target.value)} required />
            </div>
            <div className="col-md-6">
              <label className="form-label">Phone</label>
              <input type="tel" className="form-control" value={form.phone_number} onChange={(e) => setField('phone_number', e.target.value)} required />
            </div>
          </div>
        </div>
      </div>

      <SaveBar {...f} />
    </form>
  )
}

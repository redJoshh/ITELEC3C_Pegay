import { useState } from 'react'
import { register } from '../../api/auth'
import { toForm } from '../../api/http'

const roles = [
  { value: 'recipient', label: 'Individual', detail: 'Students and individuals who need food' },
  { value: 'charity', label: 'Charity', detail: 'Organizations that collect food for others' },
  { value: 'vendor', label: 'Vendor', detail: 'Shops and kitchens with surplus food' },
]

const blank = {
  role: 'recipient',
  full_name: '',
  email: '',
  phone_number: '',
  password: '',
  password_confirmation: '',
  vendor_name: '',
  address: '',
  description: '',
  charity_name: '',
}

// A4: sign up with an ID picture (plus a permit for vendors and charities). The account starts
// pending until an admin verifies it.
export default function RegisterForm({ onRegistered, onBack }) {
  const [form, setForm] = useState(blank)
  const [files, setFiles] = useState({ picture_with_id: null, permit: null })
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const set = (name) => (e) => setForm({ ...form, [name]: e.target.value })
  const pick = (name) => (e) => setFiles({ ...files, [name]: e.target.files[0] || null })
  const needsPermit = form.role !== 'recipient'

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setError('')
    try {
      const values = { ...form, picture_with_id: files.picture_with_id }
      if (form.role !== 'vendor') Object.assign(values, { vendor_name: '', address: '', description: '' })
      if (form.role !== 'charity') values.charity_name = ''
      if (needsPermit) values.permit = files.permit
      await register(toForm(values))
      onRegistered(form.email)
    } catch (err) {
      setErrors(err.errors || {})
      setError(err.message)
      setBusy(false)
    }
  }

  const field = (name, label, props = {}) => (
    <div className="mb-3">
      <label className="form-label small">{label}</label>
      <input className={`form-control ${errors[name] ? 'is-invalid' : ''}`} value={form[name]} onChange={set(name)} {...props} />
      {errors[name] && <div className="invalid-feedback">{errors[name][0]}</div>}
    </div>
  )

  const file = (name, label, hint) => (
    <div className="mb-3">
      <label className="form-label small">{label}</label>
      <input type="file" accept=".jpg,.jpeg,.png,.pdf" className={`form-control ${errors[name] ? 'is-invalid' : ''}`} onChange={pick(name)} required />
      <div className="form-text">{hint}</div>
      {errors[name] && <div className="invalid-feedback">{errors[name][0]}</div>}
    </div>
  )

  return (
    <form onSubmit={submit}>
      <h2 className="h5 text-center mb-3">Create your account</h2>

      <div className="d-flex flex-column gap-2 mb-3">
        {roles.map((role) => (
          <label key={role.value} className={`btn rounded-4 text-start p-2 px-3 ${form.role === role.value ? 'btn-success' : 'btn-outline-dark'}`}>
            <input type="radio" className="d-none" name="role" value={role.value} checked={form.role === role.value} onChange={set('role')} />
            <span className="d-block">{role.label}</span>
            <span className="d-block small fw-normal">{role.detail}</span>
          </label>
        ))}
      </div>

      {form.role === 'vendor' && (
        <>
          {field('vendor_name', 'Business name', { required: true })}
          {field('address', 'Address')}
          {field('description', 'What do you sell?')}
        </>
      )}
      {form.role === 'charity' && field('charity_name', 'Organization name', { required: true })}

      {field('full_name', form.role === 'recipient' ? 'Full name' : 'Contact person', { required: true, autoComplete: 'name' })}
      {field('email', 'Email', { type: 'email', required: true, autoComplete: 'email' })}
      {field('phone_number', 'Phone number (optional)', { type: 'tel', autoComplete: 'tel' })}
      {field('password', 'Password (at least 8 characters)', { type: 'password', required: true, minLength: 8, autoComplete: 'new-password' })}
      {field('password_confirmation', 'Confirm password', { type: 'password', required: true, autoComplete: 'new-password' })}

      {file('picture_with_id', 'Picture with your valid ID', 'JPG, PNG or PDF, up to 5 MB. Only Pegay admins can see it.')}
      {needsPermit && file('permit', form.role === 'vendor' ? 'Business permit' : 'Registration or permit', 'JPG, PNG or PDF, up to 5 MB.')}

      {error && !Object.keys(errors).length && <div className="alert alert-danger py-2 small">{error}</div>}

      <button className="btn btn-success rounded-pill w-100" disabled={busy}>
        {busy ? 'Creating account...' : 'Create account'}
      </button>
      <button type="button" className="btn btn-link btn-sm w-100 mt-2" onClick={onBack}>
        I already have an account
      </button>
    </form>
  )
}

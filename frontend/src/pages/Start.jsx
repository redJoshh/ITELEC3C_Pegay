import { useState } from 'react'
import { loginAs } from '../api/auth'
import { resetDb } from '../api/fakeDb'
import { useAuth } from '../auth/auth-context'
import logo from '../assets/pegay-logo.png'

const accounts = [
  { email: 'recipient@pegay.test', label: 'Recipient', detail: 'Browse and claim free food', icon: 'person-fill', color: 'success' },
  { email: 'charity@pegay.test', label: 'Charity Partner', detail: 'Priority claims and account settings', icon: 'heart-fill', color: 'warning' },
  { email: 'vendor1@pegay.test', label: 'Vendor', detail: 'Post surplus food and confirm pickups', icon: 'shop', color: 'success' },
  { email: 'restricted@pegay.test', label: 'Restricted Account', detail: 'See the suspended account screen', icon: 'lock-fill', color: 'danger' },
]

export default function Start() {
  const { setUser } = useAuth()
  const [loading, setLoading] = useState(false)

  async function enter(email) {
    setLoading(true)
    try {
      setUser(await loginAs(email))
    } catch {
      resetDb()
      setUser(await loginAs(email))
    }
  }

  return (
    <div className="min-vh-100 d-flex align-items-center justify-content-center p-3">
      <div className="card p-4 p-md-5 w-100 pg-pop" style={{ maxWidth: 460 }}>
        <div className="text-center mb-4">
          <img src={logo} alt="Pegay" height="72" />
          <h1 className="text-success mt-2">Pegay</h1>
          <div className="text-secondary">Choose an account to continue</div>
        </div>

        <div className="d-flex flex-column gap-2">
          {accounts.map((account) => (
            <button
              key={account.email}
              className="btn btn-outline-dark rounded-4 d-flex align-items-center gap-3 text-start p-3"
              disabled={loading}
              onClick={() => enter(account.email)}
            >
              <i className={`bi bi-${account.icon} fs-4 text-${account.color}`}></i>
              <span className="flex-grow-1">
                <span className="d-block">{account.label}</span>
                <span className="d-block small fw-normal">{account.detail}</span>
              </span>
              <i className="bi bi-chevron-right"></i>
            </button>
          ))}
        </div>
      </div>
    </div>
  )
}

import { useState } from 'react'
import { login } from '../api/auth'
import { useAuth } from '../auth/auth-context'
import logo from '../assets/pegay-logo.png'
import OtpStep from './auth/OtpStep'
import RegisterForm from './auth/RegisterForm'

// Seeded demo accounts (backend `php artisan migrate --seed`, password "password").
const accounts = [
  { email: 'recipient@pegay.test', label: 'Recipient', detail: 'Browse and claim free food', icon: 'person-fill', color: 'success' },
  { email: 'charity@pegay.test', label: 'Charity Partner', detail: 'Priority claims and account settings', icon: 'heart-fill', color: 'warning' },
  { email: 'vendor1@pegay.test', label: 'Vendor', detail: 'Post surplus food and confirm pickups', icon: 'shop', color: 'success' },
  { email: 'restricted@pegay.test', label: 'Restricted Account', detail: 'See the suspended account screen', icon: 'lock-fill', color: 'danger' },
]

export default function Start() {
  const { setUser } = useAuth()
  const [step, setStep] = useState('login')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [resendIn, setResendIn] = useState(60)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)

  async function signIn(nextEmail = email, nextPassword = password) {
    setBusy(true)
    setError('')
    setNotice('')
    try {
      const challenge = await login(nextEmail, nextPassword)
      setEmail(challenge.email || nextEmail)
      setResendIn(challenge.resend_in || 60)
      setStep('otp')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  function signInAsDemo(account) {
    setEmail(account.email)
    setPassword('password')
    signIn(account.email, 'password')
  }

  return (
    <div className="min-vh-100 d-flex align-items-center justify-content-center p-3">
      <div className="card p-4 p-md-5 w-100 pg-pop" style={{ maxWidth: 460 }}>
        <div className="text-center mb-4">
          <img src={logo} alt="Pegay" height="72" />
          <h1 className="text-success mt-2">Pegay</h1>
          {step === 'login' && <div className="text-secondary">Log in to continue</div>}
        </div>

        {step === 'otp' && <OtpStep email={email} resendIn={resendIn} onVerified={setUser} onBack={() => setStep('login')} />}

        {step === 'register' && (
          <RegisterForm
            onBack={() => setStep('login')}
            onRegistered={(registeredEmail) => {
              setEmail(registeredEmail)
              setPassword('')
              setNotice('Account created. Log in now; an admin will check your ID before you can claim or post food.')
              setStep('login')
            }}
          />
        )}

        {step === 'login' && (
          <>
            <form
              onSubmit={(e) => {
                e.preventDefault()
                signIn()
              }}
            >
              <div className="mb-3">
                <label className="form-label small">Email</label>
                <input type="email" className="form-control" value={email} onChange={(e) => setEmail(e.target.value)} required autoComplete="email" autoFocus />
              </div>
              <div className="mb-3">
                <label className="form-label small">Password</label>
                <input type="password" className="form-control" value={password} onChange={(e) => setPassword(e.target.value)} required autoComplete="current-password" />
              </div>

              {notice && <div className="alert alert-success py-2 small">{notice}</div>}
              {error && <div className="alert alert-danger py-2 small">{error}</div>}

              <button className="btn btn-success rounded-pill w-100" disabled={busy}>
                {busy ? 'Sending code...' : 'Log in'}
              </button>
            </form>

            <button type="button" className="btn btn-link btn-sm w-100 mt-2" onClick={() => setStep('register')}>
              New to Pegay? Create an account
            </button>

            <div className="pg-tiny text-center mt-4 mb-2">Demo accounts</div>
            <div className="d-flex flex-column gap-2">
              {accounts.map((account) => (
                <button
                  key={account.email}
                  type="button"
                  className="btn btn-outline-dark rounded-4 d-flex align-items-center gap-3 text-start p-3"
                  disabled={busy}
                  onClick={() => signInAsDemo(account)}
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
          </>
        )}
      </div>
    </div>
  )
}

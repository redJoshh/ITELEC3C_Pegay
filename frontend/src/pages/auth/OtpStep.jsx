import { useEffect, useRef, useState } from 'react'
import { resendOtp, verifyOtp } from '../../api/auth'

// Step 2 of login: the 6-digit code emailed by the backend (5-minute expiry, 5 tries).
export default function OtpStep({ email, resendIn = 60, onVerified, onBack }) {
  const [digits, setDigits] = useState(['', '', '', '', '', ''])
  const [wait, setWait] = useState(resendIn)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const inputs = useRef([])

  useEffect(() => {
    const timer = setInterval(() => setWait((left) => (left > 0 ? left - 1 : 0)), 1000)
    return () => clearInterval(timer)
  }, [])

  function type(index, value) {
    const clean = value.replace(/\D/g, '')
    if (clean.length > 1) {
      // Pasted the whole code.
      const next = clean.slice(0, 6).split('')
      setDigits([...next, ...Array(6 - next.length).fill('')])
      inputs.current[Math.min(next.length, 5)]?.focus()
      return
    }
    const next = [...digits]
    next[index] = clean
    setDigits(next)
    if (clean && index < 5) inputs.current[index + 1]?.focus()
  }

  function back(index, e) {
    if (e.key === 'Backspace' && !digits[index] && index > 0) inputs.current[index - 1]?.focus()
  }

  async function submit(e) {
    e.preventDefault()
    const code = digits.join('')
    if (code.length !== 6) return setError('Enter all 6 digits.')
    setBusy(true)
    setError('')
    try {
      onVerified(await verifyOtp(email, code))
    } catch (err) {
      setError(err.message)
      setBusy(false)
    }
  }

  async function resend() {
    setError('')
    setNotice('')
    try {
      await resendOtp(email)
      setDigits(['', '', '', '', '', ''])
      setWait(resendIn)
      setNotice('A new code is on its way.')
      inputs.current[0]?.focus()
    } catch (err) {
      if (err.body?.retry_after) setWait(err.body.retry_after)
      setError(err.message)
    }
  }

  return (
    <form onSubmit={submit}>
      <h2 className="h5 text-center mb-1">Enter your code</h2>
      <p className="text-secondary text-center small mb-4">
        We sent a 6-digit code to <b>{email}</b>. It expires in 5 minutes.
      </p>

      <div className="d-flex justify-content-center gap-2 mb-3">
        {digits.map((digit, index) => (
          <input
            key={index}
            ref={(el) => (inputs.current[index] = el)}
            className="form-control text-center fs-4 fw-bold"
            style={{ width: 48, height: 56 }}
            inputMode="numeric"
            autoComplete={index === 0 ? 'one-time-code' : 'off'}
            maxLength={6}
            value={digit}
            autoFocus={index === 0}
            onChange={(e) => type(index, e.target.value)}
            onKeyDown={(e) => back(index, e)}
            aria-label={`Digit ${index + 1}`}
          />
        ))}
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      <button className="btn btn-success rounded-pill w-100" disabled={busy}>
        {busy ? 'Checking...' : 'Verify and continue'}
      </button>

      <div className="d-flex justify-content-between align-items-center mt-3 small">
        <button type="button" className="btn btn-link btn-sm p-0" onClick={onBack}>
          <i className="bi bi-arrow-left me-1"></i>Back
        </button>
        {wait > 0 ? (
          <span className="text-secondary">Resend code in {wait}s</span>
        ) : (
          <button type="button" className="btn btn-link btn-sm p-0" onClick={resend}>
            Resend code
          </button>
        )}
      </div>
    </form>
  )
}

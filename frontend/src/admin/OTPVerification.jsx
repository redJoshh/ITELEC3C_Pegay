import { useState, useRef, useEffect } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router-dom'
import './OTPVerification.css'
import logo from '../assets/pegay_logo.png'
import { resendOtp, verifyOtp } from './api'

const OTPVerification = () => {
  const navigate = useNavigate()
  const { state } = useLocation()
  const email = state?.email
  const [otp, setOtp] = useState(['', '', '', '', '', ''])
  const [timer, setTimer] = useState(state?.resendIn || 60)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const inputRefs = useRef([])

  useEffect(() => {
    const interval = setInterval(() => {
      setTimer((prev) => (prev > 0 ? prev - 1 : 0))
    }, 1000)
    
    return () => clearInterval(interval)
  }, [])

  if (!email) return <Navigate to="/admin/login" replace />

  const handleChange = (index, value) => {
    if (isNaN(value)) return

    const newOtp = [...otp]
    newOtp[index] = value
    setOtp(newOtp)

    // Move to next input
    if (value && index < 5) {
      inputRefs.current[index + 1].focus()
    }
  }

  const handleKeyDown = (index, e) => {
    if (e.key === 'Backspace' && !otp[index] && index > 0) {
      inputRefs.current[index - 1].focus()
    }
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    const code = otp.join('')
    if (code.length !== 6) return setError('Enter all 6 digits.')
    setBusy(true)
    setError('')
    try {
      await verifyOtp(email, code)
      navigate('/admin/dashboard', { replace: true })
    } catch (err) {
      setError(err.message)
      setBusy(false)
    }
  }

  const handleResend = async () => {
    setError('')
    setNotice('')
    try {
      await resendOtp(email)
      setTimer(state?.resendIn || 60)
      setOtp(['', '', '', '', '', ''])
      setNotice('A new code is on its way.')
    } catch (err) {
      if (err.body?.retry_after) setTimer(err.body.retry_after)
      setError(err.message)
    }
  }

  return (
    <div className="otp-container">
      <div className="otp-card">
        <div className="logo-container">
          <img src={logo} alt="Pegay Logo" className="logo" />
        </div>
        
        <h2 className="otp-title">Enter OTP Code</h2>
        <p className="otp-subtitle">Kindly check the OTP code sent to {email}.</p>
        
        <form onSubmit={handleSubmit}>
          <div className="otp-inputs">
            {otp.map((digit, index) => (
              <input
                key={index}
                ref={(el) => (inputRefs.current[index] = el)}
                type="text"
                inputMode="numeric"
                maxLength="1"
                value={digit}
                onChange={(e) => handleChange(index, e.target.value)}
                onKeyDown={(e) => handleKeyDown(index, e)}
                className="otp-input"
                autoFocus={index === 0}
              />
            ))}
          </div>

          {error && <div className="alert alert-danger py-2 small">{error}</div>}
          {notice && <div className="alert alert-success py-2 small">{notice}</div>}
          
          <p className="resend-text">
            {timer > 0 ? (
              `Resend OTP in ${timer}s.`
            ) : (
              <button type="button" className="btn btn-link p-0 align-baseline" onClick={handleResend}>
                Resend OTP
              </button>
            )}
          </p>
          
          <button type="submit" className="btn-verify" disabled={busy}>
            {busy ? 'Verifying...' : 'Verify'}
          </button>
        </form>
      </div>
    </div>
  )
}

export default OTPVerification

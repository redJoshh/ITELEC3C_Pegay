import React, { useState, useRef, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import './OTPVerification.css'
import logo from '../assets/pegay_logo.png'

const OTPVerification = () => {
  const navigate = useNavigate()
  const [otp, setOtp] = useState(['', '', '', '', '', ''])
  const [timer, setTimer] = useState(43)
  const inputRefs = useRef([])

  useEffect(() => {
    const interval = setInterval(() => {
      setTimer((prev) => (prev > 0 ? prev - 1 : 0))
    }, 1000)
    
    return () => clearInterval(interval)
  }, [])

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

  const handleSubmit = (e) => {
    e.preventDefault()
    // Navigate to dashboard
    navigate('/admin/dashboard')
  }

  const handleResend = () => {
    setTimer(43)
    setOtp(['', '', '', '', '', ''])
  }

  return (
    <div className="otp-container">
      <div className="otp-card">
        <div className="logo-container">
          <img src={logo} alt="Pegay Logo" className="logo" />
        </div>
        
        <h2 className="otp-title">Enter OTP Code</h2>
        <p className="otp-subtitle">Kindly check the OTP code sent to your email.</p>
        
        <form onSubmit={handleSubmit}>
          <div className="otp-inputs">
            {otp.map((digit, index) => (
              <input
                key={index}
                ref={(el) => (inputRefs.current[index] = el)}
                type="text"
                maxLength="1"
                value={digit}
                onChange={(e) => handleChange(index, e.target.value)}
                onKeyDown={(e) => handleKeyDown(index, e)}
                className="otp-input"
              />
            ))}
          </div>
          
          <p className="resend-text">
            Resend OTP in {timer}s.
          </p>
          
          <button type="submit" className="btn-verify">
            Verify
          </button>
        </form>
      </div>
    </div>
  )
}

export default OTPVerification

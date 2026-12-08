import { useState } from 'react'

export default function PickupCodeEntry({ accepted, onSubmit }) {
  const [digits, setDigits] = useState(['', '', '', ''])
  const [message, setMessage] = useState(null)
  const [busy, setBusy] = useState(false)
  const code = digits.join('')

  function setDigit(index, e) {
    const value = e.target.value.replace(/\D/g, '').slice(-1)
    const next = [...digits]
    next[index] = value
    setDigits(next)
    if (value) e.target.nextElementSibling?.focus()
  }

  function goBack(index, e) {
    if (e.key === 'Backspace' && !digits[index]) e.target.previousElementSibling?.focus()
  }

  async function submit() {
    setBusy(true)
    setMessage(null)
    try {
      await onSubmit(code)
      setMessage({ color: 'success', text: 'Code accepted. Enjoy your meal!' })
    } catch (e) {
      setMessage({ color: 'danger', text: e.message })
      setDigits(['', '', '', ''])
    }
    setBusy(false)
  }

  return (
    <div className="card border-success p-4">
      <div className="d-flex align-items-center gap-3 mb-3">
        <span className="pg-icon-circle pg-green fs-5" style={{ width: 44, height: 44 }}>
          <i className="bi bi-key-fill"></i>
        </span>
        <div>
          <div className="fw-bold">Enter your pickup code</div>
          <div className="small text-secondary">Ask the vendor for the 4-digit code when you collect.</div>
        </div>
      </div>

      {!accepted && (
        <div className="alert alert-warning small py-2">
          <i className="bi bi-hourglass-split me-2"></i>The vendor has not accepted your claim yet. You can enter the code once they do.
        </div>
      )}

      <div className="code-boxes mb-3">
        {digits.map((digit, i) => (
          <input
            key={i}
            value={digit}
            inputMode="numeric"
            className="form-control"
            disabled={!accepted}
            onChange={(e) => setDigit(i, e)}
            onKeyDown={(e) => goBack(i, e)}
          />
        ))}
      </div>

      {message && <div className={`alert alert-${message.color} small py-2`}>{message.text}</div>}

      <button className="btn btn-success rounded-pill w-100 mb-3" disabled={!accepted || code.length < 4 || busy} onClick={submit}>
        {busy ? 'Checking...' : 'Confirm pickup'}
      </button>

      <div className="alert alert-danger d-flex align-items-center gap-3 mb-0">
        <i className="bi bi-exclamation-triangle-fill fs-3"></i>
        <span className="small fw-bold">
          If you don&apos;t submit the code before the pickup window closes, your account will be restricted.
        </span>
      </div>
    </div>
  )
}

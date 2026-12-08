import { useState } from 'react'
import { ToastContext } from './toast-context'

export default function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])

  function remove(id) {
    setToasts((list) => list.filter((t) => t.id !== id))
  }

  function show(color, title, message) {
    const id = Date.now() + Math.random()
    setToasts((list) => [...list, { id, color, title, message }])
    setTimeout(() => remove(id), 3500)
  }

  const toast = {
    success: (title, message) => show('success', title, message),
    error: (title, message) => show('danger', title, message),
  }

  return (
    <ToastContext.Provider value={toast}>
      {children}
      <div className="toast-container position-fixed bottom-0 end-0 p-3">
        {toasts.map((t) => (
          <div key={t.id} className={`toast show border-0 border-start border-4 border-${t.color}`}>
            <div className="toast-body d-flex">
              <div className="flex-grow-1">
                <div className="fw-bold">{t.title}</div>
                <div className="small text-secondary">{t.message}</div>
              </div>
              <button className="btn-close" onClick={() => remove(t.id)}></button>
            </div>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  )
}

import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { deactivateAccount } from '../../api/profile'
import { useAuth } from '../../auth/auth-context'
import ConfirmModal from '../../components/ui/ConfirmModal'
import { useToast } from '../../components/ui/toast-context'

export default function DangerZoneTab() {
  const toast = useToast()
  const navigate = useNavigate()
  const { setUser } = useAuth()
  const [confirming, setConfirming] = useState(false)
  const [loading, setLoading] = useState(false)

  function deactivate() {
    setLoading(true)
    deactivateAccount().then(() => {
      setUser(null)
      navigate('/')
      toast.success('Account deactivated', 'Vendors will no longer offer you priority claims.')
    })
  }

  return (
    <div className="card">
      <div className="card-body p-4">
        <div className="fs-5 fw-bold mb-2">Deactivate Charity Account</div>
        <p className="text-secondary">Vendors will stop offering you priority claims. This cannot be undone.</p>
        <button className="btn btn-danger rounded-pill px-4" onClick={() => setConfirming(true)}>
          Deactivate Account
        </button>
      </div>

      <ConfirmModal
        open={confirming}
        title="Deactivate this account?"
        message="This can't be undone. You will be logged out, and your vendor links and standing pickups will be removed."
        confirmText="Yes, deactivate"
        loading={loading}
        onConfirm={deactivate}
        onCancel={() => setConfirming(false)}
      />
    </div>
  )
}

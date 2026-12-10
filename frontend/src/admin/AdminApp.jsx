import { BrowserRouter as Router, Navigate, Routes, Route } from 'react-router-dom'
import AdminGuard from './AdminGuard'
import Login from './Login'
import OTPVerification from './OTPVerification'
import Dashboard from './Dashboard'
import CharityMgmt from './CharityMgmt'
import VendorMgmt from './VendorMgmt'
import UserMgmt from './UserMgmt'

const guarded = (page) => <AdminGuard>{page}</AdminGuard>

function App() {
  return (
    <Router>
      <Routes>
        <Route path="/admin/login" element={<Login />} />
        <Route path="/admin/otp" element={<OTPVerification />} />
        <Route path="/admin/dashboard" element={guarded(<Dashboard />)} />
        <Route path="/admin/charity" element={guarded(<CharityMgmt />)} />
        <Route path="/admin/vendor" element={guarded(<VendorMgmt />)} />
        <Route path="/admin/user" element={guarded(<UserMgmt />)} />
        <Route path="/admin" element={<Navigate to="/admin/dashboard" replace />} />
        <Route path="*" element={<Navigate to="/admin/dashboard" replace />} />
      </Routes>
    </Router>
  )
}

export default App

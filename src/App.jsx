import { BrowserRouter as Router, Routes, Route } from 'react-router-dom'
import Login from './admin/Login'
import OTPVerification from './admin/OTPVerification'
import Dashboard from './admin/Dashboard'
import CharityMgmt from './admin/CharityMgmt'
import VendorMgmt from './admin/VendorMgmt'
import UserMgmt from './admin/UserMgmt'

function App() {
  return (
    <Router>
      <Routes>
        <Route path="/admin/login" element={<Login />} />
        <Route path="/admin/otp" element={<OTPVerification />} />
        <Route path="/admin/dashboard" element={<Dashboard />} />
        <Route path="/admin/charity" element={<CharityMgmt />} />
        <Route path="/admin/vendor" element={<VendorMgmt />} />
        <Route path="/admin/user" element={<UserMgmt />} />
        <Route path="/" element={<Login />} />
      </Routes>
    </Router>
  )
}

export default App

import { BrowserRouter as Router, Routes, Route } from 'react-router-dom'
import Login from './Login'
import OTPVerification from './OTPVerification'
import Dashboard from './Dashboard'
import CharityMgmt from './CharityMgmt'
import VendorMgmt from './VendorMgmt'
import UserMgmt from './UserMgmt'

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
        <Route path="/admin" element={<Login />} />
        <Route path="/" element={<Login />} />
      </Routes>
    </Router>
  )
}

export default App

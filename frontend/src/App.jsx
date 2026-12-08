import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth/auth-context'
import AppLayout from './components/layout/AppLayout'
import LoadingState from './components/ui/LoadingState'
import AccountSettings from './pages/AccountSettings'
import Partners from './pages/Partners'
import Profile from './pages/Profile'
import RestrictedAccount from './pages/RestrictedAccount'
import Start from './pages/Start'
import VendorLayout from './components/vendor/VendorLayout'
import ClaimHistory from './pages/vendor/ClaimHistory'
import SurplusListing from './pages/vendor/SurplusListing'
import SurplusRequest from './pages/vendor/SurplusRequest'
import VendorProfile from './pages/vendor/VendorProfile'
import VendorSettings from './pages/vendor/VendorSettings'
import VendorPartners from './pages/vendor/VendorPartners'
import VendorDashboard from './pages/vendor/VendorDashboard'
import AvailableNow from './pages/recipient/AvailableNow'
import ListingDetail from './pages/recipient/ListingDetail'
import MyClaims from './pages/recipient/MyClaims'
import Saved from './pages/recipient/Saved'
import Settings from './pages/recipient/Settings'
import './pages/recipient/recipient.css'

export default function App() {
  const { user, loading } = useAuth()

  if (loading) return <LoadingState label="Opening Pegay..." />
  if (!user) return <Start />
  if (user.restriction) return <RestrictedAccount />

  if (user.role_name === 'vendor') {
    return (
      <Routes>
        <Route path="/vendor" element={<VendorLayout />}>
          <Route index element={<VendorDashboard />} />
          <Route path="listings" element={<SurplusListing />} />
          <Route path="requests" element={<SurplusRequest />} />
          <Route path="partners" element={<VendorPartners />} />
          <Route path="history" element={<ClaimHistory />} />
          <Route path="settings" element={<VendorSettings />} />
          <Route path="profile" element={<VendorProfile />} />
          <Route path="help" element={<Settings />} />
        </Route>
        <Route path="*" element={<Navigate to="/vendor" replace />} />
      </Routes>
    )
  }

  const only = (role, page) => (user.role_name === role ? page : <Navigate to="/available" replace />)

  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route path="/available" element={<AvailableNow />} />
        <Route path="/claims" element={<MyClaims />} />
        <Route path="/listings/:id" element={<ListingDetail />} />
        <Route path="/profile" element={<Profile />} />
        <Route path="/help" element={<Settings />} />
        <Route path="/saved" element={only('recipient', <Saved />)} />
        <Route path="/partners" element={only('charity', <Partners />)} />
        <Route path="/settings" element={user.role_name === 'charity' ? <AccountSettings /> : <Settings />} />
      </Route>
      <Route path="*" element={<Navigate to="/available" replace />} />
    </Routes>
  )
}

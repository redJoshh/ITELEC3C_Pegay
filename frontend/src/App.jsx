import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth/auth-context'
import AppLayout from './components/layout/AppLayout'
import LoadingState from './components/ui/LoadingState'
import AccountSettings from './pages/AccountSettings'
import Partners from './pages/Partners'
import Profile from './pages/Profile'
import RestrictedAccount from './pages/RestrictedAccount'
import Start from './pages/Start'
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

  const only = (role, page) => (user.role_name === role ? page : <Navigate to="/available" replace />)

  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route path="/available" element={<AvailableNow />} />
        <Route path="/claims" element={<MyClaims />} />
        <Route path="/listings/:id" element={<ListingDetail />} />
        <Route path="/profile" element={<Profile />} />
        <Route path="/saved" element={only('recipient', <Saved />)} />
        <Route path="/partners" element={only('charity', <Partners />)} />
        <Route path="/settings" element={user.role_name === 'charity' ? <AccountSettings /> : <Settings />} />
      </Route>
      <Route path="*" element={<Navigate to="/available" replace />} />
    </Routes>
  )
}

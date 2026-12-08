import { useEffect, useState } from 'react'
import { getCharitySettings } from '../api/charity'
import LoadingState from '../components/ui/LoadingState'
import ContactPersonTab from './settings/ContactPersonTab'
import DangerZoneTab from './settings/DangerZoneTab'
import LinkedVendorsTab from './settings/LinkedVendorsTab'
import NotificationsTab from './settings/NotificationsTab'
import OrganizationTab from './settings/OrganizationTab'

const tabs = [
  { key: 'organization', label: 'Organization', Tab: OrganizationTab },
  { key: 'contact', label: 'Contact Person', Tab: ContactPersonTab },
  { key: 'vendors', label: 'Linked Vendors', Tab: LinkedVendorsTab },
  { key: 'notifications', label: 'Notifications', Tab: NotificationsTab },
  { key: 'danger', label: 'Danger Zone', Tab: DangerZoneTab },
]

export default function AccountSettings() {
  const [tab, setTab] = useState('organization')
  const [settings, setSettings] = useState(null)

  useEffect(() => {
    getCharitySettings().then(setSettings)
  }, [])

  if (!settings) return <LoadingState />

  function tabClass(key) {
    if (tab !== key) return 'btn-outline-dark'
    return key === 'danger' ? 'btn-danger' : 'btn-success'
  }

  return (
    <div>
      <h1>Account Settings</h1>
      <div className="text-secondary mb-4">{tabs.find((item) => item.key === tab).label}</div>

      <div className="d-flex flex-wrap gap-2 mb-4">
        {tabs.map((item) => (
          <button key={item.key} className={`btn btn-sm rounded-pill px-4 ${tabClass(item.key)}`} onClick={() => setTab(item.key)}>
            {item.label}
          </button>
        ))}
      </div>

      {tabs.map(({ key, Tab }) => (
        <div key={key} className={tab === key ? '' : 'd-none'}>
          <Tab settings={settings} />
        </div>
      ))}
    </div>
  )
}

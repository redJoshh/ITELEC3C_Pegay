import AccountMgmt from './AccountMgmt'

const verified = { verified: 'True', pending: 'Pending', rejected: 'Rejected' }

const VendorMgmt = () => (
  <AccountMgmt
    role="vendor"
    title="Manage Vendors"
    noun="Vendor"
    placeholder="Enter Vendor Name"
    stats={['Total Vendors', 'Total Verified Vendor', 'Total Deactivated Vendor', 'Pending Verification']}
    columns={[
      { label: 'Name', value: (user) => user.vendor?.vendor_name },
      { label: 'Phone Number', value: (user) => user.phone_number },
      { label: 'Verified', value: (user) => verified[user.verification_status] },
    ]}
  />
)

export default VendorMgmt

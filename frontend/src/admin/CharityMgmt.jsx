import AccountMgmt from './AccountMgmt'

const verified = { verified: 'True', pending: 'Pending', rejected: 'Rejected' }

const CharityMgmt = () => (
  <AccountMgmt
    role="charity"
    title="Manage Charity Profile"
    noun="Charity"
    placeholder="Enter Charity Name"
    stats={['Total Charity', 'Total Verified Charity', 'Total Deactivated Account', 'Pending Verification']}
    columns={[
      { label: 'Name', value: (user) => user.charity?.charity_name },
      { label: 'Phone Number', value: (user) => user.phone_number },
      { label: 'Verified', value: (user) => verified[user.verification_status] },
    ]}
  />
)

export default CharityMgmt

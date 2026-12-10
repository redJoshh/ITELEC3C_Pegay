import AccountMgmt from './AccountMgmt'

const firstName = (user) => user.full_name?.split(' ').slice(0, -1).join(' ') || user.full_name
const lastName = (user) => (user.full_name?.includes(' ') ? user.full_name.split(' ').slice(-1)[0] : '')

const UserMgmt = () => (
  <AccountMgmt
    role="recipient"
    title="Manage Users"
    noun="User"
    placeholder="Enter User Name or Email"
    stats={['Total Users', 'Total Verified Account', 'Total Deactivated Account', 'Pending Account Verification']}
    columns={[
      { label: 'First Name', value: firstName },
      { label: 'Last Name', value: lastName },
      { label: 'Email', value: (user) => user.email },
      { label: 'Phone Number', value: (user) => user.phone_number },
    ]}
  />
)

export default UserMgmt

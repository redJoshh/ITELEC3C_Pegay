import { useState } from 'react'

const tabs = [
  { key: 'policies', label: 'Policies', icon: 'shield-check' },
  { key: 'agreement', label: 'User Agreement', icon: 'file-earmark-text' },
  { key: 'rules', label: 'Rules', icon: 'list-check' },
  { key: 'help', label: 'Help Center', icon: 'question-circle' },
]

const policies = [
  {
    title: 'Privacy policy',
    icon: 'shield-lock-fill',
    color: 'pg-green',
    items: [
      'We keep your name, email, phone number and the ID photo you uploaded so we can verify that you are a real person.',
      'Your location is only used when you press Use my location. It stays in your browser and is never saved on our servers.',
      'Vendors only see your name when you claim their food. They never see your email or ID.',
      'We do not sell or share your details with anyone outside Pegay.',
    ],
  },
  {
    title: 'Food safety policy',
    icon: 'egg-fried',
    color: 'pg-orange',
    items: [
      'Food on Pegay is surplus food given for free. Vendors are responsible for storing and handling it safely.',
      'Check the food before you eat it. If it looks or smells wrong, do not eat it and tell the vendor.',
      'If you have allergies, ask the vendor about the ingredients before you take the food.',
      'Pegay connects people with food but does not cook, store or inspect it.',
    ],
  },
]

const agreement = [
  ['Accepting the agreement', 'By creating an account you agree to this user agreement, our policies and the claiming rules. If you do not agree, please do not use Pegay.'],
  ['Who can use Pegay', 'You must give your real name and a valid ID. One person can only have one account.'],
  ['Claimed food', 'Food you claim is for you, your household or your organization. You may not sell it or trade it.'],
  ['Keeping your account safe', 'Keep your password and OTP codes private. You are responsible for anything done with your account.'],
  ['Restrictions and bans', 'Pegay may restrict or ban accounts that break the rules, give false details or treat vendors badly.'],
  ['Changes', 'We may update this agreement. We will tell you in the app when it changes. You can stop using Pegay at any time.'],
]

const rules = [
  {
    title: 'Before you claim',
    icon: 'search',
    items: ['Only claim food you will really pick up.', 'Claim one listing at a time and finish it first.', 'Partners only listings stay locked until they open to everyone.'],
  },
  {
    title: 'After you claim',
    icon: 'person-walking',
    items: ['Go to the vendor before the pickup window closes.', 'If you cannot make it, cancel your claim so someone else can take the food.', 'Bring your own container or bag when the vendor asks for one.'],
  },
  {
    title: 'At the pickup',
    icon: 'bag-check',
    items: ['Ask the vendor for the 4-digit pickup code and enter it on the listing.', 'Be polite to the vendor and their staff.', 'The food is for you, your household or your organization. Do not sell it.'],
  },
]

const penalties = [
  { violation: 'First missed pickup', result: 'Restricted for 24 hours', color: 'warning' },
  { violation: 'Second missed pickup', result: 'Restricted for 48 hours', color: 'warning' },
  { violation: 'Third missed pickup', result: 'Permanently banned', color: 'danger' },
  { violation: 'Fake details or more than one account', result: 'Account may be banned', color: 'danger' },
  { violation: 'Selling claimed food or being rude to vendors', result: 'Account may be restricted or banned', color: 'danger' },
]

const contacts = [
  { icon: 'envelope-fill', label: 'Email', value: 'support@pegay.test', href: 'mailto:support@pegay.test' },
  { icon: 'telephone-fill', label: 'Phone', value: '+63 917 000 0000', href: 'tel:+639170000000' },
  { icon: 'facebook', label: 'Facebook', value: 'Pegay PH' },
  { icon: 'geo-alt-fill', label: 'Office', value: 'Frassati Building, UST, España Blvd., Sampaloc, Manila' },
  { icon: 'clock-fill', label: 'Support hours', value: 'Monday to Saturday, 8:00 AM to 8:00 PM' },
]

const questions = [
  ['How do I claim food?', 'Go to Available Now, open a listing and tap Claim this listing. Then walk to the vendor before the timer runs out.'],
  ['Where do I get the pickup code?', 'The vendor gives you the 4-digit code when you collect the food. Enter it on the listing page to finish the pickup.'],
  ['Why is a listing locked?', 'It is in the partners only window, so linked charities can claim it first. Its details show when it opens to everyone.'],
  ['Can I cancel a claim?', 'Yes. Open the listing and tap Cancel claim. The food opens up for others straight away.'],
  ['Why is my account restricted?', 'You claimed food but did not enter the pickup code before the window closed. Wait for the timer to end or talk to the vendor.'],
  ['How do I save a vendor?', 'Open one of their listings and tap Save vendor next to their name. You can see all saved vendors in the Saved tab.'],
  ['Why are the distances wrong?', 'Distances start from the Frassati Building, UST. Tap Use my location on Available Now to measure from where you are.'],
]

export default function Settings() {
  const [tab, setTab] = useState('policies')

  return (
    <div>
      <h1>Help &amp; Policies</h1>
      <div className="text-secondary mb-3">{tabs.find((item) => item.key === tab).label}</div>

      <div className="d-flex flex-wrap gap-2 mb-3">
        {tabs.map((item) => (
          <button key={item.key} className={`btn btn-sm rounded-pill px-4 ${tab === item.key ? 'btn-success' : 'btn-outline-dark'}`} onClick={() => setTab(item.key)}>
            <i className={`bi bi-${item.icon} me-2`}></i>
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'policies' && <Policies />}
      {tab === 'agreement' && <Agreement />}
      {tab === 'rules' && <Rules />}
      {tab === 'help' && <Help />}
    </div>
  )
}

function Policies() {
  return (
    <div className="row g-4">
      {policies.map((policy) => (
        <div className="col-lg-6" key={policy.title}>
          <div className="card p-4 h-100">
            <div className="d-flex align-items-center gap-3 mb-4">
              <span className={`vendor-tile ${policy.color}`}>
                <i className={`bi bi-${policy.icon}`}></i>
              </span>
              <div>
                <h2 className="h5 fw-bold mb-0">{policy.title}</h2>
                <div className="small text-secondary">Last updated December 2026</div>
              </div>
            </div>
            <ul className="list-unstyled d-flex flex-column gap-3 mb-0">
              {policy.items.map((item) => (
                <li key={item} className="d-flex gap-2">
                  <i className="bi bi-check-circle-fill text-success"></i>
                  <span>{item}</span>
                </li>
              ))}
            </ul>
          </div>
        </div>
      ))}
    </div>
  )
}

function Agreement() {
  return (
    <div className="card p-4 p-md-5 mx-auto" style={{ maxWidth: 860 }}>
      <div className="text-center mb-4">
        <i className="bi bi-file-earmark-text fs-1 text-success"></i>
        <h2 className="h4 fw-bold mt-2 mb-1">Pegay User Agreement</h2>
        <div className="small text-secondary">Effective December 2026</div>
      </div>
      {agreement.map(([title, text], i) => (
        <div key={title} className="border-top py-3">
          <h3 className="h6 fw-bold">
            {i + 1}. {title}
          </h3>
          <p className="text-secondary mb-0">{text}</p>
        </div>
      ))}
      <div className="alert alert-success d-flex align-items-center gap-2 small mb-0 mt-3">
        <i className="bi bi-patch-check-fill fs-5"></i>
        You accepted this agreement when you created your account.
      </div>
    </div>
  )
}

function Rules() {
  return (
    <div className="d-flex flex-column gap-4">
      <div className="row g-4">
        {rules.map((group, i) => (
          <div className="col-lg-4" key={group.title}>
            <div className="card p-4 h-100">
              <div className="d-flex align-items-center gap-3 mb-3">
                <span className="vendor-tile pg-green">
                  <i className={`bi bi-${group.icon}`}></i>
                </span>
                <div>
                  <div className="pg-tiny">Step {i + 1}</div>
                  <h2 className="h5 fw-bold mb-0">{group.title}</h2>
                </div>
              </div>
              {group.items.map((item) => (
                <div key={item} className="d-flex gap-2 py-2 border-top">
                  <i className="bi bi-check-lg text-success"></i>
                  <span>{item}</span>
                </div>
              ))}
            </div>
          </div>
        ))}
      </div>

      <div className="card p-4">
        <div className="pg-tiny mb-3">What happens if you break a rule</div>
        <table className="table align-middle mb-0">
          <thead>
            <tr>
              <th>Violation</th>
              <th>What happens</th>
            </tr>
          </thead>
          <tbody>
            {penalties.map((row) => (
              <tr key={row.violation}>
                <td>{row.violation}</td>
                <td>
                  <span className={`badge rounded-pill bg-${row.color}-subtle text-${row.color}-emphasis`}>{row.result}</span>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="alert alert-warning d-flex align-items-center gap-2 small mb-0">
        <i className="bi bi-info-circle-fill"></i>
        A missed pickup means you claimed food but did not enter the pickup code before the window closed.
      </div>
    </div>
  )
}

function Help() {
  return (
    <div className="row g-4">
      <div className="col-lg-8">
        <div className="card p-4">
          <div className="pg-tiny mb-3">Frequently asked questions</div>
          <div className="accordion accordion-flush" id="faq">
            {questions.map(([question, answer], i) => (
              <div className="accordion-item" key={question}>
                <h2 className="accordion-header">
                  <button className="accordion-button collapsed fw-bold small" data-bs-toggle="collapse" data-bs-target={`#faq-${i}`}>
                    {question}
                  </button>
                </h2>
                <div id={`faq-${i}`} className="accordion-collapse collapse" data-bs-parent="#faq">
                  <div className="accordion-body small text-secondary">{answer}</div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="col-lg-4 d-flex flex-column gap-4">
        <div className="card p-4">
          <div className="pg-tiny mb-3">Contact Pegay</div>
          {contacts.map((contact) => (
            <div key={contact.label} className="d-flex align-items-center gap-3 small py-2">
              <i className={`bi bi-${contact.icon} fs-4 text-success`}></i>
              <div>
                <div className="fw-bold">{contact.label}</div>
                {contact.href ? <a href={contact.href}>{contact.value}</a> : <div className="text-secondary">{contact.value}</div>}
              </div>
            </div>
          ))}
        </div>
        <div className="alert alert-warning d-flex gap-2 small mb-0">
          <i className="bi bi-info-circle-fill"></i>
          <span>For a problem with a pickup, call the vendor first. Their number is on the listing page.</span>
        </div>
      </div>
    </div>
  )
}

import { useState } from 'react'
import { useAuth } from '../../auth/auth-context'
import { contacts, help } from './helpContent'

const tabs = [
  { key: 'policies', label: 'Policies', icon: 'shield-check' },
  { key: 'agreement', label: 'User Agreement', icon: 'file-earmark-text' },
  { key: 'rules', label: 'Rules', icon: 'list-check' },
  { key: 'help', label: 'Help Center', icon: 'question-circle' },
]

export default function Settings() {
  const { user } = useAuth()
  const [tab, setTab] = useState('policies')
  const content = help[user.role_name]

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

      {tab === 'policies' && <Policies policies={content.policies} />}
      {tab === 'agreement' && <Agreement agreement={content.agreement} />}
      {tab === 'rules' && <Rules rules={content.rules} penalties={content.penalties} note={content.note} />}
      {tab === 'help' && <Help questions={content.questions} tip={content.tip} />}
    </div>
  )
}

function Policies({ policies }) {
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

function Agreement({ agreement }) {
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

function Rules({ rules, penalties, note }) {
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
        {note}
      </div>
    </div>
  )
}

function Help({ questions, tip }) {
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
          <span>{tip}</span>
        </div>
      </div>
    </div>
  )
}

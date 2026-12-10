import { useState } from 'react'
import { approveCharity, declineCharity, getVendor, linkCharity, moveCharityUp, unlinkCharity } from '../../api/vendor'
import ConfirmModal from '../../components/ui/ConfirmModal'
import LoadingState from '../../components/ui/LoadingState'
import { useToast } from '../../components/ui/toast-context'
import PageHead from '../../components/vendor/PageHead'
import StatRow from '../../components/vendor/StatRow'
import useLive from '../../hooks/useLive'
import { pickupText } from '../../utils/format'
import { fmtDay } from '../../utils/vendor'

const steps = [
  'A verified charity asks to link with you, or you link one yourself. Nobody becomes a partner without your say.',
  'When you post surplus, your partners see it first during the charity window.',
  'The first in line is your preferred partner. Move a partner up to change the order.',
  'A partner can set a regular pickup with you, like daily at 7:00 PM, from their side.',
]

export default function VendorPartners() {
  const toast = useToast()
  const { data, setData } = useLive(getVendor, 30)
  const [search, setSearch] = useState('')
  const [linking, setLinking] = useState(false)
  const [unlinking, setUnlinking] = useState(null)

  if (!data) return <LoadingState />

  const partners = data.partners.filter((partner) => partner.charity_name.toLowerCase().includes(search.toLowerCase()))
  const total = (key) => data.partners.reduce((sum, partner) => sum + partner[key], 0)

  function run(action, charityId, title, message) {
    action(charityId)
      .then((fresh) => {
        setData(fresh)
        toast.success(title, message)
      })
      .catch((err) => toast.error('Could not update', err.message))
      .finally(() => {
        setLinking(false)
        setUnlinking(null)
      })
  }

  return (
    <div>
      <PageHead title="Partners" hint="Charities that get your surplus food first." search={search} onSearch={setSearch} placeholder="Search a charity...">
        <button className="btn btn-success rounded-pill px-4" disabled={data.other_charities.length === 0} title={data.other_charities.length === 0 ? 'Every verified charity is already your partner' : ''} onClick={() => setLinking(true)}>
          <i className="bi bi-plus-lg me-2"></i>Link a charity
        </button>
      </PageHead>

      <StatRow
        items={[
          { icon: 'patch-check-fill', label: 'Charity partners', value: data.partners.length },
          { icon: 'calendar-check-fill', label: 'Regular pickups', value: data.partners.filter((partner) => partner.pick_up_mode === 'standing').length },
          { icon: 'bag-heart-fill', label: 'Pickups by partners', value: total('donations') },
          { icon: 'basket2-fill', label: 'Servings given to partners', value: total('servings') },
        ]}
      />

      <div className="row g-4">
        <div className="col-lg-8">
          {data.requests.map((request) => (
            <div key={request.charity_id} className="card border-warning p-4 mb-3 pg-pop">
              <div className="d-flex flex-wrap align-items-center gap-3">
                <span className="vendor-letter">{request.charity_name[0]}</span>
                <div className="flex-grow-1">
                  <div className="pg-tiny">Wants to be your partner</div>
                  <div className="fw-bold fs-5 lh-sm">
                    {request.charity_name}
                    <i className="bi bi-patch-check-fill text-success fs-6 ms-2" title="Verified by Pegay"></i>
                  </div>
                  <div className="small text-secondary">
                    {request.organization_type} · {request.service_area} · {request.registration_number}
                  </div>
                </div>
                <button className="btn btn-outline-danger rounded-pill px-3" onClick={() => run(declineCharity, request.charity_id, 'Request declined', `${request.charity_name} was not added.`)}>
                  Decline
                </button>
                <button className="btn btn-success rounded-pill px-4" onClick={() => run(approveCharity, request.charity_id, 'Partner approved', `${request.charity_name} now sees your food first.`)}>
                  <i className="bi bi-check-lg me-2"></i>Approve
                </button>
              </div>
            </div>
          ))}

          {partners.length === 0 && <div className="empty-box">{data.partners.length === 0 ? 'No partner yet. Press Link a charity so they get your food first.' : 'No partner matches your search.'}</div>}

          {partners.map((partner) => (
            <div key={partner.charity_id} className="card pg-lift p-4 mb-3">
              <div className="d-flex flex-wrap align-items-start gap-3">
                <span className="vendor-letter">{partner.charity_name[0]}</span>
                <div className="flex-grow-1">
                  <div className="fw-bold fs-5 lh-sm">
                    {partner.charity_name}
                    <i className="bi bi-patch-check-fill text-success fs-6 ms-2" title="Verified by Pegay"></i>
                  </div>
                  <div className="small text-secondary">
                    {partner.organization_type} · {partner.service_area} · {partner.registration_number}
                  </div>
                </div>
                <span className={`badge rounded-pill ${partner.priority_order === 1 ? 'pg-green' : 'border text-body'}`}>{partner.priority_order === 1 ? 'First in line' : `#${partner.priority_order} in line`}</span>
              </div>

              <div className="row gx-4 mt-3">
                <div className="col-md-6">
                  <div className="pg-row">
                    <span className="text-secondary text-nowrap">Regular pickup</span>
                    <span className="text-end">{pickupText(partner)}</span>
                  </div>
                  <div className="pg-row">
                    <span className="text-secondary">Pickups so far</span>
                    <span className="fw-bold">{partner.donations}</span>
                  </div>
                  <div className="pg-row">
                    <span className="text-secondary">Last pickup</span>
                    <span>{partner.last_pickup ? fmtDay(partner.last_pickup) : 'None yet'}</span>
                  </div>
                </div>
                <div className="col-md-6">
                  <div className="pg-row">
                    <span className="text-secondary text-nowrap">Contact person</span>
                    <span className="text-end">{partner.contact_name}</span>
                  </div>
                  <div className="pg-row">
                    <span className="text-secondary">Role</span>
                    <span>{partner.contact_role}</span>
                  </div>
                  <div className="pg-row">
                    <span className="text-secondary">Phone</span>
                    <a href={`tel:${partner.phone_number}`}>{partner.phone_number}</a>
                  </div>
                </div>
              </div>

              <div className="d-flex gap-2 mt-3">
                {partner.priority_order > 1 && (
                  <button className="btn btn-outline-dark btn-sm rounded-pill" onClick={() => run(moveCharityUp, partner.charity_id, 'Order changed', `${partner.charity_name} moved up the line.`)}>
                    <i className="bi bi-arrow-up me-2"></i>Move up the line
                  </button>
                )}
                <button className="btn btn-light btn-sm rounded-pill text-danger" onClick={() => setUnlinking(partner)}>
                  Unlink
                </button>
              </div>
            </div>
          ))}
        </div>

        <div className="col-lg-4">
          <div className="card p-4">
            <div className="pg-tiny mb-3">How partners work</div>
            {steps.map((step, i) => (
              <div key={step} className="d-flex align-items-start gap-3 small mb-2">
                <span className="pg-num">{i + 1}</span>
                <span>{step}</span>
              </div>
            ))}
          </div>
        </div>
      </div>

      {linking && <LinkCharityForm charities={data.other_charities} onCancel={() => setLinking(false)} onDone={(id) => run(linkCharity, id, 'Charity linked', 'They now see your listings during the charity window.')} />}

      <ConfirmModal
        open={Boolean(unlinking)}
        title={`Unlink ${unlinking?.charity_name}?`}
        message="They stop getting your listings first, and any regular pickup with them is removed."
        confirmText="Unlink"
        onConfirm={() => run(unlinkCharity, unlinking.charity_id, 'Unlinked', `${unlinking.charity_name} is no longer a partner.`)}
        onCancel={() => setUnlinking(null)}
      />
    </div>
  )
}

function LinkCharityForm({ charities, onCancel, onDone }) {
  const [charityId, setCharityId] = useState(charities[0].charity_id)

  return (
    <>
      <div className="modal-backdrop show"></div>
      <div className="modal d-block">
        <div className="modal-dialog modal-dialog-centered">
          <div className="modal-content">
            <div className="modal-header">
              <h5 className="modal-title fw-bold">Link a verified charity</h5>
              <button type="button" className="btn-close" onClick={onCancel}></button>
            </div>
            <div className="modal-body">
              <label className="form-label">Which charity?</label>
              <select className="form-select" value={charityId} onChange={(e) => setCharityId(Number(e.target.value))}>
                {charities.map((charity) => (
                  <option key={charity.charity_id} value={charity.charity_id}>
                    {charity.charity_name} · {charity.service_area}
                  </option>
                ))}
              </select>
              <div className="small text-secondary mt-2">Only charities verified by Pegay show up here.</div>
            </div>
            <div className="modal-footer">
              <button className="btn btn-outline-dark rounded-pill" onClick={onCancel}>
                Cancel
              </button>
              <button className="btn btn-success rounded-pill px-4" onClick={() => onDone(charityId)}>
                Link this charity
              </button>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}

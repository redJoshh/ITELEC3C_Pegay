import { useEffect, useState } from 'react'
import Sidebar from './components/Sidebar'
import StatsCard from './components/StatsCard'
import { dashboard } from './api'
import './Dashboard.css'

const barColors = ['#FF6B6B', '#4DD4AC', '#FFD93D', '#A78BFA']
const outcomeSlices = [
  { key: 'picked_up', label: 'Picked up', color: '#4DD4AC' },
  { key: 'expired', label: 'Expired', color: '#6C5DD3' },
  { key: 'cancelled', label: 'Cancelled', color: '#4E78F5' },
]

// The last 28 days of `listings_over_time`, as four weekly bars.
function weeklyBars(days = []) {
  const recent = days.slice(-28)
  return [0, 1, 2, 3].map((week) => {
    const slice = recent.slice(week * 7, week * 7 + 7)
    const start = slice[0]?.date
    return {
      label: start ? new Date(`${start}T00:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '',
      count: slice.reduce((total, day) => total + day.count, 0),
    }
  })
}

// SVG pie slices for the listing outcomes (a lone slice is drawn as a full circle).
function pieSlices(outcomes = {}) {
  const total = outcomeSlices.reduce((sum, slice) => sum + (outcomes[slice.key] || 0), 0)
  let angle = -Math.PI / 2
  return outcomeSlices.map((slice) => {
    const value = outcomes[slice.key] || 0
    const share = total ? value / total : 0
    const start = angle
    angle += share * 2 * Math.PI
    const point = (a) => `${100 + 80 * Math.cos(a)} ${100 + 80 * Math.sin(a)}`
    const path = share >= 0.9999 ? null : `M 100 100 L ${point(start)} A 80 80 0 ${share > 0.5 ? 1 : 0} 1 ${point(angle)} Z`
    return { ...slice, value, share, path }
  })
}

const Dashboard = () => {
  const [data, setData] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    const load = () =>
      dashboard()
        .then((body) => {
          setData(body)
          setError('')
        })
        .catch((err) => setError(err.message))
    load()
    const timer = setInterval(load, 60000)
    return () => clearInterval(timer)
  }, [])

  const stats = data?.stats || {}
  const bars = weeklyBars(data?.listings_over_time)
  const highest = Math.max(1, ...bars.map((bar) => bar.count))
  const slices = pieSlices(data?.outcomes)
  const hasOutcomes = slices.some((slice) => slice.value > 0)
  const value = (n) => (data ? n ?? 0 : '—')

  return (
    <div className="admin-layout">
      <Sidebar />
      <div className="main-content">
        <h1 className="page-title">Dashboard</h1>

        {error && <div className="alert alert-danger py-2 small">{error}</div>}
        
        <div className="stats-grid">
          <StatsCard title="Active Listing" value={value(stats.active_listings)} color="#67B044" />
          <StatsCard title="Total Listing Redirected" value={value(stats.total_redirected)} color="#FFA726" />
          <StatsCard title="Claimed by Charity Partners" value={value(stats.claimed_by_charities)} color="#67B044" />
          <StatsCard title="Pending Pickups" value={value(stats.pending_pickups)} color="#FF6B6B" />
        </div>

        <div className="charts-container">
          <div className="chart-box">
            <h3 className="chart-title">Lisiting Posted</h3>
            <div className="chart-placeholder">
              <div className="bar-chart">
                {bars.map((bar, index) => (
                  <div
                    key={index}
                    className="bar"
                    title={`Week of ${bar.label}: ${bar.count} listing${bar.count === 1 ? '' : 's'}`}
                    style={{ height: `${Math.max(2, (bar.count / highest) * 100)}%`, backgroundColor: barColors[index] }}
                  ></div>
                ))}
              </div>
            </div>
            <div className="d-flex justify-content-around small text-secondary px-4">
              {bars.map((bar, index) => (
                <span key={index}>
                  {bar.label} · {bar.count}
                </span>
              ))}
            </div>
          </div>

          <div className="chart-box">
            <h3 className="chart-title">Listing Outcomes</h3>
            <div className="chart-placeholder">
              <div className="pie-chart">
                <svg width="200" height="200" viewBox="0 0 200 200">
                  <circle cx="100" cy="100" r="80" fill={hasOutcomes ? slices.find((slice) => slice.share >= 0.9999)?.color || '#8BE4FF' : '#E5E7EB'} />
                  {slices.map((slice) => slice.path && slice.share > 0 && <path key={slice.key} d={slice.path} fill={slice.color} />)}
                </svg>
                <div className="legend">
                  {slices.map((slice) => (
                    <div key={slice.key} className="legend-item">
                      <span className="legend-color" style={{ backgroundColor: slice.color }}></span>
                      <span className="small">
                        {slice.label}: {slice.value}
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="summary-section">
          <h3 className="summary-title">Summary</h3>
          <div className="table-responsive">
            <table className="summary-table">
              <thead>
                <tr>
                  <th>Top Ranking Vendor</th>
                  <th>Number of Charities Connected</th>
                  <th>Number of Food Donations Made</th>
                </tr>
              </thead>
              <tbody>
                {data && data.top_vendors.length === 0 && (
                  <tr>
                    <td colSpan="3">No pickups yet.</td>
                  </tr>
                )}
                {(data?.top_vendors || []).map((item) => (
                  <tr key={item.vendor_id}>
                    <td>{item.vendor_name}</td>
                    <td>{item.charities}</td>
                    <td>{item.donations}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  )
}

export default Dashboard

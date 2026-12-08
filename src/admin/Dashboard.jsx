import React from 'react'
import Sidebar from './components/Sidebar'
import StatsCard from './components/StatsCard'
import './Dashboard.css'

const Dashboard = () => {
  const summaryData = [
    { vendor: "Quicky's Pizza", charities: 12, donations: 67 },
    { vendor: "Donjan's Tenola", charities: 5, donations: 45 },
    { vendor: "Jarvey's Sisig and Pulutan", charities: 3, donations: 30 },
  ]

  return (
    <div className="admin-layout">
      <Sidebar />
      <div className="main-content">
        <h1 className="page-title">Dashboard</h1>
        
        <div className="stats-grid">
          <StatsCard title="Active Listing" value="20" color="#67B044" />
          <StatsCard title="Total Listing Redirected" value="13" color="#FFA726" />
          <StatsCard title="Claimed by Charity Partners" value="10" color="#67B044" />
          <StatsCard title="Pending Pickups" value="5" color="#FF6B6B" />
        </div>

        <div className="charts-container">
          <div className="chart-box">
            <h3 className="chart-title">Lisiting Posted</h3>
            <div className="chart-placeholder">
              {/* Bar chart placeholder */}
              <div className="bar-chart">
                <div className="bar" style={{ height: '60%', backgroundColor: '#FF6B6B' }}></div>
                <div className="bar" style={{ height: '40%', backgroundColor: '#4DD4AC' }}></div>
                <div className="bar" style={{ height: '50%', backgroundColor: '#FFD93D' }}></div>
                <div className="bar" style={{ height: '70%', backgroundColor: '#A78BFA' }}></div>
              </div>
            </div>
          </div>

          <div className="chart-box">
            <h3 className="chart-title">Listing Outcomes</h3>
            <div className="chart-placeholder">
              {/* Pie chart placeholder */}
              <div className="pie-chart">
                <svg width="200" height="200" viewBox="0 0 200 200">
                  <circle cx="100" cy="100" r="80" fill="#8BE4FF" />
                  <path d="M 100 100 L 100 20 A 80 80 0 0 1 180 100 Z" fill="#6C5DD3" />
                  <path d="M 100 100 L 180 100 A 80 80 0 0 1 150 170 Z" fill="#4E78F5" />
                  <path d="M 100 100 L 150 170 A 80 80 0 0 1 100 20 Z" fill="#4DD4AC" />
                </svg>
                <div className="legend">
                  <div className="legend-item">
                    <span className="legend-color" style={{ backgroundColor: '#8BE4FF' }}></span>
                  </div>
                  <div className="legend-item">
                    <span className="legend-color" style={{ backgroundColor: '#6C5DD3' }}></span>
                  </div>
                  <div className="legend-item">
                    <span className="legend-color" style={{ backgroundColor: '#4E78F5' }}></span>
                  </div>
                  <div className="legend-item">
                    <span className="legend-color" style={{ backgroundColor: '#4DD4AC' }}></span>
                  </div>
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
                {summaryData.map((item, index) => (
                  <tr key={index}>
                    <td>{item.vendor}</td>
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

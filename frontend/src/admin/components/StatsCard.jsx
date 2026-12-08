import React from 'react'
import './StatsCard.css'

const StatsCard = ({ title, value, color }) => {
  return (
    <div className="stats-card">
      <h6 className="stats-title">{title}</h6>
      <h2 className="stats-value" style={{ color }}>{value}</h2>
    </div>
  )
}

export default StatsCard

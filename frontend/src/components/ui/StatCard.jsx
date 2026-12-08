export default function StatCard({ value, label, color = 'success', bordered }) {
  return (
    <div className={`card h-100 ${bordered ? `border-${color}` : ''}`}>
      <div className="card-body px-4">
        <div className={`fs-3 fw-bold lh-sm text-${color}`}>{value}</div>
        <div className="small text-secondary fw-semibold">{label}</div>
      </div>
    </div>
  )
}

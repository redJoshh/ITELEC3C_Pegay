export default function StatRow({ items }) {
  return (
    <div className="row g-3 mb-4">
      {items.map((item) => (
        <div className="col-6 col-xl-3" key={item.label}>
          <div className="card pg-lift position-relative h-100 p-3 px-4">
            <span className="stat-icon bg-success-subtle text-success-emphasis">
              <i className={`bi bi-${item.icon}`}></i>
            </span>
            <div className="fs-3 fw-bold lh-sm">{item.value}</div>
            <div className="small text-secondary fw-semibold">{item.label}</div>
          </div>
        </div>
      ))}
    </div>
  )
}

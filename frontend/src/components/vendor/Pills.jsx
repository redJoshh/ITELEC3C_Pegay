export default function Pills({ options, value, onChange }) {
  return (
    <div className="d-flex flex-wrap gap-2">
      {options.map(([key, label, count]) => (
        <button key={key} className={`btn rounded-pill px-3 ${value === key ? 'btn-success' : 'btn-outline-dark'}`} onClick={() => onChange(key)}>
          {label}
          {count !== undefined && <span className={`badge rounded-pill ms-2 ${value === key ? 'bg-white text-success' : 'text-bg-light border'}`}>{count}</span>}
        </button>
      ))}
    </div>
  )
}

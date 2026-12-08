export default function PageHead({ title, hint, search, onSearch, placeholder = 'Search...', children }) {
  return (
    <div className="row g-3 align-items-center mb-4">
      <div className="col-lg">
        <h1 className="text-success">{title}</h1>
        <p className="text-secondary mb-0">{hint}</p>
      </div>
      {onSearch && (
        <div className="col-lg-4 position-relative">
          <i className="bi bi-search search-icon"></i>
          <input className="form-control rounded-pill py-2 ps-5" type="search" placeholder={placeholder} value={search} onChange={(e) => onSearch(e.target.value)} />
        </div>
      )}
      {children && <div className="col-lg-auto d-flex flex-wrap gap-2">{children}</div>}
    </div>
  )
}

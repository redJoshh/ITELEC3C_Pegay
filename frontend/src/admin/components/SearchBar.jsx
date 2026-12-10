import './SearchBar.css'

const SearchBar = ({ placeholder = "Search...", value, onChange }) => {
  return (
    <div className="search-bar-container">
      <input 
        type="text" 
        className="search-input" 
        placeholder={placeholder}
        {...(onChange ? { value: value ?? '', onChange: (e) => onChange(e.target.value) } : {})}
      />
      <svg className="search-icon" width="20" height="20" viewBox="0 0 20 20" fill="none">
        <path d="M9 17A8 8 0 1 0 9 1a8 8 0 0 0 0 16zM19 19l-4.35-4.35" stroke="#999" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
      </svg>
    </div>
  )
}

export default SearchBar

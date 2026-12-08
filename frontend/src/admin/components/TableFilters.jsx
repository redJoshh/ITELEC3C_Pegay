import React, { useState, useRef, useEffect } from 'react'
import '../styles/TableFilters.css'

const TableFilters = ({ 
  onKeywordChange,
  filterConfig = [],
  checkboxFilters = [],
  onApplyFilters,
  viewMode = 'active',
  onViewModeChange,
  placeholder = "Search...",
  sortOrder = 'asc',
  onSortChange
}) => {
  const [filterValues, setFilterValues] = useState({})
  const [checkboxValues, setCheckboxValues] = useState({})
  const [keyword, setKeyword] = useState('')
  const [isFilterOpen, setIsFilterOpen] = useState(false)
  const filterDropdownRef = useRef(null)

  // Close dropdown when clicking outside
  useEffect(() => {
    const handleClickOutside = (event) => {
      if (filterDropdownRef.current && !filterDropdownRef.current.contains(event.target)) {
        setIsFilterOpen(false)
      }
    }

    document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [])

  const handleFilterChange = (filterName, value) => {
    setFilterValues(prev => ({ ...prev, [filterName]: value }))
  }

  const handleCheckboxChange = (checkboxName, checked) => {
    setCheckboxValues(prev => ({ ...prev, [checkboxName]: checked }))
  }

  const handleKeywordChange = (value) => {
    setKeyword(value)
    if (onKeywordChange) {
      onKeywordChange(value)
    }
  }

  const handleApply = () => {
    if (onApplyFilters) {
      onApplyFilters({
        keyword,
        filters: filterValues,
        checkboxes: checkboxValues
      })
    }
    setIsFilterOpen(false)
  }

  const handleRevert = () => {
    setFilterValues({})
    setCheckboxValues({})
    if (onApplyFilters) {
      onApplyFilters({
        keyword,
        filters: {},
        checkboxes: {}
      })
    }
  }

  return (
    <div className="table-filters">
      <div className="filters-row">
        {/* Search Input - First */}
        <div className="filter-item search-container">
          <input
            type="text"
            className="search-input"
            placeholder={placeholder}
            value={keyword}
            onChange={(e) => handleKeywordChange(e.target.value)}
          />
        </div>

        {/* Filter Button with Dropdown - Second */}
        <div className="filter-item filter-dropdown-container" ref={filterDropdownRef}>
          <button 
            className={`filter-toggle-btn ${isFilterOpen ? 'active' : ''}`}
            onClick={() => setIsFilterOpen(!isFilterOpen)}
          >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
            </svg>
            Filters
          </button>

          {/* Filter Dropdown Panel */}
          {isFilterOpen && (
            <div className="filter-dropdown-panel">
              <div className="filter-panel-content">
                {/* Dynamic Filter Dropdowns */}
                {filterConfig.map((filter) => (
                  <div key={filter.name} className="filter-panel-group">
                    <label className="filter-label">{filter.label}</label>
                    <select
                      className="filter-panel-select"
                      value={filterValues[filter.name] || ''}
                      onChange={(e) => handleFilterChange(filter.name, e.target.value)}
                    >
                      <option value="">All</option>
                      {filter.options.map((option) => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  </div>
                ))}

                {/* Checkbox Filters */}
                {checkboxFilters.length > 0 && (
                  <div className="filter-panel-checkboxes">
                    {checkboxFilters.map((checkbox) => (
                      <label key={checkbox.name} className="filter-checkbox-label">
                        <input
                          type="checkbox"
                          checked={checkboxValues[checkbox.name] || false}
                          onChange={(e) => handleCheckboxChange(checkbox.name, e.target.checked)}
                        />
                        <span>{checkbox.label}</span>
                      </label>
                    ))}
                  </div>
                )}

                {/* Action Buttons */}
                <div className="filter-panel-actions">
                  <button className="filter-revert-btn" onClick={handleRevert}>
                    Revert
                  </button>
                  <button className="filter-apply-btn" onClick={handleApply}>
                    Apply
                  </button>
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Sort Buttons - Third */}
        <div className="filter-item sort-buttons">
          <button
            className={`sort-btn ${sortOrder === 'asc' ? 'active' : ''}`}
            onClick={() => onSortChange && onSortChange('asc')}
            title="Sort Ascending"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <line x1="12" y1="5" x2="12" y2="19" />
              <polyline points="19 12 12 19 5 12" />
            </svg>
            ASC
          </button>
          <button
            className={`sort-btn ${sortOrder === 'desc' ? 'active' : ''}`}
            onClick={() => onSortChange && onSortChange('desc')}
            title="Sort Descending"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <line x1="12" y1="19" x2="12" y2="5" />
              <polyline points="19 12 12 5 5 12" />
            </svg>
            DESC
          </button>
        </div>

        {/* Pagination - Fourth */}
        <div className="filter-item pagination-container">
          <select className="pagination-select">
            <option value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </select>
        </div>

        {/* Archive Toggle - Right Side */}
        {onViewModeChange && (
          <div className="filter-item archive-container">
            <button
              className={`archive-toggle-btn ${viewMode === 'archive' ? 'active' : ''}`}
              onClick={() => onViewModeChange(viewMode === 'active' ? 'archive' : 'active')}
              title={viewMode === 'active' ? 'View Archive' : 'View Active'}
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <polyline points="21 8 21 21 3 21 3 8" />
                <rect x="1" y="3" width="22" height="5" />
                <line x1="10" y1="12" x2="14" y2="12" />
              </svg>
              {viewMode === 'active' ? 'Archive' : 'Active'}
            </button>
          </div>
        )}
      </div>
    </div>
  )
}

export default TableFilters

export default function LoadingState({ label = 'Loading...' }) {
  return (
    <div className="d-flex flex-column align-items-center justify-content-center text-secondary" style={{ minHeight: '60vh' }}>
      <div className="spinner-border text-success mb-2"></div>
      <div>{label}</div>
    </div>
  )
}

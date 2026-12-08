import { initials } from '../../utils/format'

export default function Avatar({ name = '', src, size = 38 }) {
  const style = { width: size, height: size, fontSize: size * 0.38 }

  if (src) return <img src={src} alt={name} className="rounded-circle object-fit-cover" style={style} />

  return (
    <span className="rounded-circle bg-success text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style={style}>
      {initials(name)}
    </span>
  )
}

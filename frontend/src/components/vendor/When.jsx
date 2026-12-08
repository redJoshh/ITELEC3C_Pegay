import { fmtTime } from '../../utils/format'
import { fmtDay } from '../../utils/vendor'

export default function When({ date }) {
  if (!date) return <span className="text-secondary">Not yet</span>

  return (
    <>
      <div className="text-nowrap">{fmtDay(date)}</div>
      <div className="small text-secondary text-nowrap">{fmtTime(date)}</div>
    </>
  )
}

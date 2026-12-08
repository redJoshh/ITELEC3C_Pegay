import { useEffect, useState } from 'react'

export default function CountUp({ value }) {
  const [shown, setShown] = useState(0)

  useEffect(() => {
    const start = performance.now()
    let frame = requestAnimationFrame(function tick(time) {
      const progress = Math.min(1, (time - start) / 900)
      setShown(Math.round(value * (1 - (1 - progress) ** 3)))
      if (progress < 1) frame = requestAnimationFrame(tick)
    })
    return () => cancelAnimationFrame(frame)
  }, [value])

  return shown
}

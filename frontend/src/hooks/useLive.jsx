import { useEffect, useState } from 'react'

export default function useLive(load, seconds, id) {
  const [data, setData] = useState(null)
  const [error, setError] = useState(null)
  const [tick, setTick] = useState(0)

  useEffect(() => {
    const run = () => load(id).then((result) => { setData(result); setError(null) }, setError)
    run()
    const timer = setInterval(run, seconds * 1000)
    return () => clearInterval(timer)
  }, [load, seconds, id, tick])

  return { data, setData, error, loading: !data && !error, reload: () => setTick(tick + 1) }
}

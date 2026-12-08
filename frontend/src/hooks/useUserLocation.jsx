import { useEffect, useRef, useState } from 'react'

const FRASSATI = { lat: 14.6087, lng: 120.9922 }
const options = { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 }

const problems = {
  1: 'Location is blocked for this site. Click the icon at the left of the address bar, set Location to Allow, then try again.',
  2: 'Your device could not find your location. On Windows, turn on Settings > Privacy & security > Location, then try again.',
  3: 'Finding your location took too long. Try again.',
}

const toSpot = (p) => ({ lat: p.coords.latitude, lng: p.coords.longitude })

export default function useUserLocation() {
  const [location, setLocation] = useState(FRASSATI)
  const [status, setStatus] = useState('off')
  const watch = useRef(null)

  useEffect(() => () => navigator.geolocation?.clearWatch(watch.current), [])

  function locate() {
    return new Promise((resolve) => {
      if (!navigator.geolocation) return resolve({ error: 'This browser cannot share your location.' })
      setStatus('asking')
      navigator.geolocation.getCurrentPosition(
        (p) => {
          setLocation(toSpot(p))
          setStatus('on')
          resolve({ spot: toSpot(p) })
          if (watch.current === null) {
            watch.current = navigator.geolocation.watchPosition((next) => setLocation(toSpot(next)), () => {}, options)
          }
        },
        (e) => {
          setStatus('off')
          resolve({ error: problems[e.code] || e.message })
        },
        options,
      )
    })
  }

  function reset() {
    navigator.geolocation?.clearWatch(watch.current)
    watch.current = null
    setLocation(FRASSATI)
    setStatus('off')
    return FRASSATI
  }

  return { location, status, locate, reset }
}

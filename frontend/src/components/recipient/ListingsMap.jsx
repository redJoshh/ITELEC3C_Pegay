import { useEffect } from 'react'
import { MapContainer, Marker, TileLayer, Tooltip, useMap } from 'react-leaflet'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { fmtCountdown, fmtDistance, ms, urgency, walkMinutes } from '../../utils/format'

const key = import.meta.env.VITE_MAPTILER_KEY
const osm = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
const tiles = key
  ? { url: `https://api.maptiler.com/maps/streets-v2/{z}/{x}/{y}.png?key=${key}`, attribution: `&copy; <a href="https://www.maptiler.com/copyright/">MapTiler</a> ${osm}`, tileSize: 512, zoomOffset: -1 }
  : { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attribution: osm }

const pin = (color) => L.divIcon({ className: '', html: `<span class="pin" style="background:${color}"></span>`, iconSize: [34, 34], iconAnchor: [17, 34] })

const pins = { green: pin('#5fb336'), yellow: pin('#ece84f'), orange: pin('#ffbe45'), red: pin('#ff4444') }

const me = L.divIcon({
  className: '',
  html: '<span class="me-pin"><span class="me-ring"></span><span class="me-dot"></span><span class="me-label">You</span></span>',
  iconSize: [30, 30],
  iconAnchor: [15, 15],
})

function Controls({ spot }) {
  const map = useMap()

  useEffect(() => {
    const observer = new ResizeObserver(() => map.invalidateSize())
    observer.observe(map.getContainer())
    return () => observer.disconnect()
  }, [map])

  useEffect(() => {
    if (spot) map.flyTo([spot.lat, spot.lng], 16)
  }, [spot, map])

  return (
    <div className="map-zoom" onClick={(e) => e.stopPropagation()}>
      <button onClick={() => map.zoomIn()}><i className="bi bi-plus-lg"></i></button>
      <button onClick={() => map.zoomOut()}><i className="bi bi-dash-lg"></i></button>
    </div>
  )
}

export default function ListingsMap({ listings = [], user, single, now, onPinClick, onMapClick, flyTo, height = 360 }) {
  const center = single ? [single.lat, single.lng] : [user.lat, user.lng]

  return (
    <div className="map-wrap" style={{ height }} onClick={onMapClick}>
      <MapContainer center={center} zoom={single ? 16 : 15} zoomControl={false} style={{ height: '100%' }}>
        <TileLayer {...tiles} />
        <Controls spot={flyTo} />
        {single && <Marker position={center} icon={pins.green} />}
        {user && <Marker position={[user.lat, user.lng]} icon={me} zIndexOffset={1000} />}
        {listings.map((l) => (
          <Marker key={l.listing_id} position={[l.vendor.lat, l.vendor.lng]} icon={pins[urgency(ms(l.pickup_end) - now)]} eventHandlers={{ click: () => onPinClick(l) }}>
            <Tooltip direction="top" offset={[0, -36]} className="pin-tip">
              <div className="fw-bold">{l.vendor.vendor_name}</div>
              <div className="small mb-2">{l.food_name}</div>
              <div className="d-flex gap-2 small">
                <span className="chip chip-red"><i className="bi bi-clock"></i> {fmtCountdown(ms(l.pickup_end) - now)}</span>
                <span className="chip chip-green"><i className="bi bi-person-walking"></i> {walkMinutes(l.distance)} min, {fmtDistance(l.distance)}</span>
              </div>
              <div className="small text-success fw-bold mt-2">Click the pin to open <i className="bi bi-chevron-right"></i></div>
            </Tooltip>
          </Marker>
        ))}
      </MapContainer>
    </div>
  )
}

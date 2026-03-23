<template>
  <div ref="mapEl" class="race-map" @click.stop @mousedown.stop></div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

// Leaflet's default icon URLs break with bundlers — point them at the CDN
delete L.Icon.Default.prototype._getIconUrl
L.Icon.Default.mergeOptions({
  iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
  iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
  shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png'
})

const props = defineProps({
  latitude:  { type: Number, required: true },
  longitude: { type: Number, required: true },
  zoom:      { type: Number, default: 14 }
})

const mapEl = ref(null)
let map = null

function init() {
  if (!mapEl.value || map) return
  map = L.map(mapEl.value)
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://osm.org/copyright">OpenStreetMap</a> contributors'
  }).addTo(map)
  const latlng = L.latLng(props.latitude, props.longitude)
  map.setView(latlng, props.zoom)
  L.marker(latlng).addTo(map)
}

onMounted(init)

// Re-centre if coordinates change
watch(() => [props.latitude, props.longitude], ([lat, lng]) => {
  if (!map) return
  const latlng = L.latLng(lat, lng)
  map.setView(latlng, props.zoom)
  map.eachLayer(l => { if (l instanceof L.Marker) map.removeLayer(l) })
  L.marker(latlng).addTo(map)
})

onUnmounted(() => {
  map?.remove()
  map = null
})
</script>

<style scoped>
.race-map {
  width: 100%;
  height: 300px;
  border-radius: var(--radius);
  border: 1px solid var(--border);
  /* Leaflet sets z-index on its own layers; keep it below modals */
  z-index: 0;
}
</style>

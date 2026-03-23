<template>
  <div>
    <!-- Race header -->
    <div v-if="race" class="race-hero">
      <div class="container">
        <h1 class="race-hero-title">{{ race.name }}</h1>
        <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-top:0.5rem;">
          <span :class="['badge', statusClass]">{{ statusLabel }}</span>
          <span v-if="isOngoing" class="live-dot" title="Live updates active"></span>
          <span style="color:var(--text-dim); font-size:0.9rem;">
            {{ formatDate(race.start) }} → {{ formatDate(race.finish) }}
            <span v-if="race.address"> · {{ race.address }}</span>
          </span>
        </div>
      </div>
    </div>

    <div class="container page" style="padding-top:1.5rem;">
      <div v-if="loading" class="loading"><span class="spinner"></span> Loading race data…</div>
      <div v-else-if="error" class="alert alert-error">{{ error }}</div>

      <div v-else class="race-body">
        <!-- Left: results -->
        <div class="race-main">
          <div v-if="isUpcoming" class="alert" style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);color:#fcd34d;margin-bottom:1rem;">
            Race starts {{ formatDate(race.start) }}
          </div>
          <div v-else-if="!isOngoing" class="alert alert-info" style="margin-bottom:1rem;">
            Race finished {{ formatDate(race.finish) }}
          </div>

          <!-- Results table -->
          <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
              <span style="font-weight:600;">Results</span>
              <span style="color:var(--text-dim); font-size:0.8rem;">Updated {{ updatedAt }}</span>
            </div>
            <div class="table-wrap">
              <table v-if="hasEvents">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Team</th>
                    <th>Total</th>
                    <th v-for="n in maxLaps" :key="n">Lap {{ n }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="runner in processedRunners"
                    :key="runner.numberid"
                    :class="{ 'row-flash': flashSet.has(runner.numberid) }"
                  >
                    <td>{{ runner.number }}</td>
                    <td>{{ runner.name }}</td>
                    <td>
                      <span v-if="runner.teamname">
                        <span class="team-dot" :style="teamDotStyle(runner.teamname)"></span>
                        {{ runner.teamname }}
                      </span>
                      <span v-else style="color:var(--text-dim)">—</span>
                    </td>
                    <td>
                      <span v-if="runner.total !== null" class="time-total" :data-tip="runner.speedTip">
                        {{ formatDuration(runner.total) }}
                      </span>
                      <span v-else class="time-expected">
                        {{ runner.expected_time ? `~${runner.expected_time} min` : '—' }}
                      </span>
                    </td>
                    <!-- Recorded splits -->
                    <td v-for="(split, i) in runner.splits" :key="i">
                      <span class="time-split" :data-tip="splitTip(split, race.lap_length)">
                        {{ formatDuration(split) }}
                      </span>
                    </td>
                    <!-- Next lap cell: live counter if runner is active, otherwise empty -->
                    <td v-if="runner.currentLapSecs !== null">
                      <span class="time-live">{{ formatDurationTenths(runner.currentLapSecs) }}</span>
                    </td>
                    <!-- Remaining empty cells -->
                    <td v-for="n in (maxLaps - runner.splits.length - (runner.currentLapSecs !== null ? 1 : 0))" :key="'e'+n"></td>
                  </tr>
                </tbody>
              </table>

              <!-- Pre-race: no events yet -->
              <table v-else>
                <thead>
                  <tr>
                    <th>#</th><th>Name</th><th>Team</th>
                    <th>Expected laps</th><th>Expected time (min)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="runner in processedRunners" :key="runner.numberid">
                    <td>{{ runner.number }}</td>
                    <td>{{ runner.name }}</td>
                    <td>
                      <span v-if="runner.teamname">
                        <span class="team-dot" :style="teamDotStyle(runner.teamname)"></span>
                        {{ runner.teamname }}
                      </span>
                      <span v-else style="color:var(--text-dim)">—</span>
                    </td>
                    <td>{{ runner.expected_laps ?? '—' }}</td>
                    <td>{{ runner.expected_time ?? '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div style="padding:0.75rem 1.25rem; border-top:1px solid var(--border); color:var(--text-dim); font-size:0.8rem;">
              {{ processedRunners.length }} runner{{ processedRunners.length !== 1 ? 's' : '' }}
            </div>
          </div>
        </div>

        <!-- Right: description + info + map -->
        <div class="race-sidebar">
          <div class="card">
            <h2 style="font-size:1.4rem; font-weight:700; margin-bottom:0.75rem;">{{ race.name }}</h2>
            <div v-if="race.description" class="desc" v-html="formatDescription(race.description)"></div>
          </div>
          <div class="card">
            <div class="card-title">Race info</div>
            <table style="font-size:0.85rem;">
              <tr><td style="color:var(--text-dim);padding:0.3rem 0.5rem 0.3rem 0;">Start</td><td>{{ formatDate(race.start) }}</td></tr>
              <tr><td style="color:var(--text-dim);padding:0.3rem 0.5rem 0.3rem 0;">Finish</td><td>{{ formatDate(race.finish) }}</td></tr>
              <tr v-if="race.address"><td style="color:var(--text-dim);padding:0.3rem 0.5rem 0.3rem 0;">Address</td><td>{{ race.address }}</td></tr>
              <tr v-if="race.lap_length"><td style="color:var(--text-dim);padding:0.3rem 0.5rem 0.3rem 0;">Lap</td><td>{{ race.lap_length }} km</td></tr>
            </table>
          </div>
          <RaceMap v-if="race.latitude && race.longitude"
            :latitude="Number(race.latitude)"
            :longitude="Number(race.longitude)"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api'
import { teamDotStyle as _teamDotStyle } from '../composables/useTeamColor'
import { renderMarkdown } from '../composables/useMarkdown'
import RaceMap from '../components/RaceMap.vue'

const route = useRoute()
const raceid = route.params.id

const race = ref(null)
const runners = ref([])
const loading = ref(true)
const error = ref(null)
const updatedAt = ref('—')

// Ticks every second to drive the live lap counter
const now = ref(Date.now())

// numberid → event count from the previous fetch, used to detect new laps
const prevEventCounts = new Map()
// Set of numberids currently showing the flash animation
const flashSet = ref(new Set())

let eventSource = null
let pollInterval = null
let tickInterval = null
let flashTimer = null

// ── Status ────────────────────────────────────────────────────────────────────

const isOngoing = computed(() => {
  if (!race.value) return false
  const n = Date.now()
  return n >= new Date(race.value.start.replace(' ', 'T') + 'Z').getTime() &&
         n <= new Date(race.value.finish.replace(' ', 'T') + 'Z').getTime()
})
const isUpcoming = computed(() => {
  if (!race.value) return false
  return Date.now() < new Date(race.value.start.replace(' ', 'T') + 'Z').getTime()
})
const statusClass = computed(() => {
  if (isOngoing.value) return 'badge-ongoing'
  if (isUpcoming.value) return 'badge-upcoming'
  return 'badge-finished'
})
const statusLabel = computed(() => {
  if (isOngoing.value) return 'Ongoing'
  if (isUpcoming.value) return 'Upcoming'
  return 'Finished'
})

// ── Data processing ───────────────────────────────────────────────────────────

const hasEvents = computed(() => runners.value.some(r => r.events.length > 0))

const maxLaps = computed(() => {
  let max = 0
  for (const r of processedRunners.value) {
    // Count recorded splits plus one extra slot if the runner has an active counter
    const cols = r.splits.length + (r.currentLapSecs !== null ? 1 : 0)
    if (cols > max) max = cols
  }
  return max
})

const processedRunners = computed(() => {
  const nowSecs = now.value / 1000

  return runners.value.map(runner => {
    const evts = [...runner.events].sort((a, b) => parseTimestamp(a.timestamp) - parseTimestamp(b.timestamp))
    const splits = []
    let total = null
    let speedTip = null
    let currentLapSecs = null  // time since last event, counting up live

    if (evts.length >= 1) {
      const firstSecs = parseTimestamp(evts[0].timestamp)
      const lastSecs  = parseTimestamp(evts[evts.length - 1].timestamp)
      total = lastSecs - firstSecs

      for (let i = 0; i < evts.length - 1; i++) {
        splits.push(parseTimestamp(evts[i + 1].timestamp) - parseTimestamp(evts[i].timestamp))
      }

      // Only show live counter if the race is ongoing, the last event is not
      // a finish (type 2), and the last event timestamp is in the past
      const lastEvent = evts[evts.length - 1]
      if (isOngoing.value && lastEvent.type !== 2) {
        const elapsed = nowSecs - lastSecs
        currentLapSecs = elapsed >= 0 ? elapsed : null
      }

      if (race.value?.lap_length && splits.length > 0) {
        const kmh   = (splits.length * race.value.lap_length / total * 3600).toFixed(1)
        const minkm = (total / 60 / (splits.length * race.value.lap_length)).toFixed(1)
        speedTip = `${kmh} km/h · ${minkm} min/km`
      }
    }

    return { ...runner, splits, total, speedTip, currentLapSecs }
  })
})

// ── Fetch + flash detection ───────────────────────────────────────────────────

async function fetchTimes() {
  try {
    const { data } = await api.get(`/races/${raceid}/times`)

    // Detect which runners gained new events since last fetch
    const newlyUpdated = new Set()
    const isFirstFetch = prevEventCounts.size === 0

    for (const runner of data.runners) {
      const prev = prevEventCounts.get(runner.numberid) ?? -1
      const curr = runner.events.length
      if (!isFirstFetch && curr > prev) {
        newlyUpdated.add(runner.numberid)
      }
      prevEventCounts.set(runner.numberid, curr)
    }

    race.value    = data.race
    runners.value = data.runners
    updatedAt.value = new Date().toLocaleTimeString()

    // Trigger flash on updated rows
    if (newlyUpdated.size > 0) {
      clearTimeout(flashTimer)
      flashSet.value = newlyUpdated
      // Animation duration is 1.8s — clear the set after it finishes
      flashTimer = setTimeout(() => { flashSet.value = new Set() }, 1800)
    }
  } catch (e) {
    error.value = 'Failed to load race data'
  } finally {
    loading.value = false
  }
}

// ── Live updates via SSE ──────────────────────────────────────────────────────

function startLiveUpdates() {
  eventSource = new EventSource(`/api/races/${raceid}/stream`)
  eventSource.onmessage = (e) => {
    if (e.data === 'update') fetchTimes()
  }
  eventSource.onerror = () => {
    eventSource?.close()
    eventSource = null
    pollInterval = setInterval(fetchTimes, 10000)
  }
}

// ── Lifecycle ─────────────────────────────────────────────────────────────────

onMounted(async () => {
  await fetchTimes()
  if (isOngoing.value) {
    startLiveUpdates()
    tickInterval = setInterval(() => { now.value = Date.now() }, 100)
  }
})

onUnmounted(() => {
  eventSource?.close()
  clearInterval(pollInterval)
  clearInterval(tickInterval)
  clearTimeout(flashTimer)
})

// ── Helpers ───────────────────────────────────────────────────────────────────

// DB timestamps are stored as UTC "YYYY-MM-DD HH:MM:SS".
// Append Z so the browser treats them as UTC, not local time.
function parseTimestamp(ts) {
  if (!ts) return 0
  return new Date(ts.replace(' ', 'T') + 'Z').getTime() / 1000
}

function formatDate(dt) {
  if (!dt) return '—'
  return new Date(dt.replace(' ', 'T') + 'Z').toLocaleString()
}

function formatDuration(secs) {
  if (secs === null || secs === undefined || secs < 0) return '—'
  const h = Math.floor(secs / 3600)
  const m = Math.floor((secs % 3600) / 60)
  const s = Math.floor(secs % 60)
  const mm = String(m).padStart(2, '0')
  const ss = String(s).padStart(2, '0')
  return h > 0 ? `${h}:${mm}:${ss}` : `${mm}:${ss}`
}

function formatDurationTenths(secs) {
  if (secs === null || secs === undefined || secs < 0) return '—'
  const h = Math.floor(secs / 3600)
  const m = Math.floor((secs % 3600) / 60)
  const s = Math.floor(secs % 60)
  const t = Math.floor((secs % 1) * 10)
  const mm = String(m).padStart(2, '0')
  const ss = String(s).padStart(2, '0')
  return h > 0 ? `${h}:${mm}:${ss}.${t}` : `${mm}:${ss}.${t}`
}

function splitTip(secs, lapLength) {
  if (!lapLength || !secs) return null
  const kmh   = (lapLength / secs * 3600).toFixed(1)
  const minkm = (secs / 60 / lapLength).toFixed(1)
  return `${kmh} km/h · ${minkm} min/km`
}

function formatDescription(desc) {
  return renderMarkdown(desc)
}

function teamDotStyle(name) {
  return _teamDotStyle(name)
}
</script>

<style scoped>
.race-hero {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 2rem 0 1.5rem;
}
.race-hero-title {
  font-size: 2.5rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  line-height: 1.1;
}
.race-body {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 1.5rem;
  align-items: start;
}
@media (max-width: 900px) {
  .race-body { grid-template-columns: 1fr; }
}

/* Markdown rendered description */
.desc :deep(h1), .desc :deep(h2), .desc :deep(h3) { font-size: 1rem; font-weight: 600; margin: 0.6rem 0 0.2rem; }
.desc :deep(p) { color: var(--text-dim); font-size: 0.875rem; margin-bottom: 0.3rem; }
.desc :deep(p:first-child) { margin-top: 0; }
.desc :deep(a) { color: var(--accent); }
.desc :deep(ul), .desc :deep(ol) { color: var(--text-dim); font-size: 0.875rem; padding-left: 1.25rem; margin-bottom: 0.3rem; }
.desc :deep(code) { background: var(--surface2); padding: 0.1em 0.35em; border-radius: 3px; font-size: 0.85em; }
.desc :deep(pre) { background: var(--surface2); padding: 0.75rem; border-radius: var(--radius); overflow-x: auto; margin-bottom: 0.5rem; }
.desc :deep(blockquote) { border-left: 3px solid var(--border); padding-left: 0.75rem; color: var(--text-dim); margin: 0.5rem 0; }
.desc :deep(hr) { border: none; border-top: 1px solid var(--border); margin: 0.75rem 0; }

/* Row flash: bright highlight that fades back to normal */
@keyframes row-flash {
  0%   { background: rgba(79, 142, 247, 0.35); }
  30%  { background: rgba(79, 142, 247, 0.25); }
  100% { background: transparent; }
}
.row-flash td {
  animation: row-flash 1.8s ease-out forwards;
}

/* Live lap counter — subtle green tint to distinguish from recorded splits */
.time-live {
  color: var(--success);
  font-variant-numeric: tabular-nums;
  font-size: 0.875rem;
  letter-spacing: 0.01em;
}
</style>

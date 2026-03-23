<template>
  <div class="container page">
    <div class="page-header">
      <h1>Races</h1>
      <p>All scheduled and completed races</p>
    </div>

    <div v-if="loading" class="loading"><span class="spinner"></span> Loading races…</div>
    <div v-else-if="error" class="alert alert-error">{{ error }}</div>
    <div v-else-if="races.length === 0" class="alert alert-info">
      No races defined yet. Add one in the <RouterLink to="/admin/races">admin interface</RouterLink>.
    </div>
    <div v-else>
      <RouterLink
        v-for="race in races"
        :key="race.id"
        :to="`/race/${race.id}`"
        class="race-card"
        style="display:block; color: inherit; text-decoration: none;"
      >
        <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.5rem;">
          <h2>{{ race.name }}</h2>
          <span :class="['badge', statusClass(race)]">{{ statusLabel(race) }}</span>
        </div>
        <div class="meta">
          {{ formatDate(race.start) }} → {{ formatDate(race.finish) }}
          <span v-if="race.address"> · {{ race.address }}</span>
        </div>
        <div class="desc" v-html="formatDescription(race.description)"></div>
        <RaceMap v-if="race.latitude && race.longitude"
          :latitude="Number(race.latitude)"
          :longitude="Number(race.longitude)"
          :zoom="13"
          style="margin-top:1rem;"
          @click.prevent
        />
      </RouterLink>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../api'
import { renderMarkdown } from '../composables/useMarkdown'
import RaceMap from '../components/RaceMap.vue'

const races = ref([])
const loading = ref(true)
const error = ref(null)

onMounted(async () => {
  try {
    const { data } = await api.get('/races')
    races.value = data
  } catch (e) {
    error.value = 'Failed to load races'
  } finally {
    loading.value = false
  }
})

function parseDate(dt) {
  if (!dt) return 0
  return new Date(dt.replace(' ', 'T') + 'Z').getTime()
}

function statusClass(race) {
  const now = Date.now()
  const start = parseDate(race.start)
  const finish = parseDate(race.finish)
  if (now >= start && now <= finish) return 'badge-ongoing'
  if (now < start) return 'badge-upcoming'
  return 'badge-finished'
}

function statusLabel(race) {
  const now = Date.now()
  const start = parseDate(race.start)
  const finish = parseDate(race.finish)
  if (now >= start && now <= finish) return 'Ongoing'
  if (now < start) return 'Upcoming'
  return 'Finished'
}

function formatDate(dt) {
  if (!dt) return '—'
  return new Date(dt.replace(' ', 'T') + 'Z').toLocaleString()
}

function formatDescription(desc) {
  return renderMarkdown(desc)
}
</script>

<style scoped>
/* Never underline the whole card on hover — only the race title */
.race-card { text-decoration: none !important; }
.race-card:hover h2 { text-decoration: underline; }

.desc :deep(h1), .desc :deep(h2), .desc :deep(h3) { font-size: 0.95rem; font-weight: 600; margin: 0.4rem 0 0.15rem; }
.desc :deep(p) { color: var(--text-dim); font-size: 0.875rem; margin-bottom: 0.2rem; }
.desc :deep(a) { color: var(--accent); }
.desc :deep(ul), .desc :deep(ol) { color: var(--text-dim); font-size: 0.875rem; padding-left: 1.25rem; }
.desc :deep(code) { background: var(--surface2); padding: 0.1em 0.35em; border-radius: 3px; font-size: 0.85em; }
</style>

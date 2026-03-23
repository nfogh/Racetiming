<template>
  <div>
    <div class="section-header">
      <h2>Events</h2>
      <div style="display:flex;gap:0.5rem;align-items:center;">
        <select v-model="filterRace" class="btn btn-ghost btn-sm" style="padding:0.3rem 0.6rem;">
          <option value="">All races</option>
          <option v-for="r in races" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
        <button class="btn btn-primary btn-sm" @click="openAdd">+ Add event</button>
      </div>
    </div>

    <div v-if="loading" class="loading"><span class="spinner"></span> Loading…</div>
    <div v-else-if="error" class="alert alert-error">{{ error }}</div>
    <div v-else class="card" style="padding:0;overflow:hidden;">
      <div v-if="selected.size > 0" class="bulk-bar">
        <span>{{ selected.size }} selected</span>
        <button class="btn btn-danger btn-sm" @click="showBulkDelete=true">Delete selected</button>
        <button class="btn btn-ghost btn-sm" @click="clearSelection">Clear</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:2rem;">
                <input type="checkbox" :checked="allSelected" :indeterminate="someSelected" @change="toggleAll" />
              </th>
              <th>ID</th><th>Timestamp</th><th>ms</th><th>Type</th><th>Bib #</th><th>Runner</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="events.length === 0">
              <td colspan="8" style="color:var(--text-dim);text-align:center;padding:2rem;">No events</td>
            </tr>
            <tr v-for="e in events" :key="e.id" :class="{ 'row-selected': selected.has(e.id) }">
              <td><input type="checkbox" :checked="selected.has(e.id)" @change="toggleRow(e.id)" /></td>
              <td style="color:var(--text-dim);">{{ e.id }}</td>
              <td>{{ e.timestamp }}</td>
              <td>{{ e.msecs }}</td>
              <td>
                <span :class="e.event === 1 ? 'badge badge-ongoing' : 'badge badge-finished'" style="font-size:0.7rem;">
                  {{ e.event === 1 ? 'Lap/Start' : 'Finish' }}
                </span>
              </td>
              <td>{{ e.number }}</td>
              <td>{{ e.runnername }}</td>
              <td>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(e)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" title="Add event"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-group">
        <label>Bib number *</label>
        <select v-model="form.numberid">
          <option value="">— select —</option>
          <option v-for="n in numbers" :key="n.id" :value="n.id">#{{ n.number }} — {{ n.runnername }} ({{ n.racename }})</option>
        </select>
      </div>
      <div class="form-group">
        <label>Timestamp *</label>
        <div style="display:flex; gap:0.5rem; align-items:center;">
          <DateTimePicker v-model="form.timestamp" style="flex:1;" />
          <button type="button" class="btn btn-ghost btn-sm" @click="setNow" style="white-space:nowrap;">Now</button>
        </div>
      </div>
      <div class="form-group"><label>Milliseconds</label><input v-model="form.msecs" type="number" placeholder="0" /></div>
      <div class="form-group">
        <label>Event type *</label>
        <select v-model="form.event">
          <option value="1">1 — Lap / Start</option>
          <option value="2">2 — Finish</option>
        </select>
      </div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete event" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Delete event <strong>#{{ delTarget?.id }}</strong> ({{ delTarget?.timestamp }})?</p>
    </ModalDialog>

    <ModalDialog v-if="showBulkDelete" title="Delete events" confirm-label="Delete" :busy="saving"
      @close="showBulkDelete=false" @confirm="doBulkDelete">
      <p>Delete <strong>{{ selected.size }}</strong> selected event{{ selected.size !== 1 ? 's' : '' }}? This cannot be undone.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import DateTimePicker from '../../components/DateTimePicker.vue'
import { useBulkSelect } from '../../composables/useBulkSelect'

const events = ref([])
const races = ref([])
const numbers = ref([])
const filterRace = ref('')
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const showBulkDelete = ref(false)
const delTarget = ref(null)
const emptyForm = () => ({ numberid: '', timestamp: '', msecs: 0, event: '1' })
const form = ref(emptyForm())

const { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems } = useBulkSelect(events)

async function load() {
  loading.value = true
  try {
    const params = filterRace.value ? { raceid: filterRace.value } : {}
    const [ev, r, n] = await Promise.all([
      api.get('/admin/events', { params }),
      api.get('/admin/races'),
      api.get('/admin/numbers')
    ])
    events.value = ev.data; races.value = r.data; numbers.value = n.data
    syncToItems()
  } catch { error.value = 'Failed to load data' }
  finally { loading.value = false }
}
onMounted(load)
watch(filterRace, () => { clearSelection(); load() })

function openAdd() { form.value = emptyForm(); formError.value = null; showModal.value = true }

function setNow() {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')
  // Store as UTC "YYYY-MM-DD HH:MM:SS" to match DB format
  form.value.timestamp =
    `${now.getUTCFullYear()}-${pad(now.getUTCMonth()+1)}-${pad(now.getUTCDate())} ` +
    `${pad(now.getUTCHours())}:${pad(now.getUTCMinutes())}:${pad(now.getUTCSeconds())}`
}
function confirmDelete(e) { delTarget.value = e; showDelete.value = true }

async function save() {
  if (!form.value.numberid || !form.value.timestamp) { formError.value = 'Number and timestamp required'; return }
  saving.value = true; formError.value = null
  try {
    await api.post('/admin/events', { ...form.value, event: Number(form.value.event), msecs: Number(form.value.msecs) })
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/events/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

async function doBulkDelete() {
  saving.value = true
  try {
    await Promise.all([...selected.value].map(id => api.delete(`/admin/events/${id}`)))
    showBulkDelete.value = false; clearSelection(); await load()
  } catch { error.value = 'Bulk delete failed' }
  finally { saving.value = false }
}
</script>

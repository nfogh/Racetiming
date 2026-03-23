<template>
  <div>
    <div class="section-header">
      <h2>Races</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Add race</button>
    </div>

    <div v-if="loading" class="loading"><span class="spinner"></span> Loading…</div>
    <div v-else-if="error" class="alert alert-error">{{ error }}</div>
    <div v-else class="card" style="padding:0;overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th><th>Name</th><th>Start</th><th>Finish</th>
              <th>Address</th><th>Lap (km)</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="races.length === 0">
              <td colspan="7" style="color:var(--text-dim);text-align:center;padding:2rem;">No races yet</td>
            </tr>
            <tr v-for="r in races" :key="r.id">
              <td style="color:var(--text-dim);">{{ r.id }}</td>
              <td><RouterLink :to="`/race/${r.id}`">{{ r.name }}</RouterLink></td>
              <td>{{ fmt(r.start) }}</td>
              <td>{{ fmt(r.finish) }}</td>
              <td>{{ r.address || '—' }}</td>
              <td>{{ r.lap_length ?? '—' }}</td>
              <td style="white-space:nowrap;">
                <button class="btn btn-ghost btn-sm" @click="openEdit(r)">Edit</button>
                <button class="btn btn-danger btn-sm" style="margin-left:0.4rem;" @click="confirmDelete(r)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add/Edit modal -->
    <ModalDialog v-if="showModal" :title="editing ? 'Edit race' : 'Add race'"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-group"><label>Name *</label><input v-model="form.name" required /></div>
      <div class="form-group">
        <label>Description <span style="color:var(--text-dim);font-weight:normal;">— Markdown supported</span></label>
        <textarea v-model="form.description"></textarea>
      </div>
      <div class="form-group"><label>Address</label><input v-model="form.address" /></div>
      <div class="form-group"><label>Start</label><DateTimePicker v-model="form.start" /></div>
      <div class="form-group"><label>Finish</label><DateTimePicker v-model="form.finish" /></div>
      <div class="form-row-3">
        <div class="form-group"><label>Lap length (km) <span style="color:var(--text-dim);font-weight:normal;">(0 if not applicable)</span></label><input v-model="form.lap_length" type="number" step="0.01" placeholder="0" /></div>
        <div class="form-group"><label>Latitude</label><input v-model="form.latitude" type="number" step="any" /></div>
        <div class="form-group"><label>Longitude</label><input v-model="form.longitude" type="number" step="any" /></div>
      </div>
    </ModalDialog>

    <!-- Delete confirm -->
    <ModalDialog v-if="showDelete" title="Delete race" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Delete race <strong>{{ delTarget?.name }}</strong>? This cannot be undone.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import DateTimePicker from '../../components/DateTimePicker.vue'

const races = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const editing = ref(null)
const delTarget = ref(null)

const emptyForm = () => ({ name: '', description: '', address: '', start: '', finish: '', lap_length: '', latitude: '', longitude: '' })
const form = ref(emptyForm())

async function load() {
  try { races.value = (await api.get('/admin/races')).data }
  catch { error.value = 'Failed to load races' }
  finally { loading.value = false }
}
onMounted(load)

function openAdd() { editing.value = null; form.value = emptyForm(); formError.value = null; showModal.value = true }
function openEdit(r) {
  editing.value = r
  form.value = { name: r.name, description: r.description || '', address: r.address || '',
    start: r.start || '', finish: r.finish || '', lap_length: r.lap_length ?? '',
    latitude: r.latitude ?? '', longitude: r.longitude ?? '' }
  formError.value = null
  showModal.value = true
}
function confirmDelete(r) { delTarget.value = r; showDelete.value = true }

async function save() {
  if (!form.value.name) { formError.value = 'Name is required'; return }
  saving.value = true; formError.value = null
  try {
    const payload = { ...form.value,
      lap_length: form.value.lap_length !== '' ? Number(form.value.lap_length) : null,
      latitude: form.value.latitude !== '' ? Number(form.value.latitude) : null,
      longitude: form.value.longitude !== '' ? Number(form.value.longitude) : null }
    if (editing.value) await api.put(`/admin/races/${editing.value.id}`, payload)
    else await api.post('/admin/races', payload)
    showModal.value = false
    await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/races/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

function fmt(dt) { return dt ? new Date(dt).toLocaleString() : '—' }
</script>

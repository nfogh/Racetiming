<template>
  <div>
    <div class="section-header">
      <h2>Bib Numbers</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Assign number</button>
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
              <th>ID</th><th>Number</th><th>Runner</th><th>Race</th><th>Team</th><th>Exp. laps</th><th>Exp. time (min)</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="numbers.length === 0">
              <td colspan="9" style="color:var(--text-dim);text-align:center;padding:2rem;">No numbers assigned yet</td>
            </tr>
            <tr v-for="n in numbers" :key="n.id" :class="{ 'row-selected': selected.has(n.id) }">
              <td><input type="checkbox" :checked="selected.has(n.id)" @change="toggleRow(n.id)" /></td>
              <td style="color:var(--text-dim);">{{ n.id }}</td>
              <td><strong>{{ n.number }}</strong></td>
              <td>{{ n.runnername }}</td>
              <td>{{ n.racename }}</td>
              <td>
                <span v-if="n.teamid">
                  <span class="team-dot" :style="teamDotStyle(teamName(n.teamid))"></span>
                  {{ teamName(n.teamid) }}
                </span>
                <span v-else style="color:var(--text-dim)">—</span>
              </td>
              <td>{{ n.expected_laps ?? '—' }}</td>
              <td>{{ n.expected_time ?? '—' }}</td>
              <td style="white-space:nowrap;">
                <button class="btn btn-ghost btn-sm" @click="openEdit(n)">Edit</button>
                <button class="btn btn-danger btn-sm" style="margin-left:0.4rem;" @click="confirmDelete(n)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" :title="editing ? 'Edit number' : 'Assign number'"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-row">
        <div class="form-group">
          <label>Race *</label>
          <select v-model="form.raceid" @change="form.teamid = ''">
            <option value="">— select —</option>
            <option v-for="r in races" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
        </div>
        <div class="form-group">
          <label>Runner *</label>
          <select v-model="form.runnerid">
            <option value="">— select —</option>
            <option v-for="r in runners" :key="r.id" :value="r.id">{{ r.name }} {{ r.surname }}</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Team <span style="color:var(--text-dim);font-weight:normal;">(optional)</span></label>
        <select v-model="form.teamid" :disabled="!form.raceid">
          <option value="">— none —</option>
          <option v-for="t in teamsForRace" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
        <div v-if="form.raceid && teamsForRace.length === 0" style="color:var(--text-dim);font-size:0.8rem;margin-top:0.3rem;">
          No teams for this race yet — <RouterLink to="/admin/teams">add one</RouterLink>
        </div>
      </div>
      <div class="form-row-3">
        <div class="form-group"><label>Bib number *</label><input v-model="form.number" type="number" /></div>
        <div class="form-group"><label>Expected laps</label><input v-model="form.expected_laps" type="number" /></div>
        <div class="form-group"><label>Expected time (min)</label><input v-model="form.expected_time" type="number" /></div>
      </div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete number" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Remove bib <strong>#{{ delTarget?.number }}</strong> ({{ delTarget?.runnername }})?</p>
    </ModalDialog>

    <ModalDialog v-if="showBulkDelete" title="Delete numbers" confirm-label="Delete" :busy="saving"
      @close="showBulkDelete=false" @confirm="doBulkDelete">
      <p>Delete <strong>{{ selected.size }}</strong> selected bib assignment{{ selected.size !== 1 ? 's' : '' }}? This cannot be undone.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import { useBulkSelect } from '../../composables/useBulkSelect'
import { teamDotStyle } from '../../composables/useTeamColor'

const numbers = ref([])
const races = ref([])
const runners = ref([])
const teams = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const showBulkDelete = ref(false)
const editing = ref(null)
const delTarget = ref(null)
const emptyForm = () => ({ raceid: '', runnerid: '', number: '', expected_laps: 1, expected_time: '', teamid: '' })
const form = ref(emptyForm())

const { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems } = useBulkSelect(numbers)

// Teams filtered to the currently selected race in the form
const teamsForRace = computed(() =>
  teams.value.filter(t => String(t.raceid) === String(form.value.raceid))
)

async function load() {
  try {
    const [n, r, ru, t] = await Promise.all([
      api.get('/admin/numbers'), api.get('/admin/races'),
      api.get('/admin/runners'), api.get('/admin/teams')
    ])
    numbers.value = n.data; races.value = r.data; runners.value = ru.data; teams.value = t.data
    syncToItems()
  } catch { error.value = 'Failed to load data' }
  finally { loading.value = false }
}
onMounted(load)

function openAdd() { editing.value = null; form.value = emptyForm(); formError.value = null; showModal.value = true }
function openEdit(n) {
  editing.value = n
  form.value = { raceid: n.raceid, runnerid: n.runnerid, number: n.number,
    expected_laps: n.expected_laps ?? 1, expected_time: n.expected_time ?? '',
    teamid: n.teamid ?? '' }
  formError.value = null; showModal.value = true
}

function teamName(teamid) {
  return teams.value.find(t => t.id === teamid)?.name ?? '—'
}


function confirmDelete(n) { delTarget.value = n; showDelete.value = true }

async function save() {
  if (!form.value.raceid || !form.value.runnerid || !form.value.number) {
    formError.value = 'Race, runner and number are required'; return
  }
  saving.value = true; formError.value = null
  try {
    const payload = { ...form.value,
      number: Number(form.value.number),
      expected_laps: form.value.expected_laps !== '' ? Number(form.value.expected_laps) : null,
      expected_time: form.value.expected_time !== '' ? Number(form.value.expected_time) : null }
    if (editing.value) await api.put(`/admin/numbers/${editing.value.id}`, payload)
    else await api.post('/admin/numbers', payload)
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/numbers/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

async function doBulkDelete() {
  saving.value = true
  try {
    await Promise.all([...selected.value].map(id => api.delete(`/admin/numbers/${id}`)))
    showBulkDelete.value = false; clearSelection(); await load()
  } catch { error.value = 'Bulk delete failed' }
  finally { saving.value = false }
}
</script>

<template>
  <div>
    <div class="section-header">
      <h2>Teams</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Add team</button>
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
              <th>ID</th><th>Name</th><th>Race</th><th>Members</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="teams.length === 0">
              <td colspan="6" style="color:var(--text-dim);text-align:center;padding:2rem;">No teams yet</td>
            </tr>
            <tr v-for="t in teams" :key="t.id" :class="{ 'row-selected': selected.has(t.id) }">
              <td><input type="checkbox" :checked="selected.has(t.id)" @change="toggleRow(t.id)" /></td>
              <td style="color:var(--text-dim);">{{ t.id }}</td>
              <td>
                <span class="team-dot" :style="teamDotStyle(t.name)"></span>
                {{ t.name }}
              </td>
              <td>{{ t.racename }}</td>
              <td style="color:var(--text-dim);">{{ memberCount(t.id) }}</td>
              <td style="white-space:nowrap;">
                <button class="btn btn-ghost btn-sm" @click="openEdit(t)">Edit</button>
                <button class="btn btn-danger btn-sm" style="margin-left:0.4rem;" @click="confirmDelete(t)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" :title="editing ? 'Edit team' : 'Add team'"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-group"><label>Team name *</label><input v-model="form.name" /></div>
      <div class="form-group">
        <label>Race *</label>
        <select v-model="form.raceid">
          <option value="">— select —</option>
          <option v-for="r in races" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
      </div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete team" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Delete team <strong>{{ delTarget?.name }}</strong>? Members will be unassigned but not deleted.</p>
    </ModalDialog>

    <ModalDialog v-if="showBulkDelete" title="Delete teams" confirm-label="Delete" :busy="saving"
      @close="showBulkDelete=false" @confirm="doBulkDelete">
      <p>Delete <strong>{{ selected.size }}</strong> selected team{{ selected.size !== 1 ? 's' : '' }}? Members will be unassigned but not deleted.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import { useBulkSelect } from '../../composables/useBulkSelect'
import { teamDotStyle } from '../../composables/useTeamColor'

const teams = ref([])
const races = ref([])
const numbers = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const showBulkDelete = ref(false)
const editing = ref(null)
const delTarget = ref(null)
const emptyForm = () => ({ name: '', raceid: '' })
const form = ref(emptyForm())

const { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems } = useBulkSelect(teams)

async function load() {
  try {
    const [t, r, n] = await Promise.all([
      api.get('/admin/teams'), api.get('/admin/races'), api.get('/admin/numbers')
    ])
    teams.value = t.data; races.value = r.data; numbers.value = n.data
    syncToItems()
  } catch { error.value = 'Failed to load data' }
  finally { loading.value = false }
}
onMounted(load)

function memberCount(teamid) {
  const n = numbers.value.filter(n => n.teamid === teamid).length
  return n === 0 ? '—' : `${n} runner${n !== 1 ? 's' : ''}`
}

function openAdd() { editing.value = null; form.value = emptyForm(); formError.value = null; showModal.value = true }
function openEdit(t) {
  editing.value = t
  form.value = { name: t.name, raceid: t.raceid }
  formError.value = null; showModal.value = true
}
function confirmDelete(t) { delTarget.value = t; showDelete.value = true }

async function save() {
  if (!form.value.name || !form.value.raceid) { formError.value = 'Name and race are required'; return }
  saving.value = true; formError.value = null
  try {
    if (editing.value) await api.put(`/admin/teams/${editing.value.id}`, form.value)
    else await api.post('/admin/teams', form.value)
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/teams/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

async function doBulkDelete() {
  saving.value = true
  try {
    await Promise.all([...selected.value].map(id => api.delete(`/admin/teams/${id}`)))
    showBulkDelete.value = false; clearSelection(); await load()
  } catch { error.value = 'Bulk delete failed' }
  finally { saving.value = false }
}
</script>

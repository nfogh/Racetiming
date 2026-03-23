<template>
  <div>
    <div class="section-header">
      <h2>Permissions</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Add permission</button>
    </div>
    <p style="color:var(--text-dim);font-size:0.875rem;margin-bottom:1.25rem;">
      Permissions control which admins can access which races via the REST API.
    </p>

    <div v-if="loading" class="loading"><span class="spinner"></span> Loading…</div>
    <div v-else-if="error" class="alert alert-error">{{ error }}</div>
    <div v-else class="card" style="padding:0;overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead><tr><th>ID</th><th>Admin</th><th>Race</th><th></th></tr></thead>
          <tbody>
            <tr v-if="permissions.length === 0">
              <td colspan="4" style="color:var(--text-dim);text-align:center;padding:2rem;">No permissions defined</td>
            </tr>
            <tr v-for="p in permissions" :key="p.id">
              <td style="color:var(--text-dim);">{{ p.id }}</td>
              <td>{{ p.adminname }}</td>
              <td>{{ p.racename }}</td>
              <td>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(p)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" title="Add permission"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-group">
        <label>Admin *</label>
        <select v-model="form.adminid">
          <option value="">— select —</option>
          <option v-for="a in admins" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
      </div>
      <div class="form-group">
        <label>Race *</label>
        <select v-model="form.raceid">
          <option value="">— select —</option>
          <option v-for="r in races" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
      </div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete permission" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Remove access for <strong>{{ delTarget?.adminname }}</strong> to <strong>{{ delTarget?.racename }}</strong>?</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'

const permissions = ref([])
const admins = ref([])
const races = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const delTarget = ref(null)
const form = ref({ adminid: '', raceid: '' })

async function load() {
  try {
    const [p, a, r] = await Promise.all([
      api.get('/admin/permissions'), api.get('/admin/admins'), api.get('/admin/races')
    ])
    permissions.value = p.data; admins.value = a.data; races.value = r.data
  } catch { error.value = 'Failed to load data' }
  finally { loading.value = false }
}
onMounted(load)

function openAdd() { form.value = { adminid: '', raceid: '' }; formError.value = null; showModal.value = true }
function confirmDelete(p) { delTarget.value = p; showDelete.value = true }

async function save() {
  if (!form.value.adminid || !form.value.raceid) { formError.value = 'Both fields required'; return }
  saving.value = true; formError.value = null
  try {
    await api.post('/admin/permissions', form.value)
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/permissions/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}
</script>

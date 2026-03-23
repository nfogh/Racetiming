<template>
  <div>
    <div class="section-header">
      <h2>Runners</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Add runner</button>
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
              <th>ID</th><th>First name</th><th>Surname</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="runners.length === 0">
              <td colspan="5" style="color:var(--text-dim);text-align:center;padding:2rem;">No runners yet</td>
            </tr>
            <tr v-for="r in runners" :key="r.id" :class="{ 'row-selected': selected.has(r.id) }">
              <td><input type="checkbox" :checked="selected.has(r.id)" @change="toggleRow(r.id)" /></td>
              <td style="color:var(--text-dim);">{{ r.id }}</td>
              <td>{{ r.name }}</td>
              <td>{{ r.surname }}</td>
              <td style="white-space:nowrap;">
                <button class="btn btn-ghost btn-sm" @click="openEdit(r)">Edit</button>
                <button class="btn btn-danger btn-sm" style="margin-left:0.4rem;" @click="confirmDelete(r)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" :title="editing ? 'Edit runner' : 'Add runner'"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-row">
        <div class="form-group"><label>First name *</label><input v-model="form.name" required /></div>
        <div class="form-group"><label>Surname *</label><input v-model="form.surname" required /></div>
      </div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete runner" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Delete <strong>{{ delTarget?.name }} {{ delTarget?.surname }}</strong>?</p>
    </ModalDialog>

    <ModalDialog v-if="showBulkDelete" title="Delete runners" confirm-label="Delete" :busy="saving"
      @close="showBulkDelete=false" @confirm="doBulkDelete">
      <p>Delete <strong>{{ selected.size }}</strong> selected runner{{ selected.size !== 1 ? 's' : '' }}? This cannot be undone.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import { useBulkSelect } from '../../composables/useBulkSelect'

const runners = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const showBulkDelete = ref(false)
const editing = ref(null)
const delTarget = ref(null)
const form = ref({ name: '', surname: '' })

const { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems } = useBulkSelect(runners)

async function load() {
  try { runners.value = (await api.get('/admin/runners')).data; syncToItems() }
  catch { error.value = 'Failed to load runners' }
  finally { loading.value = false }
}
onMounted(load)

function openAdd() { editing.value = null; form.value = { name: '', surname: '' }; formError.value = null; showModal.value = true }
function openEdit(r) { editing.value = r; form.value = { name: r.name, surname: r.surname }; formError.value = null; showModal.value = true }
function confirmDelete(r) { delTarget.value = r; showDelete.value = true }

async function save() {
  if (!form.value.name || !form.value.surname) { formError.value = 'Both fields required'; return }
  saving.value = true; formError.value = null
  try {
    if (editing.value) await api.put(`/admin/runners/${editing.value.id}`, form.value)
    else await api.post('/admin/runners', form.value)
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/runners/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

async function doBulkDelete() {
  saving.value = true
  try {
    await Promise.all([...selected.value].map(id => api.delete(`/admin/runners/${id}`)))
    showBulkDelete.value = false; clearSelection(); await load()
  } catch { error.value = 'Bulk delete failed' }
  finally { saving.value = false }
}
</script>

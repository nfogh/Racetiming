<template>
  <div>
    <div class="section-header">
      <h2>RFID Tags</h2>
      <button class="btn btn-primary btn-sm" @click="openAdd">+ Add tag</button>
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
              <th>ID</th><th>TID</th><th>Bib #</th><th>Race</th><th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="tags.length === 0">
              <td colspan="6" style="color:var(--text-dim);text-align:center;padding:2rem;">No tags yet</td>
            </tr>
            <tr v-for="t in tags" :key="t.id" :class="{ 'row-selected': selected.has(t.id) }">
              <td><input type="checkbox" :checked="selected.has(t.id)" @change="toggleRow(t.id)" /></td>
              <td style="color:var(--text-dim);">{{ t.id }}</td>
              <td><code style="font-size:0.8rem;color:var(--accent);">{{ t.tid }}</code></td>
              <td>{{ t.number }}</td>
              <td>{{ t.racename }}</td>
              <td>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(t)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog v-if="showModal" title="Add RFID tag"
      :busy="saving" @close="showModal=false" @confirm="save">
      <div class="alert alert-error" v-if="formError">{{ formError }}</div>
      <div class="form-group">
        <label>Bib number *</label>
        <select v-model="form.numberid">
          <option value="">— select —</option>
          <option v-for="n in numbers" :key="n.id" :value="n.id">#{{ n.number }} — {{ n.runnername }} ({{ n.racename }})</option>
        </select>
      </div>
      <div class="form-group"><label>Tag TID *</label><input v-model="form.tid" placeholder="e.g. E2003412B802011822A0B7E3" /></div>
    </ModalDialog>

    <ModalDialog v-if="showDelete" title="Delete tag" confirm-label="Delete" :busy="saving"
      @close="showDelete=false" @confirm="doDelete">
      <p>Delete tag <code>{{ delTarget?.tid }}</code>?</p>
    </ModalDialog>

    <ModalDialog v-if="showBulkDelete" title="Delete tags" confirm-label="Delete" :busy="saving"
      @close="showBulkDelete=false" @confirm="doBulkDelete">
      <p>Delete <strong>{{ selected.size }}</strong> selected tag{{ selected.size !== 1 ? 's' : '' }}? This cannot be undone.</p>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../../api'
import ModalDialog from '../../components/ModalDialog.vue'
import { useBulkSelect } from '../../composables/useBulkSelect'

const tags = ref([])
const numbers = ref([])
const loading = ref(true)
const error = ref(null)
const saving = ref(false)
const formError = ref(null)
const showModal = ref(false)
const showDelete = ref(false)
const showBulkDelete = ref(false)
const delTarget = ref(null)
const form = ref({ numberid: '', tid: '' })

const { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems } = useBulkSelect(tags)

async function load() {
  try {
    const [t, n] = await Promise.all([api.get('/admin/tags'), api.get('/admin/numbers')])
    tags.value = t.data; numbers.value = n.data
    syncToItems()
  } catch { error.value = 'Failed to load data' }
  finally { loading.value = false }
}
onMounted(load)

function openAdd() { form.value = { numberid: '', tid: '' }; formError.value = null; showModal.value = true }
function confirmDelete(t) { delTarget.value = t; showDelete.value = true }

async function save() {
  if (!form.value.numberid || !form.value.tid) { formError.value = 'Both fields required'; return }
  saving.value = true; formError.value = null
  try {
    await api.post('/admin/tags', form.value)
    showModal.value = false; await load()
  } catch (e) { formError.value = e.response?.data?.error || 'Save failed' }
  finally { saving.value = false }
}

async function doDelete() {
  saving.value = true
  try { await api.delete(`/admin/tags/${delTarget.value.id}`); showDelete.value = false; await load() }
  catch { error.value = 'Delete failed' }
  finally { saving.value = false }
}

async function doBulkDelete() {
  saving.value = true
  try {
    await Promise.all([...selected.value].map(id => api.delete(`/admin/tags/${id}`)))
    showBulkDelete.value = false; clearSelection(); await load()
  } catch { error.value = 'Bulk delete failed' }
  finally { saving.value = false }
}
</script>

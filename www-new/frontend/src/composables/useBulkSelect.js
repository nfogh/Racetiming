import { ref, computed } from 'vue'

/**
 * Reusable selection state for tables with bulk actions.
 * @param {import('vue').Ref<Array>} items - the reactive list being displayed
 * @param {Function} getId - extracts the id from an item (default: item => item.id)
 */
export function useBulkSelect(items, getId = item => item.id) {
  const selected = ref(new Set())

  const allSelected = computed(() =>
    items.value.length > 0 && selected.value.size === items.value.length
  )
  const someSelected = computed(() =>
    selected.value.size > 0 && selected.value.size < items.value.length
  )

  function toggleRow(id) {
    const s = new Set(selected.value)
    s.has(id) ? s.delete(id) : s.add(id)
    selected.value = s
  }

  function toggleAll() {
    selected.value = allSelected.value
      ? new Set()
      : new Set(items.value.map(getId))
  }

  function clearSelection() {
    selected.value = new Set()
  }

  // Call after reloading data to drop ids that no longer exist
  function syncToItems() {
    const ids = new Set(items.value.map(getId))
    selected.value = new Set([...selected.value].filter(id => ids.has(id)))
  }

  return { selected, allSelected, someSelected, toggleRow, toggleAll, clearSelection, syncToItems }
}

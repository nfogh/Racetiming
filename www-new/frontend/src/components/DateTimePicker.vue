<template>
  <input
    type="datetime-local"
    :value="inputValue"
    @change="onchange"
    class="dtp-input"
  />
</template>

<script setup>
import { computed } from 'vue'

/**
 * modelValue / emits use "YYYY-MM-DD HH:MM:SS" UTC (DB storage format).
 * The datetime-local input works in local time, so we convert on the way in and out.
 */
const props = defineProps({
  modelValue: { type: String, default: '' }
})
const emit = defineEmits(['update:modelValue'])

// UTC DB string → local datetime-local value
const inputValue = computed(() => {
  if (!props.modelValue) return ''
  // Parse as UTC, format as local YYYY-MM-DDTHH:MM for the input
  const d = new Date(props.modelValue.replace(' ', 'T') + 'Z')
  if (isNaN(d)) return ''
  const pad = n => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
})

// local datetime-local value → UTC DB string
function onchange(e) {
  const v = e.target.value  // "YYYY-MM-DDTHH:MM" in local time
  if (!v) { emit('update:modelValue', ''); return }
  // Treat as local time and convert to UTC
  const d = new Date(v)  // parsed as local
  const pad = n => String(n).padStart(2, '0')
  const utc = `${d.getUTCFullYear()}-${pad(d.getUTCMonth()+1)}-${pad(d.getUTCDate())} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:00`
  emit('update:modelValue', utc)
}
</script>

<style scoped>
.dtp-input {
  width: 100%;
  min-width: 220px;
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  color: var(--text);
  padding: 0.5rem 0.75rem;
  font-size: 0.9rem;
  outline: none;
  transition: border-color 0.15s;
  color-scheme: dark;
}
.dtp-input:focus {
  border-color: var(--accent);
}
.dtp-input::-webkit-datetime-edit { color: var(--text); }
.dtp-input::-webkit-datetime-edit-fields-wrapper { color: var(--text); }
.dtp-input::-webkit-datetime-edit-text { color: var(--text-dim); }
.dtp-input::-webkit-datetime-edit-hour-field,
.dtp-input::-webkit-datetime-edit-minute-field,
.dtp-input::-webkit-datetime-edit-day-field,
.dtp-input::-webkit-datetime-edit-month-field,
.dtp-input::-webkit-datetime-edit-year-field { color: var(--text); }
.dtp-input::-webkit-calendar-picker-indicator {
  filter: invert(0.8);
  cursor: pointer;
}
</style>

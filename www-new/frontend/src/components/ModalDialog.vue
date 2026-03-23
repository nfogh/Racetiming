<template>
  <Teleport to="body">
    <div class="modal-backdrop" @mousedown.self="$emit('close')">
      <div class="modal">
        <div class="modal-title">{{ title }}</div>
        <slot />
        <div class="modal-actions">
          <button class="btn btn-ghost" @click="$emit('close')">Cancel</button>
          <button class="btn btn-primary" @click="$emit('confirm')" :disabled="busy">
            <span v-if="busy" class="spinner" style="width:13px;height:13px;"></span>
            {{ confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
defineProps({
  title: String,
  confirmLabel: { type: String, default: 'Save' },
  busy: Boolean
})
defineEmits(['close', 'confirm'])
</script>

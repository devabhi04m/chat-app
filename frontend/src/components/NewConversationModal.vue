<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  show: Boolean,
})
const emit = defineEmits(['close', 'submit'])

const emailsInput = ref('')
const nameInput = ref('')

watch(
  () => props.show,
  (visible) => {
    if (visible) {
      emailsInput.value = ''
      nameInput.value = ''
    }
  },
)

function handleSubmit() {
  const emails = emailsInput.value
    .split(',')
    .map((e) => e.trim())
    .filter(Boolean)

  emit('submit', { name: nameInput.value || undefined, emails })
}
</script>

<template>
  <div v-if="show" class="modal d-block" tabindex="-1" style="background: rgba(0, 0, 0, 0.5);">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">New conversation</h5>
          <button type="button" class="btn-close" @click="emit('close')"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Group name (optional)</label>
            <input v-model="nameInput" type="text" class="form-control" placeholder="Team chat" />
          </div>
          <div class="mb-3">
            <label class="form-label">Participant emails (comma-separated)</label>
            <input
              v-model="emailsInput"
              type="text"
              class="form-control"
              placeholder="alice@example.com, bob@example.com"
              required
            />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" @click="emit('close')">Cancel</button>
          <button type="button" class="btn btn-primary" @click="handleSubmit">Start</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import vDialogFocus from './dialogFocus'

const props = defineProps({
  cancelLabel: { type: String, default: 'Cancelar' },
  confirmLabel: { type: String, default: 'Confirmar' },
  show: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Confirmar acao',
  },
  message: {
    type: String,
    default: '',
  },
  busy: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['confirm', 'cancel'])

function cancel() {
  if (!props.busy) emit('cancel')
}
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-label="title" v-dialog-focus="cancel">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5">{{ title }}</h2>
            <button type="button" class="btn-close" aria-label="Fechar confirmação" :disabled="busy" @click="$emit('cancel')"></button>
          </div>
          <div class="modal-body">
            <p class="mb-0">{{ message }}</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" :disabled="busy" @click="$emit('cancel')">
              {{ cancelLabel }}
            </button>
            <button type="button" class="btn btn-danger" :disabled="busy" @click="$emit('confirm')">
              <span v-if="busy" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
              {{ confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </div>
    <div v-if="show" class="modal-backdrop fade show"></div>
  </Teleport>
</template>

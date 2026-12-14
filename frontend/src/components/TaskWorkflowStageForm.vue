<script setup>
import { computed, reactive, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'

const props = defineProps({
  initialValue: {
    type: Object,
    default: () => ({}),
  },
  finalStatusOptions: {
    type: Array,
    default: () => [],
  },
  mode: {
    type: String,
    default: 'create',
    validator: (value) => ['create', 'edit'].includes(value),
  },
  loading: {
    type: Boolean,
    default: false,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  message: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
  name: '',
  description: '',
  is_initial: false,
  is_final: false,
  final_status_id: '',
})

const title = computed(() => (props.mode === 'create' ? 'Nova raia' : 'Editar raia'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))

watch(
  () => props.initialValue,
  (stage) => {
    form.name = stage?.name || ''
    form.description = stage?.description || ''
    form.is_initial = Boolean(stage?.is_initial)
    form.is_final = Boolean(stage?.is_final)
    form.final_status_id = stage?.final_status?.id || ''
  },
  { immediate: true },
)

watch(
  () => form.is_final,
  (isFinal) => {
    if (!isFinal) {
      form.final_status_id = ''
      return
    }

    if (form.is_initial) {
      form.is_initial = false
    }
  },
)

watch(
  () => form.is_initial,
  (isInitial) => {
    if (isInitial) {
      form.is_final = false
    }
  },
)

function submit() {
  emit('submit', {
    name: form.name,
    description: form.description,
    is_initial: form.is_initial,
    is_final: form.is_final,
    final_status_id: form.is_final && form.final_status_id ? Number(form.final_status_id) : null,
  })
}
</script>

<template>
  <form class="panel entity-form process-stage-form" @submit.prevent="submit">
    <div class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">Configure uma raia operacional das tarefas</p>
      </div>
    </div>

    <ErrorAlert :message="message" :errors="errors" />

    <div class="form-section">
      <div class="section-heading">Dados da raia</div>
      <div class="row g-3">
        <div class="col-12">
          <label for="task_workflow_stage_name" class="form-label">Nome</label>
          <input
            id="task_workflow_stage_name"
            v-model.trim="form.name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errors.name }"
            maxlength="120"
            required
          />
          <div v-if="errors.name" class="invalid-feedback">{{ errors.name[0] }}</div>
        </div>

        <div class="col-12">
          <label for="task_workflow_stage_description" class="form-label">Descricao</label>
          <textarea
            id="task_workflow_stage_description"
            v-model.trim="form.description"
            class="form-control"
            :class="{ 'is-invalid': errors.description }"
            rows="4"
          ></textarea>
          <div v-if="errors.description" class="invalid-feedback">{{ errors.description[0] }}</div>
        </div>

        <div class="col-12 col-lg-6">
          <div class="form-check form-switch process-rule-switch">
            <input
              id="task_workflow_stage_is_initial"
              v-model="form.is_initial"
              class="form-check-input"
              type="checkbox"
              role="switch"
            />
            <label class="form-check-label" for="task_workflow_stage_is_initial">
              Esta e a raia inicial das tarefas
            </label>
          </div>
          <div v-if="form.is_initial" class="small text-muted-strong mt-1">
            Ao salvar, a raia inicial anterior deixara de ser inicial.
          </div>
          <div v-if="errors.is_initial" class="text-danger small mt-1">{{ errors.is_initial[0] }}</div>
        </div>

        <div class="col-12 col-lg-6">
          <div class="form-check form-switch process-rule-switch">
            <input
              id="task_workflow_stage_is_final"
              v-model="form.is_final"
              class="form-check-input"
              type="checkbox"
              role="switch"
            />
            <label class="form-check-label" for="task_workflow_stage_is_final">
              Esta e uma raia final
            </label>
          </div>
          <div v-if="errors.is_final" class="text-danger small mt-1">{{ errors.is_final[0] }}</div>
        </div>

        <div v-if="form.is_final" class="col-12">
          <label for="task_workflow_stage_final_status" class="form-label">Status final</label>
          <select
            id="task_workflow_stage_final_status"
            v-model="form.final_status_id"
            class="form-select"
            :class="{ 'is-invalid': errors.final_status_id }"
            required
          >
            <option value="">Selecione</option>
            <option v-for="status in finalStatusOptions" :key="status.id" :value="status.id">
              {{ status.name }}
            </option>
          </select>
          <div v-if="errors.final_status_id" class="invalid-feedback">{{ errors.final_status_id[0] }}</div>
        </div>
      </div>
    </div>

    <div class="entity-form-actions">
      <button type="button" class="btn btn-outline-secondary" :disabled="loading" @click="$emit('cancel')">
        Cancelar
      </button>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
